<?php

namespace App\Http\Controllers\Accounting;

use App\Domain\Accounting\AccountingEngineService;
use App\Domain\Accounting\AccountingOperationsService;
use App\Domain\Accounting\FinancialReportingService;
use App\Domain\Accounting\LendingAccountingService;
use App\Domain\Accounting\Money;
use App\Domain\Audit\AuditLogger;
use App\Domain\Auth\EnterpriseAuthorizationService;
use App\Http\Controllers\Controller;
use App\Models\Accounting\AccountingCustomer;
use App\Models\Accounting\AccountingExpense;
use App\Models\Accounting\AccountingJournal;
use App\Models\Accounting\AccountingPayment;
use App\Models\Accounting\AccountingPeriod;
use App\Models\Accounting\AccountingPostingRule;
use App\Models\Accounting\AccountingSetting;
use App\Models\Accounting\AccountingSupplier;
use App\Models\Accounting\AssetCategory;
use App\Models\Accounting\BankAccount;
use App\Models\Accounting\BankReconciliation;
use App\Models\Accounting\BankReconciliationMatch;
use App\Models\Accounting\BankStatementImport;
use App\Models\Accounting\BankStatementLine;
use App\Models\Accounting\BankTransaction;
use App\Models\Accounting\Budget;
use App\Models\Accounting\BudgetLine;
use App\Models\Accounting\CashAccount;
use App\Models\Accounting\CashAdvance;
use App\Models\Accounting\CustomerInvoice;
use App\Models\Accounting\ExpenseCategory;
use App\Models\Accounting\FiscalYear;
use App\Models\Accounting\FixedAsset;
use App\Models\Accounting\InternalTransfer;
use App\Models\Accounting\LoanSubledgerEntry;
use App\Models\Accounting\PettyCashFund;
use App\Models\Accounting\SupplierBill;
use App\Models\Accounting\TaxCode;
use App\Models\Accounting\TaxFilingSchedule;
use App\Models\Accounting\TaxTransaction;
use App\Models\ChartOfAccount;
use App\Models\Department;
use App\Models\JournalEntry;
use App\Models\LoanAccount;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AccountingWorkspaceController extends Controller
{
    public function __construct(
        private readonly AccountingEngineService $engine,
        private readonly AccountingOperationsService $operations,
        private readonly FinancialReportingService $reporting,
        private readonly LendingAccountingService $lendingAccounting,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function receivables(Request $request): Response
    {
        abort_unless($request->user()?->can('accounting.transactions.view') || $request->user()?->can('accounting.view'), 403);

        return Inertia::render('accounting/receivables', [
            'customers' => AccountingCustomer::query()->orderBy('name')->get(),
            'invoices' => CustomerInvoice::query()->with(['customer:id,name,customer_code', 'lines'])->latest()->limit(50)->get(),
            'payments' => AccountingPayment::query()->where('direction', 'inflow')->latest()->limit(50)->get(),
            'loanReceivables' => LoanAccount::query()->with('primaryClient:id,display_name,client_code')->latest()->limit(50)->get(),
            'aging' => $this->reporting->agingDistribution('receivables'),
            'incomeAccounts' => ChartOfAccount::query()->where('account_type', 'income')->where('is_active', true)->orderBy('account_code')->get(['id', 'account_code', 'account_name']),
            'bankAccounts' => BankAccount::query()->where('is_active', true)->get(['id', 'account_code', 'bank_name', 'account_number_masked']),
        ]);
    }

    public function storeCustomer(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'tin' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:48'],
            'billing_address' => ['nullable', 'string', 'max:500'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);

        AccountingCustomer::query()->create([
            'customer_code' => 'CUS-'.strtoupper(Str::random(6)),
            ...$validated,
            'payment_terms_days' => $validated['payment_terms_days'] ?? 30,
        ]);

        return back()->with('status', 'Customer profile created.');
    }

    public function storeInvoice(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.create'), 403);

        $validated = $request->validate([
            'accounting_customer_id' => ['required', 'integer', 'exists:accounting_customers,id'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'chart_of_account_id' => ['required', 'integer', 'exists:chart_of_accounts,id'],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit_price' => ['required', 'numeric', 'min:0.01'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $this->operations->createCustomerInvoice($validated, [[
            'chart_of_account_id' => $validated['chart_of_account_id'],
            'description' => $validated['description'],
            'quantity' => $validated['quantity'],
            'unit_price' => $validated['unit_price'],
            'tax_rate' => $validated['tax_rate'] ?? 0,
        ]], $request->user());

        return back()->with('status', 'Customer invoice created.');
    }

    public function approveInvoice(Request $request, CustomerInvoice $invoice): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.approve'), 403);

        try {
            $this->operations->approveCustomerInvoice($invoice, $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['invoice' => $e->getMessage()]);
        }

        return back()->with('status', 'Customer invoice approved and posted.');
    }

    public function updateInvoice(Request $request, CustomerInvoice $invoice): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.create'), 403);
        $validated = $request->validate(['invoice_date' => ['required', 'date'], 'due_date' => ['required', 'date', 'after_or_equal:invoice_date'], 'description' => ['required', 'string', 'max:255'], 'quantity' => ['required', 'numeric', 'min:0.01'], 'unit_price' => ['required', 'numeric', 'min:0.01'], 'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100']]);
        try {
            $this->operations->updateDraftCustomerInvoice($invoice, $validated, $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['invoice' => $e->getMessage()]);
        }

        return back()->with('status', 'Draft customer invoice updated.');
    }

    public function cancelInvoice(Request $request, CustomerInvoice $invoice): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.approve'), 403);
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        try {
            $this->operations->cancelCustomerInvoice($invoice, $validated['reason'], $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['invoice' => $e->getMessage()]);
        }

        return back()->with('status', 'Customer invoice cancelled with an audited reversal.');
    }

    public function createCreditNote(Request $request, CustomerInvoice $invoice): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.create'), 403);
        $validated = $request->validate(['note_date' => ['required', 'date'], 'amount' => ['required', 'numeric', 'min:0.01'], 'reason' => ['required', 'string', 'min:5', 'max:500']]);
        try {
            $this->operations->createCreditNote($invoice, $validated, $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['invoice' => $e->getMessage()]);
        }

        return back()->with('status', 'Credit note posted and allocated to the invoice.');
    }

    public function customerStatement(Request $request, AccountingCustomer $customer): StreamedResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.view') || $request->user()?->can('accounting.view'), 403);
        $invoices = CustomerInvoice::query()->where('accounting_customer_id', $customer->id)->orderBy('invoice_date')->get();

        return response()->streamDownload(function () use ($customer, $invoices): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Customer Statement', $customer->customer_code, $customer->name]);
            fputcsv($out, ['Invoice', 'Date', 'Due Date', 'Status', 'Total', 'Paid', 'Balance']);
            foreach ($invoices as $invoice) {
                fputcsv($out, [$invoice->invoice_number, $invoice->invoice_date?->toDateString(), $invoice->due_date?->toDateString(), $invoice->status, $invoice->total_amount, $invoice->paid_amount, $invoice->balance_due]);
            }
            fclose($out);
        }, 'customer-statement-'.$customer->customer_code.'.csv');
    }

    public function payables(Request $request): Response
    {
        abort_unless($request->user()?->can('accounting.transactions.view') || $request->user()?->can('accounting.view'), 403);

        return Inertia::render('accounting/payables', [
            'suppliers' => AccountingSupplier::query()->orderBy('name')->get(),
            'bills' => SupplierBill::query()->with(['supplier:id,name,supplier_code', 'lines'])->latest()->limit(50)->get(),
            'payments' => AccountingPayment::query()->where('direction', 'outflow')->latest()->limit(50)->get(),
            'aging' => $this->reporting->agingDistribution('payables'),
            'expenseAccounts' => ChartOfAccount::query()->whereIn('account_type', ['expense', 'asset'])->where('is_active', true)->orderBy('account_code')->get(['id', 'account_code', 'account_name']),
            'bankAccounts' => BankAccount::query()->where('is_active', true)->get(['id', 'account_code', 'bank_name', 'account_number_masked']),
        ]);
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'tin' => ['nullable', 'string', 'max:32'],
            'tax_classification' => ['required', 'in:vat_registered,non_vat,exempt'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:48'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);

        AccountingSupplier::query()->create([
            'supplier_code' => 'SUP-'.strtoupper(Str::random(6)),
            ...$validated,
        ]);

        return back()->with('status', 'Supplier profile created.');
    }

    public function storeBill(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.create'), 403);

        $validated = $request->validate([
            'accounting_supplier_id' => ['required', 'integer', 'exists:accounting_suppliers,id'],
            'supplier_invoice_no' => ['nullable', 'string', 'max:64'],
            'bill_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:bill_date'],
            'chart_of_account_id' => ['required', 'integer', 'exists:chart_of_accounts,id'],
            'description' => ['required', 'string', 'max:255'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit_price' => ['required', 'numeric', 'min:0.01'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'ewt_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        try {
            $this->operations->createSupplierBill($validated, [[
                'chart_of_account_id' => $validated['chart_of_account_id'],
                'description' => $validated['description'],
                'quantity' => $validated['quantity'],
                'unit_price' => $validated['unit_price'],
                'tax_rate' => $validated['tax_rate'] ?? 0,
                'ewt_rate' => $validated['ewt_rate'] ?? 0,
            ]], $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['bill' => $e->getMessage()]);
        }

        return back()->with('status', 'Supplier bill created.');
    }

    public function approveBill(Request $request, SupplierBill $bill): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.approve'), 403);

        try {
            $this->operations->approveSupplierBill($bill, $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['bill' => $e->getMessage()]);
        }

        return back()->with('status', 'Supplier bill approved for payment.');
    }

    public function updateBill(Request $request, SupplierBill $bill): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.create'), 403);
        $validated = $request->validate(['supplier_invoice_no' => ['nullable', 'string', 'max:64'], 'bill_date' => ['required', 'date'], 'due_date' => ['required', 'date', 'after_or_equal:bill_date'], 'description' => ['required', 'string', 'max:255'], 'quantity' => ['required', 'numeric', 'min:0.01'], 'unit_price' => ['required', 'numeric', 'min:0.01'], 'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100']]);
        try {
            $this->operations->updateDraftSupplierBill($bill, $validated, $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['bill' => $e->getMessage()]);
        }

        return back()->with('status', 'Draft supplier bill updated.');
    }

    public function cancelBill(Request $request, SupplierBill $bill): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.approve'), 403);
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        try {
            $this->operations->cancelSupplierBill($bill, $validated['reason'], $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['bill' => $e->getMessage()]);
        }

        return back()->with('status', 'Supplier bill cancelled with an audited reversal.');
    }

    public function createDebitNote(Request $request, SupplierBill $bill): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.create'), 403);
        $validated = $request->validate(['note_date' => ['required', 'date'], 'amount' => ['required', 'numeric', 'min:0.01'], 'reason' => ['required', 'string', 'min:5', 'max:500']]);
        try {
            $this->operations->createDebitNote($bill, $validated, $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['bill' => $e->getMessage()]);
        }

        return back()->with('status', 'Debit note posted and allocated to the supplier bill.');
    }

    public function supplierStatement(Request $request, AccountingSupplier $supplier): StreamedResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.view') || $request->user()?->can('accounting.view'), 403);
        $bills = SupplierBill::query()->where('accounting_supplier_id', $supplier->id)->orderBy('bill_date')->get();

        return response()->streamDownload(function () use ($supplier, $bills): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Supplier Statement', $supplier->supplier_code, $supplier->name]);
            fputcsv($out, ['Bill', 'Date', 'Due Date', 'Status', 'Total', 'Paid', 'Balance']);
            foreach ($bills as $bill) {
                fputcsv($out, [$bill->bill_number, $bill->bill_date?->toDateString(), $bill->due_date?->toDateString(), $bill->status, $bill->total_amount, $bill->paid_amount, $bill->balance_due]);
            }
            fclose($out);
        }, 'supplier-statement-'.$supplier->supplier_code.'.csv');
    }

    public function treasury(Request $request): Response
    {
        abort_unless($request->user()?->can('accounting.transactions.view') || $request->user()?->can('accounting.view'), 403);

        return Inertia::render('accounting/treasury', [
            'bankAccounts' => BankAccount::query()->orderBy('account_code')->get(),
            'cashAccounts' => CashAccount::query()->orderBy('code')->get(),
            'payments' => AccountingPayment::query()->latest()->limit(50)->get(),
            'transfers' => InternalTransfer::query()->latest()->limit(30)->get(),
            'bankTransactions' => BankTransaction::query()->with('bankAccount:id,bank_name,account_code')->latest()->limit(50)->get(),
            'reconciliations' => BankReconciliation::query()->with('bankAccount:id,bank_name,account_code')->latest()->limit(20)->get(),
            'statementLines' => BankStatementLine::query()->latest()->limit(100)->get(),
            'pettyCashFunds' => PettyCashFund::query()->with('custodian:id,name')->get(),
            'cashAdvances' => CashAdvance::query()->with('employee:id,name', 'department:id,name')->latest()->limit(30)->get(),
            'glCashAccounts' => ChartOfAccount::query()->where('account_type', 'asset')->where('is_active', true)->orderBy('account_code')->get(['id', 'account_code', 'account_name']),
        ]);
    }

    public function createBankReconciliation(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.create'), 403);
        $validated = $request->validate(['bank_account_id' => ['required', 'integer', 'exists:bank_accounts,id'], 'statement_date' => ['required', 'date'], 'statement_ending_balance' => ['required', 'numeric', 'min:0']]);
        $bank = BankAccount::query()->findOrFail($validated['bank_account_id']);
        $book = Money::fromDecimal((string) $bank->book_balance);
        $statement = Money::fromDecimal((string) $validated['statement_ending_balance']);
        $difference = $statement->subtract($book);
        $reconciliation = BankReconciliation::query()->create([
            'reconciliation_number' => 'REC-'.now('Asia/Manila')->format('Ymd').'-'.strtoupper(Str::random(5)),
            'bank_account_id' => $bank->id,
            'statement_date' => $validated['statement_date'],
            'statement_ending_balance' => $statement->toDecimal(),
            'book_ending_balance' => $book->toDecimal(),
            'difference' => $difference->toDecimal(),
            'status' => 'draft',
        ]);
        $this->auditLogger->log('accounting.bank.reconciliation.created', BankReconciliation::class, $reconciliation->id, null, ['status' => $reconciliation->status, 'difference' => $reconciliation->difference], $request->user());

        return back()->with('status', 'Draft bank reconciliation saved for statement-line matching and review.');
    }

    public function importBankStatement(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.create'), 403);
        $validated = $request->validate(['bank_account_id' => ['required', 'integer', 'exists:bank_accounts,id'], 'statement_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);
        /** @var UploadedFile $file */
        $file = $validated['statement_file'];
        $contents = file_get_contents($file->getRealPath());
        $hash = hash('sha256', $contents);
        if (BankStatementImport::query()->where('bank_account_id', $validated['bank_account_id'])->where('file_hash', $hash)->exists()) {
            return back()->withErrors(['statement_file' => 'This statement file was already imported for the selected bank account.']);
        }
        $rows = array_map('str_getcsv', preg_split('/\r\n|\r|\n/', trim($contents)) ?: []);
        $header = array_map(static fn ($value) => strtolower(trim((string) $value)), array_shift($rows) ?? []);
        $required = ['date', 'description', 'debit', 'credit'];
        if (array_diff($required, $header)) {
            return back()->withErrors(['statement_file' => 'CSV must contain date, description, debit and credit columns.']);
        }
        $index = array_flip($header);
        $validRows = array_values(array_filter($rows, static fn ($row) => count($row) >= count($header) && ! empty(trim((string) ($row[$index['date']] ?? '')))));
        if ($validRows === []) {
            return back()->withErrors(['statement_file' => 'The statement contains no transaction rows.']);
        }
        $import = DB::transaction(function () use ($validated, $file, $hash, $validRows, $index, $request): BankStatementImport {
            $dates = array_map(static fn ($row) => (string) $row[$index['date']], $validRows);
            $record = BankStatementImport::query()->create(['bank_account_id' => $validated['bank_account_id'], 'filename' => $file->getClientOriginalName(), 'file_hash' => $hash, 'statement_from' => min($dates), 'statement_to' => max($dates), 'line_count' => count($validRows), 'imported_by' => $request->user()->id]);
            foreach ($validRows as $row) {
                BankStatementLine::query()->create(['bank_statement_import_id' => $record->id, 'bank_account_id' => $validated['bank_account_id'], 'line_date' => $row[$index['date']], 'description' => $row[$index['description']], 'reference_no' => $index['reference'] ?? null ? ($row[$index['reference']] ?? null) : null, 'debit_amount' => $row[$index['debit']] ?: 0, 'credit_amount' => $row[$index['credit']] ?: 0, 'balance' => $index['balance'] ?? null ? ($row[$index['balance']] ?? null) : null, 'match_status' => 'unmatched']);
            }

            return $record;
        });
        $this->auditLogger->log('accounting.bank.statement.imported', BankStatementImport::class, $import->id, null, ['line_count' => $import->line_count, 'file_hash' => $hash], $request->user());

        return back()->with('status', "Imported {$import->line_count} bank statement lines.");
    }

    public function matchBankStatementLine(Request $request, BankStatementLine $line): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.approve'), 403);
        $validated = $request->validate(['bank_transaction_id' => ['required', 'integer', 'exists:bank_transactions,id']]);
        try {
            DB::transaction(function () use ($line, $validated, $request): void {
                $lockedLine = BankStatementLine::query()->whereKey($line->id)->lockForUpdate()->firstOrFail();
                $transaction = BankTransaction::query()->whereKey($validated['bank_transaction_id'])->lockForUpdate()->firstOrFail();
                if ($lockedLine->match_status === 'matched' || $transaction->is_reconciled
                    || BankReconciliationMatch::query()->where('bank_statement_line_id', $lockedLine->id)->orWhere('bank_transaction_id', $transaction->id)->exists()) {
                    throw new \LogicException('The statement line or bank transaction is already matched.');
                }
                if ((int) $transaction->bank_account_id !== (int) $lockedLine->bank_account_id) {
                    throw new \LogicException('The statement line and bank transaction belong to different accounts.');
                }
                $isInflow = in_array($transaction->transaction_type, ['deposit', 'transfer_in', 'interest'], true);
                $isOutflow = in_array($transaction->transaction_type, ['withdrawal', 'transfer_out', 'fee'], true);
                $lineAmount = Money::fromDecimal((string) ($isInflow ? $lockedLine->credit_amount : $lockedLine->debit_amount));
                $oppositeAmount = Money::fromDecimal((string) ($isInflow ? $lockedLine->debit_amount : $lockedLine->credit_amount));
                if ((! $isInflow && ! $isOutflow) || ! $oppositeAmount->isZero()
                    || ! $lineAmount->equals(Money::fromDecimal((string) $transaction->amount))) {
                    throw new \LogicException('Statement direction and amount must match the book transaction.');
                }
                $reconciliation = BankReconciliation::query()->where('bank_account_id', $lockedLine->bank_account_id)
                    ->where('status', 'draft')->latest('id')->first();
                if (! $reconciliation || $lockedLine->line_date->greaterThan($reconciliation->statement_date)) {
                    throw new \LogicException('Create a draft reconciliation covering this statement date before matching.');
                }
                BankReconciliationMatch::query()->create(['bank_reconciliation_id' => $reconciliation->id, 'bank_statement_line_id' => $lockedLine->id, 'bank_transaction_id' => $transaction->id, 'matched_amount' => $transaction->amount]);
                $lockedLine->update(['match_status' => 'matched']);
                $transaction->update(['is_reconciled' => true]);
                $this->auditLogger->log('accounting.bank.statement.matched', BankStatementLine::class, $lockedLine->id, ['match_status' => 'unmatched'], ['match_status' => 'matched', 'bank_transaction_id' => $transaction->id], $request->user());
            });
        } catch (\LogicException $e) {
            return back()->withErrors(['line' => $e->getMessage()]);
        }

        return back()->with('status', 'Bank statement line matched.');
    }

    public function storeBankAccount(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.configure'), 403);

        $validated = $request->validate([
            'bank_name' => ['required', 'string', 'max:120'],
            'account_name' => ['required', 'string', 'max:120'],
            'account_number' => ['required', 'string', 'max:64'],
            'opening_balance' => ['required', 'numeric', 'min:0'],
            'gl_account_id' => ['nullable', 'integer', 'exists:chart_of_accounts,id'],
        ]);

        $raw = preg_replace('/\s+/', '', $validated['account_number']);
        $masked = str_repeat('*', max(0, strlen($raw) - 4)).substr($raw, -4);

        BankAccount::query()->create([
            'account_code' => 'BNK-'.strtoupper(Str::random(5)),
            'bank_name' => $validated['bank_name'],
            'account_name' => $validated['account_name'],
            'account_number_encrypted' => $raw,
            'account_number_masked' => $masked,
            'gl_account_id' => $validated['gl_account_id'] ?? null,
            'opening_balance' => $validated['opening_balance'],
            'book_balance' => $validated['opening_balance'],
            'available_balance' => $validated['opening_balance'],
        ]);

        return back()->with('status', 'Bank account created.');
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $direction = $request->input('direction', 'inflow');
        abort_unless(
            $direction === 'outflow'
                ? $request->user()?->can('accounting.payments.release')
                : $request->user()?->can('accounting.transactions.create'),
            403
        );

        $validated = $request->validate([
            'direction' => ['required', 'in:inflow,outflow'],
            'payment_category' => ['required', 'string', 'max:48'],
            'counterparty_name' => ['nullable', 'string', 'max:255'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'in:bank_transfer,cheque,cash,online'],
            'bank_account_id' => ['nullable', 'integer', 'exists:bank_accounts,id'],
            'cash_account_id' => ['nullable', 'integer', 'exists:cash_accounts,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference_no' => ['nullable', 'string', 'max:64'],
            'allocatable_type' => ['required_with:allocatable_id', 'nullable', 'in:customer_invoice,supplier_bill'],
            'allocatable_id' => ['required_with:allocatable_type', 'nullable', 'integer'],
            'allocations' => ['nullable', 'array', 'min:1'],
            'allocations.*.allocatable_type' => ['required', 'in:customer_invoice,supplier_bill'],
            'allocations.*.allocatable_id' => ['required', 'integer'],
            'allocations.*.amount' => ['required', 'numeric', 'min:0.01'],
            'idempotency_key' => ['required', 'string', 'max:128'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->operations->recordPayment($validated, $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('status', 'Payment recorded.');
    }

    public function reversePayment(Request $request, AccountingPayment $payment): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.reverse'), 403);
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        try {
            $this->operations->reversePayment($payment, $validated['reason'], $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('status', 'Payment reversed with an audited journal reversal.');
    }

    public function storeInternalTransfer(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.create'), 403);

        $validated = $request->validate([
            'from_bank_account_id' => ['nullable', 'integer', 'exists:bank_accounts,id'],
            'to_bank_account_id' => ['nullable', 'integer', 'exists:bank_accounts,id'],
            'transfer_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'memo' => ['nullable', 'string', 'max:255'],
        ]);

        $this->operations->recordInternalTransfer($validated, $request->user());

        return back()->with('status', 'Internal fund transfer posted.');
    }

    public function expensesAssetsBudgets(Request $request): Response
    {
        abort_unless($request->user()?->can('accounting.transactions.view') || $request->user()?->can('accounting.view'), 403);

        return Inertia::render('accounting/expenses-assets', [
            'expenses' => AccountingExpense::query()->with(['category:id,name', 'department:id,name'])->latest()->limit(50)->get(),
            'expenseCategories' => ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'assets' => FixedAsset::query()->with(['category:id,name', 'department:id,name'])->latest()->get(),
            'assetCategories' => AssetCategory::query()->orderBy('name')->get(),
            'budgets' => Budget::query()->with(['department:id,name', 'lines.account:id,account_code,account_name'])->latest()->get(),
            'periods' => AccountingPeriod::query()->orderBy('start_date')->get(['id', 'code', 'name', 'status']),
            'fiscalYears' => FiscalYear::query()->orderBy('start_date', 'desc')->get(['id', 'code', 'name']),
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'expenseAccounts' => ChartOfAccount::query()->where('account_type', 'expense')->where('is_active', true)->orderBy('account_code')->get(['id', 'account_code', 'account_name']),
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.create'), 403);

        $validated = $request->validate([
            'expense_category_id' => ['required', 'integer', 'exists:expense_categories,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'expense_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        AccountingExpense::query()->create([
            'expense_number' => 'EXP-'.now('Asia/Manila')->format('Ymd').'-'.strtoupper(Str::random(5)),
            ...$validated,
            'status' => 'submitted',
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Operating expense submitted.');
    }

    public function decideExpense(Request $request, AccountingExpense $expense): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.approve'), 403);
        $validated = $request->validate(['decision' => ['required', 'in:approved,rejected']]);
        if (! in_array($expense->status, ['submitted', 'for_review'], true)) {
            return back()->withErrors(['expense' => 'Only submitted expenses can be decided.']);
        }
        if ((int) $expense->created_by === (int) $request->user()->id) {
            return back()->withErrors(['expense' => 'The expense maker cannot decide the same expense.']);
        }
        $before = $expense->status;
        $expense->update(['status' => $validated['decision'], 'approved_by' => $validated['decision'] === 'approved' ? $request->user()->id : null]);
        $this->auditLogger->log('accounting.expense.decided', AccountingExpense::class, $expense->id, ['status' => $before], ['status' => $expense->status], $request->user());

        return back()->with('status', "Expense {$expense->expense_number} {$validated['decision']}.");
    }

    public function storeFixedAsset(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.assets.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'asset_category_id' => ['required', 'integer', 'exists:asset_categories,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'location' => ['nullable', 'string', 'max:255'],
            'acquisition_date' => ['required', 'date'],
            'acquisition_cost' => ['required', 'numeric', 'min:0.01'],
            'residual_value' => ['nullable', 'numeric', 'min:0'],
            'useful_life_months' => ['required', 'integer', 'min:1', 'max:600'],
        ]);

        FixedAsset::query()->create([
            'asset_code' => 'FA-'.strtoupper(Str::random(6)),
            ...$validated,
            'residual_value' => $validated['residual_value'] ?? 0,
            'depreciation_method' => 'straight_line',
            'accumulated_depreciation' => 0,
            'net_book_value' => $validated['acquisition_cost'],
            'status' => 'active',
        ]);

        return back()->with('status', 'Fixed asset registered.');
    }

    public function runDepreciation(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.assets.manage'), 403);

        $validated = $request->validate([
            'accounting_period_id' => ['required', 'integer', 'exists:accounting_periods,id'],
        ]);

        $period = AccountingPeriod::query()->findOrFail($validated['accounting_period_id']);
        try {
            $count = $this->operations->runDepreciationForPeriod($period, $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['depreciation' => $e->getMessage()]);
        }

        return back()->with('status', "Depreciation processed for {$count} active asset(s).");
    }

    public function retireAsset(Request $request, FixedAsset $asset): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.assets.manage'), 403);
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        if ($asset->status !== 'active') {
            return back()->withErrors(['asset' => 'Only active assets can be retired.']);
        }
        $asset->update(['status' => 'retired']);
        $this->auditLogger->log('accounting.asset.retired', FixedAsset::class, $asset->id, ['status' => 'active'], ['status' => 'retired', 'reason' => $validated['reason']], $request->user());

        return back()->with('status', "Asset {$asset->asset_code} retired.");
    }

    public function storeBudget(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.budgets.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'fiscal_year_id' => ['required', 'integer', 'exists:fiscal_years,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'chart_of_account_id' => ['required', 'integer', 'exists:chart_of_accounts,id'],
            'allocated_amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        $budget = Budget::query()->create([
            'budget_code' => 'BUD-'.strtoupper(Str::random(6)),
            'name' => $validated['name'],
            'fiscal_year_id' => $validated['fiscal_year_id'],
            'department_id' => $validated['department_id'] ?? null,
            'period_scope' => 'annual',
            'status' => 'draft',
            'total_allocated' => $validated['allocated_amount'],
            'created_by' => $request->user()->id,
        ]);

        BudgetLine::query()->create([
            'budget_id' => $budget->id,
            'chart_of_account_id' => $validated['chart_of_account_id'],
            'allocated_amount' => $validated['allocated_amount'],
        ]);

        return back()->with('status', 'Budget created.');
    }

    public function approveBudget(Request $request, Budget $budget): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.approve'), 403);
        if ($budget->status !== 'draft') {
            return back()->withErrors(['budget' => 'Only draft budgets can be approved.']);
        }
        if ((int) $budget->created_by === (int) $request->user()->id) {
            return back()->withErrors(['budget' => 'The budget maker cannot approve the same budget.']);
        }
        $budget->update(['status' => 'approved', 'approved_by' => $request->user()->id]);
        $this->auditLogger->log('accounting.budget.approved', Budget::class, $budget->id, ['status' => 'draft'], ['status' => 'approved'], $request->user());

        return back()->with('status', "Budget {$budget->budget_code} approved.");
    }

    public function taxAndOperations(Request $request): Response
    {
        abort_unless($request->user()?->can('accounting.view'), 403);

        return Inertia::render('accounting/tax-operations', [
            'taxCodes' => TaxCode::query()->orderBy('code')->get(),
            'taxTransactions' => TaxTransaction::query()->with('taxCode:id,code,name')->latest()->limit(50)->get(),
            'taxSchedules' => TaxFilingSchedule::query()->orderBy('deadline_date')->get(),
            'periods' => AccountingPeriod::query()->with('fiscalYear:id,code,name')->orderBy('start_date')->get(),
            'journals' => AccountingJournal::query()->orderBy('code')->get(),
            'postingRules' => AccountingPostingRule::query()->with(['debitAccount:id,account_code,account_name', 'creditAccount:id,account_code,account_name'])->orderBy('event_code')->get(),
            'settings' => AccountingSetting::query()->orderBy('key')->get(),
            'subledgerEntries' => LoanSubledgerEntry::query()->with('loanAccount:id,account_no')->latest()->limit(40)->get(),
            'reconciliation' => $this->lendingAccounting->reconcileSubledgerVsGl(),
        ]);
    }

    public function closePeriod(Request $request, AccountingPeriod $period): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.periods.close'), 403);

        try {
            $this->operations->closePeriod($period, $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['period' => $e->getMessage()]);
        }

        return back()->with('status', "Accounting period {$period->code} locked.");
    }

    public function reopenPeriod(Request $request, AccountingPeriod $period): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.periods.reopen'), 403);

        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        try {
            $this->operations->reopenPeriod($period, $validated['reason'], $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['period' => $e->getMessage()]);
        }

        return back()->with('status', "Accounting period {$period->code} reopened.");
    }

    public function transitionEntry(Request $request, JournalEntry $journalEntry): RedirectResponse
    {
        $target = (string) $request->input('status', 'posted');
        $perm = match ($target) {
            'for_review' => 'accounting.transactions.submit',
            'approved' => 'accounting.transactions.approve',
            'posted' => 'accounting.post',
            default => 'accounting.transactions.review',
        };
        abort_unless($request->user()?->can($perm), 403);

        try {
            $this->engine->transitionJournalEntry($journalEntry, $target, $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['journal' => $e->getMessage()]);
        }

        return back()->with('status', "Journal entry {$journalEntry->entry_number} transitioned to {$target}.");
    }

    public function reverseEntry(Request $request, JournalEntry $journalEntry): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.reverse'), 403);

        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        try {
            $this->engine->reverseJournalEntry($journalEntry, $validated['reason'], $request->user());
        } catch (Throwable $e) {
            return back()->withErrors(['journal' => $e->getMessage()]);
        }

        return back()->with('status', "Journal entry {$journalEntry->entry_number} reversed.");
    }

    public function approveTaxCode(Request $request, TaxCode $taxCode): RedirectResponse
    {
        $this->assertCanApprovePolicy($request->user());

        if ($taxCode->config_status === 'approved') {
            return back()->with('status', "Tax code {$taxCode->code} is already approved.");
        }

        $previous = $taxCode->config_status;
        $taxCode->update(['config_status' => 'approved']);

        $this->auditLogger->log('accounting.tax_code.approved', TaxCode::class, $taxCode->id, [
            'config_status' => $previous,
        ], [
            'config_status' => 'approved',
            'approved_at' => now()->toIso8601String(),
        ], $request->user());

        return back()->with('status', "Tax code {$taxCode->code} approved.");
    }

    public function approvePostingRule(Request $request, AccountingPostingRule $postingRule): RedirectResponse
    {
        $this->assertCanApprovePolicy($request->user());

        if ($postingRule->config_status === 'approved') {
            return back()->with('status', "Posting rule {$postingRule->event_code} is already approved.");
        }

        $previous = $postingRule->config_status;
        $postingRule->update(['config_status' => 'approved', 'auto_post' => true]);

        $this->auditLogger->log('accounting.posting_rule.approved', AccountingPostingRule::class, $postingRule->id, [
            'config_status' => $previous,
            'auto_post' => false,
        ], [
            'config_status' => 'approved',
            'auto_post' => true,
            'approved_at' => now()->toIso8601String(),
        ], $request->user());

        return back()->with('status', "Posting rule {$postingRule->event_code} approved and enabled.");
    }

    private function assertCanApprovePolicy(?User $user): void
    {
        abort_unless($user !== null && $user->isOperational(), 403);
        abort_if(
            $user->hasAnyRole(EnterpriseAuthorizationService::TECHNICAL_ADMIN_ROLES),
            403,
            'Segregation of duties: technical administrators cannot approve accounting or tax policies.'
        );
        abort_unless($user->hasPermissionTo('accounting.policy.approve'), 403);
    }
}
