<?php

namespace Database\Seeders;

use App\Models\Accounting\AccountingJournal;
use App\Models\Accounting\AccountingPeriod;
use App\Models\Accounting\AccountingPostingRule;
use App\Models\Accounting\AccountingSetting;
use App\Models\Accounting\AssetCategory;
use App\Models\Accounting\ExpenseCategory;
use App\Models\Accounting\FiscalYear;
use App\Models\Accounting\TaxCode;
use App\Models\Accounting\TaxRate;
use App\Models\ChartOfAccount;
use App\Models\Department;
use Illuminate\Database\Seeder;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccountingEnterpriseSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // 1. Official Accounting Department (ACC) — idempotent, no duplicates
        $existingAcc = Department::query()
            ->where('code', 'ACC')
            ->orWhere('name', 'Accounting')
            ->first();

        if ($existingAcc) {
            $existingAcc->update([
                'code' => 'ACC',
                'name' => 'Accounting',
                'description' => $existingAcc->description ?: 'Corporate accounting, treasury, AR/AP, tax compliance, and financial reporting',
                'is_active' => true,
            ]);
        } else {
            Department::query()->create([
                'code' => 'ACC',
                'name' => 'Accounting',
                'description' => 'Corporate accounting, treasury, AR/AP, tax compliance, and financial reporting',
                'is_active' => true,
            ]);
        }

        // 2. Granular Accounting Permissions
        $allPermissions = [
            'accounting.view',
            'accounting.dashboard.view',
            'accounting.analytics.view',
            'accounting.transactions.view',
            'accounting.transactions.create',
            'accounting.transactions.edit',
            'accounting.transactions.submit',
            'accounting.transactions.review',
            'accounting.transactions.approve',
            'accounting.post',
            'accounting.reverse',
            'accounting.payments.authorize',
            'accounting.payments.release',
            'accounting.reconcile',
            'accounting.tax.manage',
            'accounting.assets.manage',
            'accounting.budgets.manage',
            'accounting.periods.close',
            'accounting.periods.reopen',
            'accounting.reports.view',
            'accounting.reports.export',
            'accounting.documents.view',
            'accounting.audit.view',
            'accounting.configure',
            'accounting.policy.approve',
        ];

        foreach ($allPermissions as $perm) {
            Permission::findOrCreate($perm, 'web');
        }

        // CEO & COO: Organization-wide visibility, analytics, statements, exports, documents, audit (NO unrestricted posting/release)
        $executiveVisibility = [
            'accounting.view',
            'accounting.dashboard.view',
            'accounting.analytics.view',
            'accounting.transactions.view',
            'accounting.reports.view',
            'accounting.reports.export',
            'accounting.documents.view',
            'accounting.audit.view',
        ];

        foreach (['Chief Executive Officer', 'Chief Operating Officer'] as $execRoleName) {
            $role = Role::query()->where('name', $execRoleName)->first();
            if ($role) {
                $role->givePermissionTo($executiveVisibility);
            }
        }

        // Developer: Technical inspection & configuration (preserving SoD: NO accounting.post, approve, authorize, release)
        $devRole = Role::query()->where('name', 'Developer')->first();
        if ($devRole) {
            $devRole->givePermissionTo([
                'accounting.view',
                'accounting.dashboard.view',
                'accounting.analytics.view',
                'accounting.transactions.view',
                'accounting.reports.view',
                'accounting.reports.export',
                'accounting.documents.view',
                'accounting.audit.view',
                'accounting.configure',
            ]);
        }

        // 3. Fiscal Year & Monthly Periods (FY-2026)
        $fy = FiscalYear::query()->firstOrCreate(
            ['code' => 'FY-2026'],
            [
                'name' => 'Fiscal Year 2026',
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'status' => 'open',
                'is_current' => true,
            ],
        );

        for ($m = 1; $m <= 12; $m++) {
            $start = sprintf('2026-%02d-01', $m);
            $end = date('Y-m-t', strtotime($start));
            AccountingPeriod::query()->firstOrCreate(
                ['code' => sprintf('2026-%02d', $m)],
                [
                    'fiscal_year_id' => $fy->id,
                    'name' => date('F Y', strtotime($start)),
                    'period_type' => 'monthly',
                    'start_date' => $start,
                    'end_date' => $end,
                    'status' => 'open',
                ],
            );
        }

        // 4. Proposed Configurable Chart of Accounts (Pending Accounting Policy Approval)
        $coaRows = [
            // Assets
            ['1010', 'Cash on Hand', 'asset', 'current_asset', 'debit', true, false, true],
            ['1020', 'Cash in Bank', 'asset', 'current_asset', 'debit', true, false, true],
            ['1030', 'Petty Cash Fund', 'asset', 'current_asset', 'debit', true, false, true],
            ['1110', 'Loan Principal Receivable', 'asset', 'loan_receivable', 'debit', false, true, true],
            ['1120', 'Interest Receivable', 'asset', 'loan_receivable', 'debit', false, true, true],
            ['1130', 'Accounts Receivable — Trade', 'asset', 'current_asset', 'debit', false, true, true],
            ['1140', 'Advances to Officers & Employees', 'asset', 'current_asset', 'debit', false, false, true],
            ['1150', 'Prepaid Expenses', 'asset', 'current_asset', 'debit', false, false, true],
            ['1190', 'Allowance for Credit Losses', 'asset', 'contra_asset', 'credit', true, true, false],
            ['1210', 'Input VAT / Tax Credits', 'asset', 'current_asset', 'debit', false, false, true],
            ['1510', 'Property, Equipment & Fixed Assets', 'asset', 'non_current_asset', 'debit', false, false, true],
            ['1590', 'Accumulated Depreciation', 'asset', 'contra_asset', 'credit', false, false, true],
            // Liabilities
            ['2010', 'Accounts Payable', 'liability', 'current_liability', 'credit', false, true, true],
            ['2020', 'Accrued Expenses', 'liability', 'current_liability', 'credit', false, false, true],
            ['2030', 'Loans Payable', 'liability', 'non_current_liability', 'credit', false, false, true],
            ['2110', 'Output VAT / Percentage Tax Payable', 'liability', 'current_liability', 'credit', false, false, true],
            ['2120', 'Withholding Taxes Payable', 'liability', 'current_liability', 'credit', false, false, true],
            ['2130', 'Corporate Income Tax Payable', 'liability', 'current_liability', 'credit', false, false, true],
            ['2090', 'Unapplied Customer Receipts', 'liability', 'current_liability', 'credit', true, true, false],
            // Equity
            ['3010', 'Share Capital', 'equity', 'equity', 'credit', false, false, true],
            ['3020', 'Retained Earnings', 'equity', 'equity', 'credit', false, false, true],
            ['3030', 'Current Year Earnings', 'equity', 'equity', 'credit', false, false, false],
            // Income
            ['4010', 'Interest Income', 'income', 'operating_income', 'credit', false, false, true],
            ['4020', 'Processing Fee Income', 'income', 'operating_income', 'credit', false, false, true],
            ['4030', 'Service Fee Income', 'income', 'operating_income', 'credit', false, false, true],
            ['4040', 'Penalty Income', 'income', 'operating_income', 'credit', false, false, true],
            ['4090', 'Other Operating Income', 'income', 'other_income', 'credit', false, false, true],
            // Expenses
            ['5010', 'Salaries and Wages', 'expense', 'operating_expense', 'debit', false, false, true],
            ['5020', 'Rent Expense', 'expense', 'operating_expense', 'debit', false, false, true],
            ['5030', 'Utilities Expense', 'expense', 'operating_expense', 'debit', false, false, true],
            ['5040', 'Transportation & Travel', 'expense', 'operating_expense', 'debit', false, false, true],
            ['5050', 'Office Supplies', 'expense', 'operating_expense', 'debit', false, false, true],
            ['5060', 'Professional Fees', 'expense', 'operating_expense', 'debit', false, false, true],
            ['5070', 'Marketing Expenses', 'expense', 'operating_expense', 'debit', false, false, true],
            ['5080', 'Technology & Software Expenses', 'expense', 'operating_expense', 'debit', false, false, true],
            ['5090', 'Bank Charges', 'expense', 'operating_expense', 'debit', false, false, true],
            ['5100', 'Interest Expense', 'expense', 'financing_expense', 'debit', false, false, true],
            ['5110', 'Depreciation Expense', 'expense', 'operating_expense', 'debit', false, false, true],
            ['5120', 'Credit Impairment / Loan Loss Provision', 'expense', 'operating_expense', 'debit', false, false, true],
            ['5130', 'Taxes and Licenses', 'expense', 'operating_expense', 'debit', false, false, true],
            ['5190', 'Other Operating Expenses', 'expense', 'operating_expense', 'debit', false, false, true],
        ];

        $accountsByCode = [];
        foreach ($coaRows as [$code, $name, $type, $class, $normal, $reconcilable, $control, $direct]) {
            $accountsByCode[$code] = ChartOfAccount::query()->firstOrCreate(
                ['account_code' => $code],
                [
                    'account_name' => $name,
                    'account_type' => $type,
                    'account_classification' => $class,
                    'normal_balance' => $normal,
                    'is_active' => true,
                    'is_reconcilable' => $reconcilable,
                    'is_control_account' => $control,
                    'allow_direct_posting' => $direct,
                    'config_status' => 'pending_accounting_policy',
                ],
            );
            $account = $accountsByCode[$code];
            if ($account->account_name !== $name || $account->account_type !== $type || $account->account_classification !== $class || $account->normal_balance !== $normal) {
                throw new LogicException("Chart account code {$code} is already assigned to a different account; Accounting migration review is required.");
            }
        }

        // 5. Journals
        $journals = [
            ['GJ', 'General Journal', 'general', null],
            ['SJ', 'Sales Journal', 'sales', '1130'],
            ['PJ', 'Purchase Journal', 'purchase', '2010'],
            ['CRJ', 'Cash Receipts Journal', 'cash_receipts', '1020'],
            ['CDJ', 'Cash Disbursements Journal', 'cash_disbursements', '1020'],
            ['BJ', 'Bank Journal', 'bank', '1020'],
            ['LJ', 'Loan Journal', 'loan', '1110'],
            ['AJ', 'Adjustment Journal', 'adjustment', null],
            ['OB', 'Opening Balance Journal', 'opening', null],
            ['CJ', 'Closing Journal', 'closing', null],
        ];

        $journalsByCode = [];
        foreach ($journals as [$code, $name, $type, $acctCode]) {
            $journalsByCode[$code] = AccountingJournal::query()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'journal_type' => $type,
                    'default_account_id' => $acctCode ? ($accountsByCode[$acctCode]->id ?? null) : null,
                    'is_active' => true,
                ],
            );
        }

        // 6. Configurable Lending / Asset Posting Rules (Pending Accounting Policy Approval)
        $rules = [
            ['loan_disbursement', 'Loan Disbursement Release', 'LJ', '1110', '1020'],
            ['loan_principal_repayment', 'Loan Principal Repayment', 'CRJ', '1020', '1110'],
            ['loan_interest_accrual', 'Loan Interest Accrual', 'LJ', '1120', '4010'],
            ['loan_interest_collection', 'Loan Interest Collection', 'CRJ', '1020', '1120'],
            ['loan_processing_fee', 'Loan Processing Fee Recognition', 'LJ', '1020', '4020'],
            ['loan_service_fee', 'Loan Service Fee Recognition', 'LJ', '1020', '4030'],
            ['loan_penalty', 'Loan Penalty Collection', 'CRJ', '1020', '4040'],
            ['loan_provision', 'Loan Loss Provision', 'AJ', '5120', '1190'],
            ['loan_write_off', 'Approved Loan Write-Off', 'AJ', '1190', '1110'],
            ['loan_recovery', 'Written-Off Loan Recovery', 'CRJ', '1020', '4090'],
            ['customer_invoice_payment', 'Customer Invoice Payment', 'CRJ', '1020', '1130'],
            ['supplier_bill_payment', 'Supplier Bill Payment', 'CDJ', '2010', '1020'],
            ['unapplied_receipt', 'Unapplied Customer Receipt', 'CRJ', '1020', '2090'],
            ['fixed_asset_depreciation', 'Monthly Fixed Asset Depreciation', 'AJ', '5110', '1590'],
        ];

        foreach ($rules as [$eventCode, $eventName, $jCode, $drCode, $crCode]) {
            AccountingPostingRule::query()->firstOrCreate(
                ['event_code' => $eventCode],
                [
                    'event_name' => $eventName,
                    'accounting_journal_id' => $journalsByCode[$jCode]->id ?? null,
                    'debit_account_id' => $accountsByCode[$drCode]->id ?? null,
                    'credit_account_id' => $accountsByCode[$crCode]->id ?? null,
                    'auto_post' => false,
                    'is_active' => true,
                    'config_status' => 'pending_accounting_policy',
                    'policy_notes' => 'Proposed default mapping — requires Accounting approval prior to live automatic posting.',
                ],
            );
        }

        // 7. Configurable Philippine Tax Codes (Pending Compliance & Accounting Approval)
        $taxCodes = [
            ['VAT-12', 'Value-Added Tax (12%)', 'vat', '2550Q', '12.00', false, false, '2110'],
            ['PT-3', 'Percentage Tax (3%)', 'percentage_tax', '2551Q', '3.00', false, false, '2110'],
            ['EWT-2', 'Expanded Withholding Tax (2%)', 'ewt', '2307', '2.00', false, false, '2120'],
            ['EWT-5', 'Expanded Withholding Tax — Rent/Services (5%)', 'ewt', '2307', '5.00', false, false, '2120'],
            ['EWT-10', 'Expanded Withholding Tax — Professional Fees (10%)', 'ewt', '2307', '10.00', false, false, '2120'],
            ['WHT-COMP', 'Compensation Withholding Tax', 'compensation_wht', '1601-C', '0.00', false, false, '2120'],
            ['CIT-25', 'Corporate Income Tax (25%)', 'cit', '1702Q', '25.00', false, false, '2130'],
            ['EXEMPT', 'Tax Exempt Transaction', 'other', null, '0.00', false, true, null],
        ];

        foreach ($taxCodes as [$code, $name, $type, $form, $rate, $inclusive, $exempt, $acctCode]) {
            $tc = TaxCode::query()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'tax_type' => $type,
                    'bir_form_code' => $form,
                    'default_rate' => $rate,
                    'is_inclusive' => $inclusive,
                    'is_exempt' => $exempt,
                    'tax_account_id' => $acctCode ? ($accountsByCode[$acctCode]->id ?? null) : null,
                    'config_status' => 'pending_compliance_policy',
                    'is_active' => true,
                ],
            );

            TaxRate::query()->firstOrCreate(
                ['tax_code_id' => $tc->id, 'effective_from' => '2026-01-01'],
                ['rate' => $rate, 'is_active' => true],
            );
        }

        // 8. Expense Categories & Asset Categories
        $expCats = [
            ['EXP-SAL', 'Salaries & Wages', '5010'],
            ['EXP-RENT', 'Rent & Occupancy', '5020'],
            ['EXP-UTIL', 'Utilities', '5030'],
            ['EXP-TRV', 'Transportation & Field Travel', '5040'],
            ['EXP-SUP', 'Office Supplies', '5050'],
            ['EXP-PRO', 'Professional & Legal Fees', '5060'],
            ['EXP-MKT', 'Marketing & Advertising', '5070'],
            ['EXP-TECH', 'Technology & Cloud', '5080'],
            ['EXP-BANK', 'Bank Charges', '5090'],
        ];
        foreach ($expCats as [$code, $name, $acctCode]) {
            ExpenseCategory::query()->firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'expense_account_id' => $accountsByCode[$acctCode]->id ?? null, 'is_active' => true],
            );
        }

        $assetCats = [
            ['AST-IT', 'IT & Computer Equipment', 36, 'straight_line'],
            ['AST-FURN', 'Office Furniture & Fixtures', 60, 'straight_line'],
            ['AST-VEH', 'Service Vehicles', 60, 'straight_line'],
        ];
        foreach ($assetCats as [$code, $name, $life, $method]) {
            AssetCategory::query()->firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'default_useful_life_months' => $life,
                    'depreciation_method' => $method,
                    'asset_account_id' => $accountsByCode['1510']->id ?? null,
                    'accumulated_dep_account_id' => $accountsByCode['1590']->id ?? null,
                    'dep_expense_account_id' => $accountsByCode['5110']->id ?? null,
                ],
            );
        }

        // 9. Accounting Settings
        $settings = [
            ['accounting.currency', 'general', 'PHP', 'string'],
            ['accounting.coa_policy_status', 'policy', 'pending_accounting_policy', 'string'],
            ['accounting.tax_policy_status', 'compliance', 'pending_compliance_policy', 'string'],
            ['accounting.invoice_prefix', 'numbering', 'INV', 'string'],
            ['accounting.bill_prefix', 'numbering', 'BILL', 'string'],
        ];
        foreach ($settings as [$key, $group, $val, $type]) {
            AccountingSetting::query()->firstOrCreate(
                ['key' => $key],
                ['group' => $group, 'value' => $val, 'value_type' => $type, 'config_status' => 'pending_accounting_policy'],
            );
        }
    }
}
