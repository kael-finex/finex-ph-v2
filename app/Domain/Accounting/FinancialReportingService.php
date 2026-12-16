<?php

namespace App\Domain\Accounting;

use App\Models\Accounting\AccountingExpense;
use App\Models\Accounting\AccountingPayment;
use App\Models\Accounting\BankAccount;
use App\Models\Accounting\BankTransaction;
use App\Models\Accounting\BudgetLine;
use App\Models\Accounting\CashAccount;
use App\Models\Accounting\CustomerInvoice;
use App\Models\Accounting\FinancialForecast;
use App\Models\Accounting\SupplierBill;
use App\Models\Accounting\TaxFilingSchedule;
use App\Models\Accounting\TaxTransaction;
use App\Models\ChartOfAccount;
use App\Models\JournalEntry;
use App\Models\LoanAccount;
use App\Models\LoanInstallment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FinancialReportingService
{
    /**
     * Compute Trial Balance from posted journal entries + opening balances.
     *
     * @return array{rows: array<int, array<string, mixed>>, total_debit: string, total_credit: string, is_balanced: bool}
     */
    public function trialBalance(?string $from = null, ?string $to = null): array
    {
        // Archived accounts still carry historical balances and must remain in reports.
        $accounts = ChartOfAccount::query()->orderBy('account_code')->get();

        $lineSums = DB::table('journal_entry_lines as jel')
            ->join('journal_entries as je', 'je.id', '=', 'jel.journal_entry_id')
            // A reversed entry remains part of history; its posted contra entry offsets it.
            ->whereIn('je.status', ['posted', 'reversed'])
            ->when($from, fn ($q) => $q->whereDate('je.entry_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('je.entry_date', '<=', $to))
            ->groupBy('jel.chart_of_account_id')
            ->selectRaw('jel.chart_of_account_id, COALESCE(SUM(jel.debit_amount), 0) as dr, COALESCE(SUM(jel.credit_amount), 0) as cr')
            ->get()
            ->keyBy('chart_of_account_id');

        $rows = [];
        $totalDr = Money::zero();
        $totalCr = Money::zero();

        foreach ($accounts as $acct) {
            $sum = $lineSums->get($acct->id);
            $opening = Money::fromDecimal((string) ($acct->opening_balance ?? 0));
            $dr = Money::fromDecimal((string) ($sum->dr ?? 0));
            $cr = Money::fromDecimal((string) ($sum->cr ?? 0));

            if ($acct->normal_balance === 'credit') {
                $net = $opening->add($cr)->subtract($dr);
                $dispDr = $net->isNegative() ? Money::fromCentavos(-$net->centavos()) : Money::zero();
                $dispCr = $net->isPositive() ? $net : Money::zero();
            } else {
                $net = $opening->add($dr)->subtract($cr);
                $dispDr = $net->isPositive() ? $net : Money::zero();
                $dispCr = $net->isNegative() ? Money::fromCentavos(-$net->centavos()) : Money::zero();
            }

            if ($dispDr->isZero() && $dispCr->isZero()) {
                continue;
            }

            $totalDr = $totalDr->add($dispDr);
            $totalCr = $totalCr->add($dispCr);

            $rows[] = [
                'id' => $acct->id,
                'account_code' => $acct->account_code,
                'account_name' => $acct->account_name,
                'account_type' => $acct->account_type,
                'account_classification' => $acct->account_classification,
                'debit' => $dispDr->toDecimal(),
                'credit' => $dispCr->toDecimal(),
            ];
        }

        return [
            'rows' => $rows,
            'total_debit' => $totalDr->toDecimal(),
            'total_credit' => $totalCr->toDecimal(),
            'is_balanced' => $totalDr->equals($totalCr),
        ];
    }

    /**
     * Statement of Profit or Loss (Income Statement) from actual posted entries.
     */
    public function incomeStatement(?string $from = null, ?string $to = null): array
    {
        $tb = $this->trialBalance($from, $to);
        $incomeRows = [];
        $expenseRows = [];
        $totalIncome = Money::zero();
        $totalExpense = Money::zero();

        foreach ($tb['rows'] as $row) {
            if ($row['account_type'] === 'income') {
                $amt = Money::fromDecimal($row['credit'])->subtract(Money::fromDecimal($row['debit']));
                $totalIncome = $totalIncome->add($amt);
                $incomeRows[] = [...$row, 'amount' => $amt->toDecimal()];
            } elseif ($row['account_type'] === 'expense') {
                $amt = Money::fromDecimal($row['debit'])->subtract(Money::fromDecimal($row['credit']));
                $totalExpense = $totalExpense->add($amt);
                $expenseRows[] = [...$row, 'amount' => $amt->toDecimal()];
            }
        }

        $netProfit = $totalIncome->subtract($totalExpense);

        return [
            'income' => $incomeRows,
            'expenses' => $expenseRows,
            'total_income' => $totalIncome->toDecimal(),
            'total_expenses' => $totalExpense->toDecimal(),
            'net_profit' => $netProfit->toDecimal(),
        ];
    }

    /**
     * Statement of Financial Position (Balance Sheet) from actual posted entries.
     */
    public function balanceSheet(?string $asOf = null): array
    {
        $tb = $this->trialBalance(null, $asOf);
        $pnl = $this->incomeStatement(null, $asOf);

        $assets = [];
        $liabilities = [];
        $equity = [];
        $totalAssets = Money::zero();
        $totalLiabilities = Money::zero();
        $totalEquity = Money::zero();

        foreach ($tb['rows'] as $row) {
            if ($row['account_type'] === 'asset') {
                $amt = Money::fromDecimal($row['debit'])->subtract(Money::fromDecimal($row['credit']));
                $totalAssets = $totalAssets->add($amt);
                $assets[] = [...$row, 'amount' => $amt->toDecimal()];
            } elseif ($row['account_type'] === 'liability') {
                $amt = Money::fromDecimal($row['credit'])->subtract(Money::fromDecimal($row['debit']));
                $totalLiabilities = $totalLiabilities->add($amt);
                $liabilities[] = [...$row, 'amount' => $amt->toDecimal()];
            } elseif ($row['account_type'] === 'equity') {
                $amt = Money::fromDecimal($row['credit'])->subtract(Money::fromDecimal($row['debit']));
                $totalEquity = $totalEquity->add($amt);
                $equity[] = [...$row, 'amount' => $amt->toDecimal()];
            }
        }

        $netProfit = Money::fromDecimal($pnl['net_profit']);
        $totalEquityWithEarnings = $totalEquity->add($netProfit);

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'current_year_earnings' => $netProfit->toDecimal(),
            'total_assets' => $totalAssets->toDecimal(),
            'total_liabilities' => $totalLiabilities->toDecimal(),
            'total_equity' => $totalEquityWithEarnings->toDecimal(),
            'total_liabilities_and_equity' => $totalLiabilities->add($totalEquityWithEarnings)->toDecimal(),
        ];
    }

    /**
     * Cash Flow Statement (excluding internal transfers).
     */
    public function cashFlowStatement(?string $from = null, ?string $to = null): array
    {
        $payments = AccountingPayment::query()
            ->where('is_internal_transfer', false)
            ->whereIn('status', ['released', 'posted'])
            ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to))
            ->get();

        $inflow = Money::zero();
        $outflow = Money::zero();
        $byCategory = [];

        foreach ($payments as $p) {
            $amt = Money::fromDecimal((string) $p->amount);
            if ($p->direction === 'inflow') {
                $inflow = $inflow->add($amt);
            } else {
                $outflow = $outflow->add($amt);
            }
            $cat = $p->payment_category;
            $byCategory[$cat] = ($byCategory[$cat] ?? 0) + ($p->direction === 'inflow' ? $amt->centavos() : -$amt->centavos());
        }

        $categories = [];
        foreach ($byCategory as $cat => $cents) {
            $categories[] = ['category' => $cat, 'net' => Money::fromCentavos($cents)->toDecimal()];
        }

        return [
            'total_inflow' => $inflow->toDecimal(),
            'total_outflow' => $outflow->toDecimal(),
            'net_cash_flow' => $inflow->subtract($outflow)->toDecimal(),
            'by_category' => $categories,
        ];
    }

    /**
     * 6-bucket Aging for Receivables (Customer Invoices + Loan Installments) or Payables (Supplier Bills).
     *
     * @return array<string, string>
     */
    public function agingDistribution(string $side = 'receivables'): array
    {
        $buckets = [
            'current' => Money::zero(),
            '1_30' => Money::zero(),
            '31_60' => Money::zero(),
            '61_90' => Money::zero(),
            '91_120' => Money::zero(),
            'over_120' => Money::zero(),
        ];

        $today = now('Asia/Manila')->startOfDay();

        $assign = function ($dueDate, string $amount) use (&$buckets, $today): void {
            $amt = Money::fromDecimal($amount);
            if ($amt->isZero() || $amt->isNegative()) {
                return;
            }
            $days = $dueDate ? (int) $dueDate->diffInDays($today, false) : 0;
            $key = match (true) {
                $days <= 0 => 'current',
                $days <= 30 => '1_30',
                $days <= 60 => '31_60',
                $days <= 90 => '61_90',
                $days <= 120 => '91_120',
                default => 'over_120',
            };
            $buckets[$key] = $buckets[$key]->add($amt);
        };

        if ($side === 'receivables') {
            CustomerInvoice::query()->where('balance_due', '>', 0)->whereNotIn('status', ['void', 'draft'])
                ->get(['due_date', 'balance_due'])
                ->each(fn ($inv) => $assign($inv->due_date, (string) $inv->balance_due));

            LoanInstallment::query()->where('status', '!=', 'paid')
                ->get(['due_date', 'total_due', 'principal_paid', 'interest_paid'])
                ->each(function ($inst) use ($assign) {
                    $paid = Money::fromDecimal((string) $inst->principal_paid)->add(Money::fromDecimal((string) $inst->interest_paid));
                    $due = Money::fromDecimal((string) $inst->total_due)->subtract($paid);
                    if ($due->isPositive()) {
                        $assign($inst->due_date, $due->toDecimal());
                    }
                });
        } else {
            SupplierBill::query()->where('balance_due', '>', 0)->whereNotIn('status', ['rejected', 'draft'])
                ->get(['due_date', 'balance_due'])
                ->each(fn ($b) => $assign($b->due_date, (string) $b->balance_due));
        }

        return array_map(fn (Money $m) => $m->toDecimal(), $buckets);
    }

    /**
     * Financial ratios with explicit zero-denominator safety (returns null when unavailable).
     *
     * @return array<string, array{label:string, value:string|null, unit:string, formula:string}>
     */
    public function financialRatios(?string $asOf = null): array
    {
        $bs = $this->balanceSheet($asOf);
        $pnl = $this->incomeStatement(null, $asOf);

        $currentAssets = Money::zero();
        $currentLiabilities = Money::zero();
        foreach ([...$bs['assets'], ...$bs['liabilities']] as $row) {
            $classification = (string) ($row['account_classification'] ?? '');
            $amount = Money::fromDecimal((string) $row['amount']);
            if ($row['account_type'] === 'asset' && in_array($classification, ['current_asset', 'loan_receivable'], true)) {
                $currentAssets = $currentAssets->add($amount);
            }
            if ($row['account_type'] === 'liability' && $classification === 'current_liability') {
                $currentLiabilities = $currentLiabilities->add($amount);
            }
        }

        $assets = Money::fromDecimal($bs['total_assets'])->centavos();
        $liabilities = Money::fromDecimal($bs['total_liabilities'])->centavos();
        $equity = Money::fromDecimal($bs['total_equity'])->centavos();
        $income = Money::fromDecimal($pnl['total_income'])->centavos();
        $expenses = Money::fromDecimal($pnl['total_expenses'])->centavos();
        $netProfit = Money::fromDecimal($pnl['net_profit'])->centavos();

        $loanOut = Money::fromDecimal((string) LoanAccount::query()->where('operational_status', 'active')->sum('principal_outstanding'))->centavos();
        $overdueOut = Money::fromDecimal((string) LoanInstallment::query()->where('status', 'overdue')->sum('total_due'))->centavos();

        $ratio = fn (int $num, int $den, int $scale = 2): ?string => $den === 0 ? null : number_format($num / $den, $scale, '.', '');
        $pct = fn (int $num, int $den): ?string => $den <= 0 ? null : number_format(($num / $den) * 100, 2, '.', '');

        $asOfDate = Carbon::parse($asOf ?? today('Asia/Manila')->toDateString());
        $prior = $this->balanceSheet($asOfDate->copy()->subYear()->toDateString());
        $priorAssets = Money::fromDecimal($prior['total_assets'])->centavos();
        $priorEquity = Money::fromDecimal($prior['total_equity'])->centavos();
        $averageAssets = intdiv($assets + $priorAssets, 2);
        $averageEquity = intdiv($equity + $priorEquity, 2);

        $metric = static function (string $label, ?string $value, string $unit, string $formula, string $explanation): array {
            return compact('label', 'value', 'unit', 'formula', 'explanation');
        };

        return [
            'current_ratio' => $metric('Current Ratio', $ratio($currentAssets->centavos(), $currentLiabilities->centavos()), 'x', 'Current Assets / Current Liabilities', $currentLiabilities->isZero() ? 'Unavailable: current liabilities are zero.' : 'Calculated from accounts classified as current asset and current liability.'),
            'debt_to_equity' => $metric('Debt-to-Equity', $ratio($liabilities, $equity), 'x', 'Total Liabilities / Total Equity', $equity === 0 ? 'Unavailable: equity denominator is zero.' : 'Calculated from posted balance-sheet balances.'),
            'return_on_assets' => $metric('Return on Assets (ROA)', $pct($netProfit, $averageAssets), '%', 'Net Income / Average Total Assets', $averageAssets <= 0 ? 'Unavailable: average total assets denominator is non-positive.' : 'Average uses ending balance and the prior-year as-of balance.'),
            'return_on_equity' => $metric('Return on Equity (ROE)', $pct($netProfit, $averageEquity), '%', 'Net Income / Average Equity', $averageEquity <= 0 ? 'Unavailable: average equity denominator is non-positive.' : 'Average uses ending balance and the prior-year as-of balance.'),
            'net_profit_margin' => $metric('Net Profit Margin', $pct($netProfit, $income), '%', 'Net Income / Revenue', $income === 0 ? 'Unavailable: revenue denominator is zero.' : 'Calculated from posted income and expense accounts.'),
            'operating_expense_ratio' => $metric('Operating Expense Ratio', $pct($expenses, $income), '%', 'Operating Expenses / Revenue', $income === 0 ? 'Unavailable: revenue denominator is zero.' : 'Calculated from posted operating expenses and revenue.'),
            'delinquency_ratio' => $metric('Delinquency / PAR Ratio', $pct($overdueOut, $loanOut), '%', 'Overdue Installments / Active Principal', $loanOut === 0 ? 'Unavailable: active principal denominator is zero.' : 'This is delinquency ratio; it is not labelled PAR30 without an approved PAR definition.'),
        ];
    }

    /**
     * Real-time Accounting Dashboard KPIs & Visualizations.
     *
     * @return array<string, mixed>
     */
    public function accountingDashboardMetrics(?string $from = null, ?string $to = null, ?int $departmentId = null): array
    {
        $cf = $this->cashFlowStatement($from, $to);
        $pnl = $this->incomeStatement($from, $to);

        $bankTotal = Money::fromDecimal((string) BankAccount::query()->where('is_active', true)->sum('book_balance'));
        $cashTotal = Money::fromDecimal((string) CashAccount::query()->where('is_active', true)->sum('current_balance'));
        $availableCash = $bankTotal->add($cashTotal);

        $arTotal = Money::fromDecimal((string) CustomerInvoice::query()->where('balance_due', '>', 0)->whereNotIn('status', ['void', 'draft'])->sum('balance_due'));
        $arOverdue = Money::fromDecimal((string) CustomerInvoice::query()->where('balance_due', '>', 0)->whereDate('due_date', '<', today('Asia/Manila'))->whereNotIn('status', ['void', 'draft'])->sum('balance_due'));

        $apTotal = Money::fromDecimal((string) SupplierBill::query()->where('balance_due', '>', 0)->whereNotIn('status', ['rejected', 'draft'])->sum('balance_due'));
        $apOverdue = Money::fromDecimal((string) SupplierBill::query()->where('balance_due', '>', 0)->whereDate('due_date', '<', today('Asia/Manila'))->whereNotIn('status', ['rejected', 'draft'])->sum('balance_due'));

        $loanReceivables = Money::fromDecimal((string) LoanAccount::query()->where('operational_status', 'active')->sum('total_receivable_outstanding'));
        $outstandingPrincipal = Money::fromDecimal((string) LoanAccount::query()->where('operational_status', 'active')->sum('principal_outstanding'));
        $accruedInterest = Money::fromDecimal((string) LoanAccount::query()->where('operational_status', 'active')->sum('interest_outstanding'));

        $taxPayable = Money::fromDecimal((string) TaxTransaction::query()->whereIn('direction', ['output', 'withholding'])->where('status', '!=', 'paid')->sum('tax_amount'));
        $upcomingTaxes = TaxFilingSchedule::query()->whereIn('status', ['upcoming', 'prepared'])->count();

        $budgetAlloc = Money::fromDecimal((string) BudgetLine::query()->sum('allocated_amount'));
        $budgetActual = Money::fromDecimal((string) BudgetLine::query()->sum('actual_amount'));
        $budgetUtilPct = $budgetAlloc->isZero() ? null : round(($budgetActual->centavos() / $budgetAlloc->centavos()) * 100, 1);

        $expensesByDept = AccountingExpense::query()
            ->leftJoin('departments', 'departments.id', '=', 'accounting_expenses.department_id')
            ->when($departmentId, fn ($q) => $q->where('accounting_expenses.department_id', $departmentId))
            ->groupBy('departments.name')
            ->selectRaw("COALESCE(departments.name, 'Unassigned') as department, COALESCE(SUM(accounting_expenses.amount), 0) as total")
            ->get();

        return [
            'kpis' => [
                'total_cash_inflow' => $cf['total_inflow'],
                'total_cash_outflow' => $cf['total_outflow'],
                'net_cash_flow' => $cf['net_cash_flow'],
                'available_cash' => $availableCash->toDecimal(),
                'total_bank_balances' => $bankTotal->toDecimal(),
                'total_accounts_receivable' => $arTotal->toDecimal(),
                'overdue_accounts_receivable' => $arOverdue->toDecimal(),
                'total_accounts_payable' => $apTotal->toDecimal(),
                'overdue_accounts_payable' => $apOverdue->toDecimal(),
                'total_loan_receivables' => $loanReceivables->toDecimal(),
                'outstanding_loan_principal' => $outstandingPrincipal->toDecimal(),
                'accrued_interest' => $accruedInterest->toDecimal(),
                'total_lending_revenue' => $pnl['total_income'],
                'total_operating_expenses' => $pnl['total_expenses'],
                'net_profit' => $pnl['net_profit'],
                'tax_payable' => $taxPayable->toDecimal(),
                'upcoming_tax_obligations' => $upcomingTaxes,
                'unreconciled_bank_transactions' => BankTransaction::query()->where('is_reconciled', false)->count(),
                'unposted_journal_entries' => JournalEntry::query()->whereIn('status', ['draft', 'for_review', 'approved'])->count(),
                'budget_utilization_pct' => $budgetUtilPct,
            ],
            'charts' => [
                'receivable_aging' => $this->agingDistribution('receivables'),
                'payable_aging' => $this->agingDistribution('payables'),
                'bank_balances' => BankAccount::query()->where('is_active', true)->get(['id', 'account_code', 'bank_name', 'book_balance']),
                'expenses_by_department' => $expensesByDept,
                'cash_flow_categories' => $cf['by_category'],
            ],
        ];
    }

    /**
     * Consolidated Executive Financial Intelligence for CEO & COO.
     *
     * @return array<string, mixed>
     */
    public function executiveFinancialIntelligence(): array
    {
        $now = now('Asia/Manila');
        $curMonthStart = $now->copy()->startOfMonth()->toDateString();
        $curMonthEnd = $now->copy()->endOfMonth()->toDateString();
        $prevMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $prevMonthEnd = $now->copy()->subMonthNoOverflow()->endOfMonth()->toDateString();

        $dashboard = $this->accountingDashboardMetrics();
        $curMonthPnl = $this->incomeStatement($curMonthStart, $curMonthEnd);
        $prevMonthPnl = $this->incomeStatement($prevMonthStart, $prevMonthEnd);
        $ratios = $this->financialRatios();
        $forecasts = FinancialForecast::query()->with('lines')->latest()->limit(3)->get();

        return [
            'summary' => $dashboard['kpis'],
            'charts' => $dashboard['charts'],
            'ratios' => $ratios,
            'comparisons' => [
                'current_month' => $curMonthPnl,
                'previous_month' => $prevMonthPnl,
            ],
            'forecasts' => $forecasts,
        ];
    }
}
