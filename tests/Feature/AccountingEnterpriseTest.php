<?php

namespace Tests\Feature;

use App\Domain\Accounting\AccountingEngineService;
use App\Domain\Accounting\AccountingOperationsService;
use App\Domain\Accounting\FinancialReportingService;
use App\Domain\Accounting\LendingAccountingService;
use App\Domain\Accounting\Money;
use App\Models\Accounting\AccountingCustomer;
use App\Models\Accounting\AccountingExpense;
use App\Models\Accounting\AccountingPeriod;
use App\Models\Accounting\AccountingPostingRule;
use App\Models\Accounting\AccountingSupplier;
use App\Models\Accounting\AssetCategory;
use App\Models\Accounting\BankAccount;
use App\Models\Accounting\BankReconciliation;
use App\Models\Accounting\BankStatementImport;
use App\Models\Accounting\BankStatementLine;
use App\Models\Accounting\BankTransaction;
use App\Models\Accounting\Budget;
use App\Models\Accounting\ExpenseCategory;
use App\Models\Accounting\FiscalYear;
use App\Models\Accounting\FixedAsset;
use App\Models\Accounting\TaxCode;
use App\Models\AuditLog;
use App\Models\ChartOfAccount;
use App\Models\Client;
use App\Models\Industry;
use App\Models\JournalEntry;
use App\Models\LoanAccount;
use App\Models\LoanApplication;
use App\Models\User;
use Database\Seeders\AccountingEnterpriseSeeder;
use Database\Seeders\EnterpriseOrgAndRbacSeeder;
use Database\Seeders\OfficialRolesSeeder;
use Database\Seeders\Phase4PermissionSeeder;
use Database\Seeders\Phase5PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use LogicException;
use Tests\TestCase;

class AccountingEnterpriseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            Phase4PermissionSeeder::class,
            Phase5PermissionSeeder::class,
            EnterpriseOrgAndRbacSeeder::class,
            OfficialRolesSeeder::class,
            AccountingEnterpriseSeeder::class,
        ]);
    }

    public function test_money_value_object_uses_exact_centavos(): void
    {
        $a = Money::fromDecimal('100.10');
        $b = Money::fromDecimal('200.20');
        $this->assertSame('300.30', $a->add($b)->toDecimal());
        $this->assertSame(30030, $a->add($b)->centavos());
    }

    public function test_synthetic_loan_principal_reconciles_to_its_posted_control_account(): void
    {
        User::factory()->create(['account_status' => 'active']);
        Industry::query()->create(['code' => 'IND-DEMO-TEST', 'name' => 'Synthetic test industry', 'is_active' => true]);
        config()->set('finex.demo_database', ':memory:');
        $this->artisan('demo:seed')->assertSuccessful();

        $reconciliation = app(LendingAccountingService::class)->reconcileSubledgerVsGl();
        $this->assertSame('2100000.00', $reconciliation['subledger_principal']);
        $this->assertSame('2100000.00', $reconciliation['gl_principal']);
        $this->assertSame('0.00', $reconciliation['variance']);
        $this->assertDatabaseCount('documents', 0);

        $this->assertDatabaseHas('journal_entry_lines', [
            'journal_entry_id' => JournalEntry::query()->where('entry_number', 'JE-DEMO-0003')->value('id'),
            'chart_of_account_id' => ChartOfAccount::query()->where('account_code', '1120')->value('id'),
            'debit_amount' => '26250.00',
        ]);

        $this->artisan('demo:seed')->assertSuccessful();
        $this->assertSame(4, JournalEntry::query()->where('entry_number', 'like', 'JE-DEMO-%')->count());
        $this->assertSame('0.00', app(LendingAccountingService::class)->reconcileSubledgerVsGl()['variance']);
    }

    public function test_accounting_seeder_preserves_approved_rules_and_rejects_account_code_collisions(): void
    {
        $provision = AccountingPostingRule::query()->where('event_code', 'loan_provision')->firstOrFail();
        $allowance = ChartOfAccount::query()->where('account_code', '1190')->firstOrFail();
        $this->assertSame($allowance->id, $provision->credit_account_id);

        $provision->update(['config_status' => 'approved']);
        $period = AccountingPeriod::query()->where('code', '2026-06')->firstOrFail();
        $period->update(['status' => 'closed']);
        $taxCode = TaxCode::query()->where('code', 'VAT-12')->firstOrFail();
        $taxCode->update(['config_status' => 'approved', 'default_rate' => '10.00']);
        $taxRate = $taxCode->rates()->firstOrFail();
        $taxRate->update(['rate' => '10.00']);
        $this->seed(AccountingEnterpriseSeeder::class);
        $this->assertSame('approved', $provision->fresh()->config_status);
        $this->assertSame('closed', $period->fresh()->status);
        $this->assertSame('approved', $taxCode->fresh()->config_status);
        $this->assertSame('10.00', $taxRate->fresh()->rate);

        $cash = ChartOfAccount::query()->where('account_code', '1020')->firstOrFail();
        $cash->update(['account_name' => 'Different historical account']);
        $this->expectException(LogicException::class);
        $this->seed(AccountingEnterpriseSeeder::class);
    }

    public function test_statement_downloads_require_accounting_view_permission(): void
    {
        $viewer = User::factory()->create(['account_status' => 'active']);
        $outsider = User::factory()->create(['account_status' => 'active']);
        $customer = AccountingCustomer::query()->create(['customer_code' => 'CUST-STMT-001', 'name' => 'Synthetic Customer']);
        $supplier = AccountingSupplier::query()->create(['supplier_code' => 'SUP-STMT-001', 'name' => 'Synthetic Supplier']);

        $this->actingAs($outsider)->get("/accounting/customers/{$customer->id}/statement.csv")->assertForbidden();
        $this->actingAs($outsider)->get("/accounting/suppliers/{$supplier->id}/statement.csv")->assertForbidden();

        $viewer->givePermissionTo('accounting.transactions.view');
        $this->actingAs($viewer)->get("/accounting/customers/{$customer->id}/statement.csv")->assertOk();
        $this->actingAs($viewer)->get("/accounting/suppliers/{$supplier->id}/statement.csv")->assertOk();
    }

    public function test_bank_reconciliation_stays_draft_until_review_and_rejects_duplicate_or_wrong_direction_matches(): void
    {
        $maker = User::factory()->create(['account_status' => 'active']);
        $checker = User::factory()->create(['account_status' => 'active']);
        $maker->givePermissionTo('accounting.transactions.create');
        $checker->givePermissionTo('accounting.transactions.approve');
        $bank = BankAccount::query()->create(['account_code' => 'BNK-TEST-REC', 'bank_name' => 'Synthetic Bank', 'account_name' => 'Operating', 'account_number_masked' => '****1234', 'opening_balance' => '0.00', 'book_balance' => '100.00', 'available_balance' => '100.00']);

        $this->actingAs($maker)->post('/accounting/reconciliations', ['bank_account_id' => $bank->id, 'statement_date' => '2026-12-15', 'statement_ending_balance' => '100.00'])->assertRedirect();
        $this->assertSame('draft', BankReconciliation::query()->firstOrFail()->status);

        $import = BankStatementImport::query()->create(['bank_account_id' => $bank->id, 'filename' => 'synthetic.csv', 'file_hash' => str_repeat('a', 64), 'statement_from' => '2026-12-15', 'statement_to' => '2026-12-15', 'line_count' => 1, 'imported_by' => $maker->id]);
        $line = BankStatementLine::query()->create(['bank_statement_import_id' => $import->id, 'bank_account_id' => $bank->id, 'line_date' => '2026-12-15', 'description' => 'Synthetic deposit', 'debit_amount' => '0.00', 'credit_amount' => '100.00', 'match_status' => 'unmatched']);
        $transaction = BankTransaction::query()->create(['bank_account_id' => $bank->id, 'transaction_date' => '2026-12-15', 'transaction_type' => 'deposit', 'amount' => '100.00', 'description' => 'Synthetic deposit']);
        $this->actingAs($checker)->from('/accounting/treasury')->post("/accounting/bank-statements/{$line->id}/match", ['bank_transaction_id' => $transaction->id])->assertRedirect('/accounting/treasury')->assertSessionHasNoErrors();
        $this->assertSame('matched', $line->fresh()->match_status);
        $this->assertSame('draft', BankReconciliation::query()->firstOrFail()->status);
        $this->actingAs($checker)->from('/accounting/treasury')->post("/accounting/bank-statements/{$line->id}/match", ['bank_transaction_id' => $transaction->id])->assertSessionHasErrors('line');

        $wrongLine = BankStatementLine::query()->create(['bank_statement_import_id' => $import->id, 'bank_account_id' => $bank->id, 'line_date' => '2026-12-15', 'description' => 'Wrong direction', 'debit_amount' => '100.00', 'credit_amount' => '0.00', 'match_status' => 'unmatched']);
        $otherDeposit = BankTransaction::query()->create(['bank_account_id' => $bank->id, 'transaction_date' => '2026-12-15', 'transaction_type' => 'deposit', 'amount' => '100.00', 'description' => 'Other deposit']);
        $this->actingAs($checker)->from('/accounting/treasury')->post("/accounting/bank-statements/{$wrongLine->id}/match", ['bank_transaction_id' => $otherDeposit->id])->assertSessionHasErrors('line');
        $this->assertSame('unmatched', $wrongLine->fresh()->match_status);
    }

    public function test_bank_statement_csv_import_persists_lines_and_rejects_duplicate_file(): void
    {
        $maker = User::factory()->create(['account_status' => 'active']);
        $maker->givePermissionTo('accounting.transactions.create');
        $bank = BankAccount::query()->create(['account_code' => 'BNK-TEST-CSV', 'bank_name' => 'Synthetic Bank', 'account_name' => 'Operating', 'account_number_masked' => '****4321', 'opening_balance' => '0.00', 'book_balance' => '0.00', 'available_balance' => '0.00']);
        $csv = "date,description,debit,credit,reference\n2026-12-15,Synthetic deposit,0.00,100.00,DEP-001\n";

        $this->actingAs($maker)->from('/accounting/treasury')->post('/accounting/bank-statements/import', ['bank_account_id' => $bank->id, 'statement_file' => UploadedFile::fake()->createWithContent('statement.csv', $csv)])->assertRedirect('/accounting/treasury')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bank_statement_lines', ['bank_account_id' => $bank->id, 'reference_no' => 'DEP-001', 'credit_amount' => '100.00']);
        $this->actingAs($maker)->from('/accounting/treasury')->post('/accounting/bank-statements/import', ['bank_account_id' => $bank->id, 'statement_file' => UploadedFile::fake()->createWithContent('statement.csv', $csv)])->assertSessionHasErrors('statement_file');
        $this->assertDatabaseCount('bank_statement_imports', 1);
    }

    public function test_budget_and_expense_decisions_require_a_different_authorized_reviewer(): void
    {
        $maker = User::factory()->create(['account_status' => 'active']);
        $checker = User::factory()->create(['account_status' => 'active']);
        $maker->givePermissionTo(['accounting.budgets.manage', 'accounting.transactions.create', 'accounting.transactions.approve']);
        $checker->givePermissionTo('accounting.transactions.approve');
        $year = FiscalYear::query()->firstOrFail();
        $account = ChartOfAccount::query()->where('account_code', '5050')->firstOrFail();
        $category = ExpenseCategory::query()->firstOrFail();

        $this->actingAs($maker)->post('/accounting/budgets', ['name' => 'Synthetic Operating Budget', 'fiscal_year_id' => $year->id, 'chart_of_account_id' => $account->id, 'allocated_amount' => '10000.00'])->assertRedirect();
        $budget = Budget::query()->firstOrFail();
        $this->assertSame('draft', $budget->status);
        $this->actingAs($maker)->from('/accounting/expenses-assets')->post("/accounting/budgets/{$budget->id}/approve")->assertSessionHasErrors('budget');
        $this->actingAs($checker)->from('/accounting/expenses-assets')->post("/accounting/budgets/{$budget->id}/approve")->assertSessionHasNoErrors();
        $this->assertSame('approved', $budget->fresh()->status);

        $this->actingAs($maker)->post('/accounting/expenses', ['expense_category_id' => $category->id, 'expense_date' => '2026-12-15', 'amount' => '100.00', 'description' => 'Synthetic office supplies'])->assertRedirect();
        $expense = AccountingExpense::query()->firstOrFail();
        $this->actingAs($maker)->from('/accounting/expenses-assets')->post("/accounting/expenses/{$expense->id}/decision", ['decision' => 'approved'])->assertSessionHasErrors('expense');
        $this->actingAs($checker)->from('/accounting/expenses-assets')->post("/accounting/expenses/{$expense->id}/decision", ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame('approved', $expense->fresh()->status);
    }

    public function test_depreciation_cannot_be_marked_posted_without_account_mappings(): void
    {
        $actor = User::factory()->create(['account_status' => 'active']);
        $category = AssetCategory::query()->firstOrFail();
        $category->update(['dep_expense_account_id' => null]);
        $asset = FixedAsset::query()->create(['asset_code' => 'FA-NO-MAP', 'name' => 'Synthetic equipment', 'asset_category_id' => $category->id, 'acquisition_date' => '2026-05-01', 'acquisition_cost' => '12000.00', 'residual_value' => '0.00', 'useful_life_months' => 12, 'net_book_value' => '12000.00', 'status' => 'active']);
        $period = AccountingPeriod::query()->where('code', '2026-06')->firstOrFail();

        $this->expectException(LogicException::class);
        try {
            app(AccountingOperationsService::class)->runDepreciationForPeriod($period, $actor);
        } finally {
            $this->assertSame('0.00', $asset->fresh()->accumulated_depreciation);
            $this->assertDatabaseCount('depreciation_schedules', 0);
        }
    }

    public function test_payment_requires_approved_rule_and_rolls_back_without_mutating_balances(): void
    {
        $maker = User::factory()->create(['account_status' => 'active']);
        $customer = AccountingCustomer::query()->create(['customer_code' => 'CUS-PAY-RULE', 'name' => 'Rule Customer']);
        $income = ChartOfAccount::query()->where('account_code', '4020')->firstOrFail();
        $invoice = app(AccountingOperationsService::class)->createCustomerInvoice(['accounting_customer_id' => $customer->id, 'invoice_date' => '2026-05-01', 'due_date' => '2026-05-31'], [['chart_of_account_id' => $income->id, 'description' => 'Rule test', 'quantity' => 1, 'unit_price' => '100.00']], $maker);
        $invoice = app(AccountingOperationsService::class)->approveCustomerInvoice($invoice, User::factory()->create(['account_status' => 'active']));
        $bank = BankAccount::query()->create(['account_code' => 'BNK-PAY-RULE', 'bank_name' => 'Synthetic Bank', 'account_name' => 'Receipts', 'account_number_masked' => '****5555', 'opening_balance' => '0.00', 'book_balance' => '0.00', 'available_balance' => '0.00', 'gl_account_id' => ChartOfAccount::query()->where('account_code', '1020')->value('id')]);
        AccountingPostingRule::query()->where('event_code', 'customer_invoice_payment')->update(['config_status' => 'pending_accounting_policy']);

        $this->expectException(LogicException::class);
        try {
            app(AccountingOperationsService::class)->recordPayment(['direction' => 'inflow', 'payment_category' => 'customer_receipt', 'counterparty_name' => 'Rule Customer', 'payment_date' => '2026-05-16', 'payment_method' => 'bank_transfer', 'bank_account_id' => $bank->id, 'amount' => '100.00', 'allocatable_type' => 'customer_invoice', 'allocatable_id' => $invoice->id, 'idempotency_key' => 'rule-block-1'], $maker);
        } finally {
            $this->assertSame('0.00', $bank->fresh()->book_balance);
            $this->assertDatabaseMissing('accounting_payments', ['idempotency_key' => 'rule-block-1']);
            $this->assertSame('100.00', $invoice->fresh()->balance_due);
        }
    }

    public function test_approved_unapplied_receipt_posts_to_clearing_liability_and_unallocated_outflow_is_rejected(): void
    {
        $actor = User::factory()->create(['account_status' => 'active']);
        $bank = BankAccount::query()->create(['account_code' => 'BNK-UNAPPLIED', 'bank_name' => 'Synthetic Bank', 'account_name' => 'Receipts', 'account_number_masked' => '****7777', 'opening_balance' => '0.00', 'book_balance' => '0.00', 'available_balance' => '0.00', 'gl_account_id' => ChartOfAccount::query()->where('account_code', '1020')->value('id')]);
        AccountingPostingRule::query()->where('event_code', 'unapplied_receipt')->update(['config_status' => 'approved']);
        $payment = app(AccountingOperationsService::class)->recordPayment(['direction' => 'inflow', 'payment_category' => 'unapplied_receipt', 'counterparty_name' => 'Unknown remitter', 'payment_date' => '2026-05-16', 'payment_method' => 'bank_transfer', 'bank_account_id' => $bank->id, 'amount' => '75.00', 'idempotency_key' => 'unapplied-1'], $actor);
        $this->assertNotNull($payment->journal_entry_id);
        $this->assertDatabaseHas('journal_entry_lines', ['journal_entry_id' => $payment->journal_entry_id, 'chart_of_account_id' => ChartOfAccount::query()->where('account_code', '2090')->value('id'), 'credit_amount' => '75.00']);

        $this->expectException(LogicException::class);
        app(AccountingOperationsService::class)->recordPayment(['direction' => 'outflow', 'payment_category' => 'other', 'counterparty_name' => 'Unknown payee', 'payment_date' => '2026-05-16', 'payment_method' => 'bank_transfer', 'bank_account_id' => $bank->id, 'amount' => '75.00', 'idempotency_key' => 'unapplied-outflow-1'], $actor);
    }

    public function test_payment_posting_is_rejected_in_a_closed_accounting_period_before_cash_mutation(): void
    {
        $actor = User::factory()->create(['account_status' => 'active']);
        $customer = AccountingCustomer::query()->create(['customer_code' => 'CUS-PAY-CLOSED', 'name' => 'Closed Period Customer']);
        $income = ChartOfAccount::query()->where('account_code', '4020')->firstOrFail();
        $ops = app(AccountingOperationsService::class);
        $invoice = $ops->createCustomerInvoice(['accounting_customer_id' => $customer->id, 'invoice_date' => '2026-05-01', 'due_date' => '2026-05-31'], [['chart_of_account_id' => $income->id, 'description' => 'Closed period test', 'quantity' => 1, 'unit_price' => '50.00']], $actor);
        $invoice = $ops->approveCustomerInvoice($invoice, User::factory()->create(['account_status' => 'active']));
        $bank = BankAccount::query()->create(['account_code' => 'BNK-PAY-CLOSED', 'bank_name' => 'Synthetic Bank', 'account_name' => 'Receipts', 'account_number_masked' => '****3434', 'opening_balance' => '0.00', 'book_balance' => '0.00', 'available_balance' => '0.00', 'gl_account_id' => ChartOfAccount::query()->where('account_code', '1020')->value('id')]);
        AccountingPostingRule::query()->where('event_code', 'customer_invoice_payment')->update(['config_status' => 'approved']);
        AccountingPeriod::query()->where('code', '2026-05')->update(['status' => 'closed']);

        $this->expectException(LogicException::class);
        try {
            $ops->recordPayment(['direction' => 'inflow', 'payment_category' => 'customer_receipt', 'counterparty_name' => 'Closed Period Customer', 'payment_date' => '2026-05-16', 'payment_method' => 'bank_transfer', 'bank_account_id' => $bank->id, 'amount' => '50.00', 'allocatable_type' => 'customer_invoice', 'allocatable_id' => $invoice->id, 'idempotency_key' => 'closed-payment-1'], $actor);
        } finally {
            $this->assertSame('0.00', $bank->fresh()->book_balance);
            $this->assertDatabaseMissing('accounting_payments', ['idempotency_key' => 'closed-payment-1']);
        }
    }

    public function test_payment_reversal_restores_bank_and_invoice_balances_and_posts_a_contra_entry(): void
    {
        $maker = User::factory()->create(['account_status' => 'active']);
        $customer = AccountingCustomer::query()->create(['customer_code' => 'CUS-PAY-REV', 'name' => 'Reversal Customer']);
        $income = ChartOfAccount::query()->where('account_code', '4020')->firstOrFail();
        $invoice = app(AccountingOperationsService::class)->createCustomerInvoice(['accounting_customer_id' => $customer->id, 'invoice_date' => '2026-05-01', 'due_date' => '2026-05-31'], [['chart_of_account_id' => $income->id, 'description' => 'Reversal test', 'quantity' => 1, 'unit_price' => '100.00']], $maker);
        $invoice = app(AccountingOperationsService::class)->approveCustomerInvoice($invoice, User::factory()->create(['account_status' => 'active']));
        $bank = BankAccount::query()->create(['account_code' => 'BNK-PAY-REV', 'bank_name' => 'Synthetic Bank', 'account_name' => 'Receipts', 'account_number_masked' => '****6666', 'opening_balance' => '0.00', 'book_balance' => '0.00', 'available_balance' => '0.00', 'gl_account_id' => ChartOfAccount::query()->where('account_code', '1020')->value('id')]);
        AccountingPostingRule::query()->where('event_code', 'customer_invoice_payment')->update(['config_status' => 'approved']);
        $payment = app(AccountingOperationsService::class)->recordPayment(['direction' => 'inflow', 'payment_category' => 'customer_receipt', 'counterparty_name' => 'Reversal Customer', 'payment_date' => '2026-05-16', 'payment_method' => 'bank_transfer', 'bank_account_id' => $bank->id, 'amount' => '100.00', 'allocatable_type' => 'customer_invoice', 'allocatable_id' => $invoice->id, 'idempotency_key' => 'payment-reversal-1'], $maker);
        $reversed = app(AccountingOperationsService::class)->reversePayment($payment, 'Duplicate receipt correction', User::factory()->create(['account_status' => 'active']));
        $this->assertSame('reversed', $reversed->status);
        $this->assertSame('0.00', $bank->fresh()->book_balance);
        $this->assertSame('100.00', $invoice->fresh()->balance_due);
        $originalJournal = JournalEntry::query()->findOrFail($payment->journal_entry_id);
        $this->assertSame('reversed', $originalJournal->status);
        $this->assertSame('posted', JournalEntry::query()->findOrFail($originalJournal->reversed_entry_id)->status);
    }

    public function test_payment_can_allocate_across_multiple_invoices_atomically(): void
    {
        $maker = User::factory()->create(['account_status' => 'active']);
        $approver = User::factory()->create(['account_status' => 'active']);
        $customer = AccountingCustomer::query()->create(['customer_code' => 'CUS-PAY-MULTI', 'name' => 'Multi Customer']);
        $income = ChartOfAccount::query()->where('account_code', '4020')->firstOrFail();
        $ops = app(AccountingOperationsService::class);
        $invoices = [];
        foreach ([100, 200] as $idx => $total) {
            $invoice = $ops->createCustomerInvoice(['accounting_customer_id' => $customer->id, 'invoice_date' => '2026-05-01', 'due_date' => '2026-05-31'], [['chart_of_account_id' => $income->id, 'description' => "Multi {$idx}", 'quantity' => 1, 'unit_price' => (string) $total]], $maker);
            $invoices[] = $ops->approveCustomerInvoice($invoice, $approver);
        }
        $bank = BankAccount::query()->create(['account_code' => 'BNK-PAY-MULTI', 'bank_name' => 'Synthetic Bank', 'account_name' => 'Receipts', 'account_number_masked' => '****1212', 'opening_balance' => '0.00', 'book_balance' => '0.00', 'available_balance' => '0.00', 'gl_account_id' => ChartOfAccount::query()->where('account_code', '1020')->value('id')]);
        AccountingPostingRule::query()->where('event_code', 'customer_invoice_payment')->update(['config_status' => 'approved']);
        $payment = $ops->recordPayment(['direction' => 'inflow', 'payment_category' => 'customer_receipt', 'counterparty_name' => 'Multi Customer', 'payment_date' => '2026-05-16', 'payment_method' => 'bank_transfer', 'bank_account_id' => $bank->id, 'amount' => '300.00', 'allocations' => [['allocatable_type' => 'customer_invoice', 'allocatable_id' => $invoices[0]->id, 'amount' => '100.00'], ['allocatable_type' => 'customer_invoice', 'allocatable_id' => $invoices[1]->id, 'amount' => '200.00']], 'idempotency_key' => 'payment-multi-1'], $approver);
        $this->assertCount(2, $payment->allocations);
        $this->assertSame('0.00', $invoices[0]->fresh()->balance_due);
        $this->assertSame('0.00', $invoices[1]->fresh()->balance_due);
    }

    public function test_double_entry_engine_enforces_balance_sod_immutability_reversal_and_period_locks(): void
    {
        $maker = User::factory()->create(['account_status' => 'active']);
        $checker = User::factory()->create(['account_status' => 'active']);
        $cash = ChartOfAccount::query()->where('account_code', '1020')->firstOrFail();
        $income = ChartOfAccount::query()->where('account_code', '4010')->firstOrFail();

        /** @var AccountingEngineService $engine */
        $engine = app(AccountingEngineService::class);

        // Unbalanced entry rejected
        try {
            $engine->createJournalEntry([
                'entry_date' => '2026-06-15',
                'description' => 'Unbalanced test',
            ], [
                ['chart_of_account_id' => $cash->id, 'debit_amount' => '100.00'],
                ['chart_of_account_id' => $income->id, 'credit_amount' => '90.00'],
            ], $maker);
            $this->fail('Expected InvalidArgumentException for unbalanced entry');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Balanced entry created with idempotency
        $je = $engine->createJournalEntry([
            'entry_date' => '2026-06-15',
            'description' => 'Interest collection',
            'idempotency_key' => 'test-je-1',
        ], [
            ['chart_of_account_id' => $cash->id, 'debit_amount' => '500.00'],
            ['chart_of_account_id' => $income->id, 'credit_amount' => '500.00'],
        ], $maker);

        $dup = $engine->createJournalEntry([
            'entry_date' => '2026-06-15',
            'description' => 'Interest collection',
            'idempotency_key' => 'test-je-1',
        ], [
            ['chart_of_account_id' => $cash->id, 'debit_amount' => '500.00'],
            ['chart_of_account_id' => $income->id, 'credit_amount' => '500.00'],
        ], $maker);
        $this->assertSame($je->id, $dup->id);

        // Maker cannot post own entry
        try {
            $engine->postDirectly($je, $maker);
            $this->fail('Expected LogicException for maker posting own entry');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        // Checker posts entry
        $posted = $engine->postDirectly($je, $checker);
        $this->assertSame('posted', $posted->status);
        $income->update(['is_active' => false]);
        $this->assertSame('500.00', app(FinancialReportingService::class)->trialBalance()['total_credit']);
        $income->update(['is_active' => true]);

        // Posted entry is immutable
        try {
            $engine->transitionJournalEntry($posted, 'for_review', $checker);
            $this->fail('Expected LogicException when mutating posted entry');
        } catch (LogicException) {
            $this->assertTrue(true);
        }

        // Reversal creates equal & opposite posted entry
        $reversal = $engine->reverseJournalEntry($posted, 'Posted to wrong period', $checker);
        $this->assertSame('posted', $reversal->status);
        $this->assertSame('reversed', $posted->fresh()->status);
        $trialBalance = app(FinancialReportingService::class)->trialBalance();
        $this->assertSame('0.00', $trialBalance['total_debit']);
        $this->assertSame('0.00', $trialBalance['total_credit']);

        // Locked period rejects new postings
        $period = AccountingPeriod::query()->where('code', '2026-06')->firstOrFail();
        app(AccountingOperationsService::class)->closePeriod($period, $checker);

        $this->expectException(LogicException::class);
        $engine->createJournalEntry([
            'entry_date' => '2026-06-20',
            'description' => 'Blocked locked period entry',
        ], [
            ['chart_of_account_id' => $cash->id, 'debit_amount' => '100.00'],
            ['chart_of_account_id' => $income->id, 'credit_amount' => '100.00'],
        ], $maker);
    }

    public function test_receivables_payables_duplicate_protection_internal_transfers_and_depreciation(): void
    {
        $maker = User::factory()->create(['account_status' => 'active']);
        $approver = User::factory()->create(['account_status' => 'active']);
        /** @var AccountingOperationsService $ops */
        $ops = app(AccountingOperationsService::class);
        /** @var FinancialReportingService $reporting */
        $reporting = app(FinancialReportingService::class);

        $customer = AccountingCustomer::query()->create(['customer_code' => 'CUS-T1', 'name' => 'Test Corp']);
        $incomeAcct = ChartOfAccount::query()->where('account_code', '4020')->firstOrFail();
        $inv = $ops->createCustomerInvoice([
            'accounting_customer_id' => $customer->id,
            'invoice_date' => '2026-05-01',
            'due_date' => '2026-05-31',
        ], [[
            'chart_of_account_id' => $incomeAcct->id,
            'description' => 'Processing Fee',
            'quantity' => 1,
            'unit_price' => '1000.00',
        ]], $maker);
        $inv = $ops->approveCustomerInvoice($inv, $approver);
        $this->assertSame('approved', $inv->status);

        $supplier = AccountingSupplier::query()->create(['supplier_code' => 'SUP-T1', 'name' => 'Vendor Co']);
        $expAcct = ChartOfAccount::query()->where('account_code', '5050')->firstOrFail();
        $bill = $ops->createSupplierBill([
            'accounting_supplier_id' => $supplier->id,
            'supplier_invoice_no' => 'SI-9001',
            'bill_date' => '2026-05-02',
            'due_date' => '2026-06-01',
        ], [[
            'chart_of_account_id' => $expAcct->id,
            'description' => 'Office Supplies',
            'quantity' => 1,
            'unit_price' => '400.00',
        ]], $maker);
        $ops->approveSupplierBill($bill, $approver);
        AccountingPostingRule::query()->where('event_code', 'supplier_bill_payment')->update(['config_status' => 'approved']);
        $supplierBank = BankAccount::query()->create(['account_code' => 'BNK-AP1', 'bank_name' => 'Test Bank', 'account_name' => 'Payments', 'account_number_masked' => '****8888', 'opening_balance' => '1000.00', 'book_balance' => '1000.00', 'available_balance' => '1000.00', 'gl_account_id' => ChartOfAccount::query()->where('account_code', '1020')->value('id')]);
        $supplierPayment = $ops->recordPayment(['direction' => 'outflow', 'payment_category' => 'supplier_payment', 'counterparty_name' => 'Vendor Co', 'payment_date' => '2026-05-10', 'payment_method' => 'bank_transfer', 'bank_account_id' => $supplierBank->id, 'amount' => '400.00', 'allocatable_type' => 'supplier_bill', 'allocatable_id' => $bill->id, 'idempotency_key' => 'supplier-payment-1'], $approver);
        $this->assertSame('0.00', $bill->fresh()->balance_due);
        $this->assertSame('posted', JournalEntry::query()->findOrFail($supplierPayment->journal_entry_id)->status);

        // Duplicate supplier invoice rejected
        try {
            $ops->createSupplierBill([
                'accounting_supplier_id' => $supplier->id,
                'supplier_invoice_no' => 'SI-9001',
                'bill_date' => '2026-05-03',
                'due_date' => '2026-06-02',
            ], [[
                'chart_of_account_id' => $expAcct->id,
                'description' => 'Duplicate',
                'quantity' => 1,
                'unit_price' => '400.00',
            ]], $maker);
            $this->fail('Expected duplicate supplier invoice exception');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        // Internal transfer does not inflate cash inflow/outflow
        $b1 = BankAccount::query()->create(['account_code' => 'BNK-1', 'bank_name' => 'BPI', 'account_name' => 'Main', 'account_number_masked' => '****1111', 'opening_balance' => '5000.00', 'book_balance' => '5000.00', 'available_balance' => '5000.00']);
        $b2 = BankAccount::query()->create(['account_code' => 'BNK-2', 'bank_name' => 'BDO', 'account_name' => 'Ops', 'account_number_masked' => '****2222', 'opening_balance' => '1000.00', 'book_balance' => '1000.00', 'available_balance' => '1000.00']);
        $ops->recordInternalTransfer([
            'from_bank_account_id' => $b1->id,
            'to_bank_account_id' => $b2->id,
            'transfer_date' => '2026-05-10',
            'amount' => '1500.00',
        ], $maker);
        $this->assertSame('3500.00', $b1->fresh()->book_balance);
        $this->assertSame('2500.00', $b2->fresh()->book_balance);
        $cf = $reporting->cashFlowStatement();
        $this->assertSame('0.00', $cf['total_inflow']);
        $this->assertSame('400.00', $cf['total_outflow']);

        // Fixed asset depreciation is idempotent per period
        $cat = AssetCategory::query()->firstOrFail();
        $asset = FixedAsset::query()->create([
            'asset_code' => 'FA-TEST1',
            'name' => 'Laptop',
            'asset_category_id' => $cat->id,
            'acquisition_date' => '2026-05-01',
            'acquisition_cost' => '36000.00',
            'residual_value' => '0.00',
            'useful_life_months' => 36,
            'net_book_value' => '36000.00',
        ]);
        $period = AccountingPeriod::query()->where('code', '2026-05')->firstOrFail();
        $this->assertSame(1, $ops->runDepreciationForPeriod($period, $approver));
        $this->assertSame(0, $ops->runDepreciationForPeriod($period, $approver));
        $this->assertSame('1000.00', $asset->fresh()->accumulated_depreciation);

        // Trial Balance is balanced and Ratios handle zero denominators safely
        $tb = $reporting->trialBalance();
        $this->assertTrue($tb['is_balanced']);
        $ratios = $reporting->financialRatios();
        $this->assertNull($ratios['delinquency_ratio']['value']);
    }

    public function test_ceo_and_coo_have_accounting_visibility_without_acc_membership_and_cro_is_blocked(): void
    {
        $ceo = User::factory()->create([
            'account_status' => 'active',
            'mfa_enforced' => true,
            'must_change_password' => false,
            'two_factor_secret' => encrypt('TESTSECRET'),
            'two_factor_confirmed_at' => now(),
        ]);
        $ceo->assignRole('Chief Executive Officer');

        $coo = User::factory()->create([
            'account_status' => 'active',
            'mfa_enforced' => true,
            'must_change_password' => false,
            'two_factor_secret' => encrypt('TESTSECRET'),
            'two_factor_confirmed_at' => now(),
        ]);
        $coo->assignRole('Chief Operating Officer');

        $cro = User::factory()->create(['account_status' => 'active', 'mfa_enforced' => false, 'must_change_password' => false]);
        $cro->assignRole('Client Relations Officer');

        foreach ([$ceo, $coo] as $exec) {
            $this->actingAs($exec)->get('/accounting/dashboard')->assertOk();
            $this->actingAs($exec)->get('/executive/financial-intelligence')->assertOk();
            $this->actingAs($exec)->get('/accounting/reports')->assertOk();
            $this->actingAs($exec)->get('/accounting/reports/trial-balance.csv')->assertOk();
        }

        // Unauthorized role rejected
        $this->actingAs($cro)->get('/accounting/dashboard')->assertForbidden();
        $this->actingAs($cro)->get('/accounting/reports')->assertForbidden();
        $this->actingAs($cro)->get('/executive/financial-intelligence')->assertForbidden();
    }

    public function test_invoice_bill_cancellation_and_notes_preserve_double_entry_and_audit_state(): void
    {
        $maker = User::factory()->create(['account_status' => 'active']);
        $approver = User::factory()->create(['account_status' => 'active']);
        $ops = app(AccountingOperationsService::class);
        $customer = AccountingCustomer::query()->create(['customer_code' => 'CUS-LC1', 'name' => 'Lifecycle Customer']);
        $income = ChartOfAccount::query()->where('account_code', '4020')->firstOrFail();

        $invoice = $ops->createCustomerInvoice(['accounting_customer_id' => $customer->id, 'invoice_date' => '2026-05-01', 'due_date' => '2026-05-31'], [[
            'chart_of_account_id' => $income->id, 'description' => 'Lifecycle invoice', 'quantity' => 1, 'unit_price' => '1000.00',
        ]], $maker);
        $invoice = $ops->approveCustomerInvoice($invoice, $approver);
        $note = $ops->createCreditNote($invoice, ['note_date' => '2026-05-15', 'amount' => '250.00', 'reason' => 'Approved service credit'], $approver);
        $this->assertSame('posted', $note->status);
        $this->assertSame('750.00', $invoice->fresh()->balance_due);

        $bank = BankAccount::query()->create(['account_code' => 'BNK-LC1', 'bank_name' => 'Test Bank', 'account_name' => 'Receipts', 'account_number_masked' => '****9999', 'opening_balance' => '0.00', 'book_balance' => '0.00', 'available_balance' => '0.00']);
        $bank->update(['gl_account_id' => ChartOfAccount::query()->where('account_code', '1020')->value('id')]);
        foreach (['customer_invoice_payment', 'supplier_bill_payment'] as $eventCode) {
            AccountingPostingRule::query()->where('event_code', $eventCode)->update(['config_status' => 'approved']);
        }
        $paymentData = ['direction' => 'inflow', 'payment_category' => 'customer_receipt', 'counterparty_name' => 'Lifecycle Customer', 'payment_date' => '2026-05-16', 'payment_method' => 'bank_transfer', 'bank_account_id' => $bank->id, 'amount' => '300.00', 'allocatable_type' => 'customer_invoice', 'allocatable_id' => $invoice->id, 'idempotency_key' => 'lifecycle-payment-1'];
        $firstPayment = $ops->recordPayment($paymentData, $approver);
        $this->assertSame($firstPayment->id, $ops->recordPayment($paymentData, $approver)->id);
        $this->assertNotNull($firstPayment->fresh()->journal_entry_id);
        $this->assertSame('posted', JournalEntry::query()->findOrFail($firstPayment->journal_entry_id)->status);
        $this->assertSame('450.00', $invoice->fresh()->balance_due);
        try {
            $ops->recordPayment([...$paymentData, 'amount' => '301.00'], $approver);
            $this->fail('Expected a reused key with a changed amount to be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertSame('450.00', $invoice->fresh()->balance_due);
        }
        try {
            $ops->recordPayment([...$paymentData, 'idempotency_key' => 'wrong-direction', 'direction' => 'outflow'], $approver);
            $this->fail('Expected wrong-direction allocation to be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseCount('accounting_payments', 1);
        }
        try {
            $ops->recordPayment([...$paymentData, 'idempotency_key' => 'no-funds-source', 'bank_account_id' => null], $approver);
            $this->fail('Expected a payment without a funds source to be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseCount('accounting_payments', 1);
        }
        try {
            $ops->recordPayment([...$paymentData, 'idempotency_key' => 'lifecycle-payment-2', 'amount' => '500.00'], $approver);
            $this->fail('Expected over-allocation to be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertTrue(true);
        }

        $cancelled = $ops->createCustomerInvoice(['accounting_customer_id' => $customer->id, 'invoice_date' => '2026-05-02', 'due_date' => '2026-06-01'], [[
            'chart_of_account_id' => $income->id, 'description' => 'Cancelled invoice', 'quantity' => 1, 'unit_price' => '300.00',
        ]], $maker);
        $cancelled = $ops->approveCustomerInvoice($cancelled, $approver);
        $this->assertSame('void', $ops->cancelCustomerInvoice($cancelled, 'Customer cancelled order', $approver)->status);

        $supplier = AccountingSupplier::query()->create(['supplier_code' => 'SUP-LC1', 'name' => 'Lifecycle Supplier']);
        $expense = ChartOfAccount::query()->where('account_code', '5050')->firstOrFail();
        $bill = $ops->createSupplierBill(['accounting_supplier_id' => $supplier->id, 'supplier_invoice_no' => 'LC-1', 'bill_date' => '2026-05-02', 'due_date' => '2026-06-01'], [[
            'chart_of_account_id' => $expense->id, 'description' => 'Lifecycle bill', 'quantity' => 1, 'unit_price' => '800.00',
        ]], $maker);
        $bill = $ops->approveSupplierBill($bill, $approver);
        $debit = $ops->createDebitNote($bill, ['note_date' => '2026-05-20', 'amount' => '100.00', 'reason' => 'Approved supplier adjustment'], $approver);
        $this->assertSame('posted', $debit->status);
        $this->assertSame('700.00', $bill->fresh()->balance_due);
    }

    public function test_financial_ratios_use_approved_classifications_and_average_balance_formulas(): void
    {
        $ratios = app(FinancialReportingService::class)->financialRatios('2026-12-31');

        $this->assertSame('Current Assets / Current Liabilities', $ratios['current_ratio']['formula']);
        $this->assertSame('Net Income / Average Total Assets', $ratios['return_on_assets']['formula']);
        $this->assertSame('Net Income / Average Equity', $ratios['return_on_equity']['formula']);
        $this->assertArrayHasKey('explanation', $ratios['current_ratio']);
        $this->assertArrayHasKey('explanation', $ratios['return_on_assets']);
        $this->assertStringNotContainsString('Total Assets / Total Liabilities', $ratios['current_ratio']['formula']);
    }

    public function test_accounting_policy_approval_enforces_rbac_audit_idempotency_and_blocks_dev_and_unapproved_posting(): void
    {
        $dev = User::factory()->create([
            'account_status' => 'active',
            'mfa_enforced' => true,
            'must_change_password' => false,
            'two_factor_secret' => encrypt('TESTSECRET'),
            'two_factor_confirmed_at' => now(),
        ]);
        $dev->assignRole('Developer');

        $ceo = User::factory()->create([
            'account_status' => 'active',
            'mfa_enforced' => true,
            'must_change_password' => false,
            'two_factor_secret' => encrypt('TESTSECRET'),
            'two_factor_confirmed_at' => now(),
        ]);
        $ceo->assignRole('Chief Executive Officer');

        $cro = User::factory()->create(['account_status' => 'active', 'mfa_enforced' => false, 'must_change_password' => false]);
        $cro->assignRole('Client Relations Officer');

        $taxCode = TaxCode::query()->firstOrFail();
        $postingRule = AccountingPostingRule::query()->firstOrFail();

        // Developer, CEO, and CRO must NOT be able to approve tax/accounting policies by default
        foreach ([$dev, $ceo, $cro] as $actor) {
            $this->actingAs($actor)->post("/accounting/tax-codes/{$taxCode->id}/approve")->assertForbidden();
            $this->actingAs($actor)->post("/accounting/posting-rules/{$postingRule->id}/approve")->assertForbidden();
        }

        // Unapproved posting rule cannot auto-post finalized entries
        $postingRule->update(['auto_post' => true, 'config_status' => 'pending_accounting_policy']);
        $client = Client::query()->create([
            'client_code' => 'CL-GUARD-1',
            'client_type' => 'corporate',
            'display_name' => 'Guard Test Corp',
            'status' => 'active',
        ]);
        $app = LoanApplication::query()->create([
            'application_no' => 'APP-GUARD-1',
            'primary_client_id' => $client->id,
            'status' => 'approved',
            'requested_amount' => '10000.00',
            'loan_purpose' => 'Working capital',
            'created_by' => $ceo->id,
        ]);
        $loan = LoanAccount::query()->create([
            'loan_application_id' => $app->id,
            'primary_client_id' => $client->id,
            'principal_amount' => '10000.00',
            'total_interest' => '1000.00',
            'total_payable' => '11000.00',
            'principal_outstanding' => '10000.00',
            'interest_outstanding' => '1000.00',
            'total_receivable_outstanding' => '11000.00',
            'monthly_interest_rate' => '0.0200',
            'tenor_months' => 5,
            'payment_frequency' => 'monthly',
            'loan_date' => '2026-06-01',
            'first_payment_date' => '2026-07-01',
            'operational_status' => 'active',
        ]);
        $posting = app(LendingAccountingService::class)->recordLoanEvent(
            $postingRule->event_code,
            $loan,
            '1000.00',
            'unapproved-rule-guard-1',
            $ceo,
        );
        $this->assertSame('draft', $posting->journalEntry->status);

        // Authorized policy approver can approve with audit trail and safe duplicate handling
        $approver = User::factory()->create(['account_status' => 'active', 'mfa_enforced' => false, 'must_change_password' => false]);
        $approver->givePermissionTo('accounting.policy.approve');

        $this->actingAs($approver)->post("/accounting/tax-codes/{$taxCode->id}/approve")->assertRedirect();
        $this->assertSame('approved', $taxCode->fresh()->config_status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'accounting.tax_code.approved',
            'actor_id' => $approver->id,
            'resource_id' => $taxCode->id,
        ]);

        // Duplicate approval is a safe idempotent no-op
        $this->actingAs($approver)->post("/accounting/tax-codes/{$taxCode->id}/approve")->assertRedirect();
        $this->assertSame(1, AuditLog::query()->where('action', 'accounting.tax_code.approved')->where('resource_id', $taxCode->id)->count());

        $this->actingAs($approver)->post("/accounting/posting-rules/{$postingRule->id}/approve")->assertRedirect();
        $this->assertSame('approved', $postingRule->fresh()->config_status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'accounting.posting_rule.approved',
            'actor_id' => $approver->id,
            'resource_id' => $postingRule->id,
        ]);
    }
}
