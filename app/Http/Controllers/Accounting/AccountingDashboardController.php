<?php

namespace App\Http\Controllers\Accounting;

use App\Domain\Accounting\FinancialReportingService;
use App\Domain\Accounting\LendingAccountingService;
use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Accounting\FinancialForecast;
use App\Models\Accounting\FinancialForecastLine;
use App\Models\AuditLog;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountingDashboardController extends Controller
{
    public function __construct(
        private readonly FinancialReportingService $reporting,
        private readonly LendingAccountingService $lendingAccounting,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function dashboard(Request $request): Response
    {
        abort_unless($request->user()?->can('accounting.dashboard.view') || $request->user()?->can('accounting.view'), 403);

        $from = $request->input('date_from');
        $to = $request->input('date_to');
        $departmentId = $request->integer('department_id') ?: null;

        return Inertia::render('accounting/dashboard', [
            'analytics' => $this->reporting->accountingDashboardMetrics($from, $to, $departmentId),
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'filters' => ['date_from' => $from, 'date_to' => $to, 'department_id' => $departmentId],
        ]);
    }

    public function analytics(Request $request): Response
    {
        abort_unless($request->user()?->can('accounting.analytics.view') || $request->user()?->can('accounting.view'), 403);

        $from = $request->input('date_from');
        $to = $request->input('date_to');
        $asOf = $request->input('as_of_date', $to);

        return Inertia::render('accounting/analytics', [
            'analytics' => $this->reporting->accountingDashboardMetrics($from, $to),
            'ratios' => $this->reporting->financialRatios($asOf),
            'subledgerReconciliation' => $this->lendingAccounting->reconcileSubledgerVsGl(),
            'filters' => ['date_from' => $from, 'date_to' => $to, 'as_of_date' => $asOf],
        ]);
    }

    public function forecasting(Request $request): Response
    {
        abort_unless($request->user()?->can('accounting.analytics.view') || $request->user()?->can('accounting.view'), 403);

        return Inertia::render('accounting/forecasting', [
            'forecasts' => FinancialForecast::query()->with('lines')->latest()->get(),
            'actuals' => $this->reporting->cashFlowStatement(),
        ]);
    }

    public function storeForecast(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('accounting.transactions.create'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'scenario' => ['required', 'in:base,optimistic,conservative'],
            'horizon' => ['required', 'in:monthly,quarterly'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'assumptions' => ['required', 'string', 'max:2000'],
            'expected_collections' => ['required', 'numeric', 'min:0'],
            'expected_disbursements' => ['required', 'numeric', 'min:0'],
            'expected_supplier_payments' => ['required', 'numeric', 'min:0'],
            'expected_operating_expenses' => ['required', 'numeric', 'min:0'],
            'expected_tax_payments' => ['required', 'numeric', 'min:0'],
        ]);

        $forecast = FinancialForecast::query()->create([
            'forecast_code' => 'FC-'.strtoupper(Str::random(6)),
            'name' => $validated['name'],
            'scenario' => $validated['scenario'],
            'horizon' => $validated['horizon'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'assumptions' => $validated['assumptions'],
            'is_projection' => true,
            'created_by' => $request->user()->id,
        ]);

        $inflow = (float) $validated['expected_collections'];
        $outflow = (float) $validated['expected_disbursements']
            + (float) $validated['expected_supplier_payments']
            + (float) $validated['expected_operating_expenses']
            + (float) $validated['expected_tax_payments'];

        FinancialForecastLine::query()->create([
            'financial_forecast_id' => $forecast->id,
            'period_label' => substr($validated['start_date'], 0, 7),
            'expected_collections' => $validated['expected_collections'],
            'expected_disbursements' => $validated['expected_disbursements'],
            'expected_supplier_payments' => $validated['expected_supplier_payments'],
            'expected_operating_expenses' => $validated['expected_operating_expenses'],
            'expected_tax_payments' => $validated['expected_tax_payments'],
            'projected_revenue' => $inflow,
            'projected_net_cash_flow' => number_format($inflow - $outflow, 2, '.', ''),
        ]);

        return back()->with('status', 'Financial forecast projection saved.');
    }

    public function executiveIntelligence(Request $request): Response
    {
        abort_unless($request->user()?->can('executive.dashboard') && $request->user()?->can('accounting.view'), 403);

        return Inertia::render('executive/financial-intelligence', [
            'intelligence' => $this->reporting->executiveFinancialIntelligence(),
            'subledgerReconciliation' => $this->lendingAccounting->reconcileSubledgerVsGl(),
        ]);
    }

    public function statements(Request $request): Response
    {
        abort_unless($request->user()?->can('accounting.reports.view') || $request->user()?->can('accounting.view'), 403);

        $from = $request->input('date_from');
        $to = $request->input('date_to');

        return Inertia::render('accounting/reports', [
            'trialBalance' => $this->reporting->trialBalance($from, $to),
            'incomeStatement' => $this->reporting->incomeStatement($from, $to),
            'balanceSheet' => $this->reporting->balanceSheet($to),
            'cashFlow' => $this->reporting->cashFlowStatement($from, $to),
            'ratios' => $this->reporting->financialRatios($to),
            'receivableAging' => $this->reporting->agingDistribution('receivables'),
            'payableAging' => $this->reporting->agingDistribution('payables'),
            'subledgerReconciliation' => $this->lendingAccounting->reconcileSubledgerVsGl(),
            'audits' => AuditLog::query()->with('actor:id,name')->where('action', 'like', 'accounting.%')->latest()->limit(50)->get(),
            'filters' => ['date_from' => $from, 'date_to' => $to],
        ]);
    }

    public function exportTrialBalanceCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->can('accounting.reports.export'), 403);

        $tb = $this->reporting->trialBalance($request->input('date_from'), $request->input('date_to'));
        $this->auditLogger->log('accounting.report.exported', 'trial_balance', null, null, ['rows' => count($tb['rows'])], $request->user());

        return response()->streamDownload(function () use ($tb) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Account Code', 'Account Name', 'Type', 'Debit (PHP)', 'Credit (PHP)']);
            foreach ($tb['rows'] as $r) {
                fputcsv($out, [$r['account_code'], $r['account_name'], $r['account_type'], $r['debit'], $r['credit']]);
            }
            fputcsv($out, ['TOTAL', '', '', $tb['total_debit'], $tb['total_credit']]);
            fclose($out);
        }, 'finex-trial-balance-'.now('Asia/Manila')->format('Ymd').'.csv');
    }
}
