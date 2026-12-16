import { Head, Link } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { MetricCard, PageHeader } from '@/components/ui/page-header';
import { formatPhp } from '@/lib/format';

export default function ExecutiveFinancialIntelligence({
    intelligence,
    subledgerReconciliation,
}: {
    intelligence: {
        summary: Record<string, any>;
        charts: Record<string, any>;
        ratios: Record<string, { label: string; value: string | null; unit: string; formula: string }>;
        comparisons: {
            current_month: { total_income: string; total_expenses: string; net_profit: string };
            previous_month: { total_income: string; total_expenses: string; net_profit: string };
        };
        forecasts: Array<any>;
    };
    subledgerReconciliation: { subledger_principal: string; gl_principal: string; variance: string; is_reconciled: boolean };
}) {
    const s = intelligence.summary;
    const cm = intelligence.comparisons.current_month;
    const pm = intelligence.comparisons.previous_month;

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="Executive Financial Intelligence" />
            <PageHeader
                title="Executive Financial Intelligence"
                description="Organization-wide consolidated cash position, profitability, lending health, and projections for CEO & COO."
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline" size="sm"><Link href="/accounting/dashboard">Accounting Dashboard</Link></Button>
                        <Button asChild size="sm"><Link href="/accounting/reports">Financial Statements</Link></Button>
                    </div>
                }
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <MetricCard label="Company-Wide Cash" value={formatPhp(s.available_cash)} subtitle={`Bank Balances: ${formatPhp(s.total_bank_balances)}`} href="/accounting/treasury" />
                <MetricCard label="Loan Portfolio Receivable" value={formatPhp(s.total_loan_receivables)} subtitle={`Principal: ${formatPhp(s.outstanding_loan_principal)}`} href="/accounting/receivables" />
                <MetricCard label="AR vs AP" value={formatPhp(s.total_accounts_receivable)} subtitle={`AP Due: ${formatPhp(s.total_accounts_payable)}`} href="/accounting/payables" />
                <MetricCard label="Net Profit (YTD)" value={formatPhp(s.net_profit)} subtitle={`Revenue: ${formatPhp(s.total_lending_revenue)}`} href="/accounting/reports" />
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Month-over-Month P&amp;L Comparison</CardTitle>
                        <CardDescription>Actual posted income, expenses, and net profit</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        <div className="grid grid-cols-3 rounded border px-3 py-2 font-semibold text-muted-foreground">
                            <span>Metric</span><span className="text-right">Previous Month</span><span className="text-right">Current Month</span>
                        </div>
                        <div className="grid grid-cols-3 rounded border px-3 py-2">
                            <span>Revenue</span><span className="text-right tabular-nums">{formatPhp(pm.total_income)}</span><span className="text-right font-semibold tabular-nums">{formatPhp(cm.total_income)}</span>
                        </div>
                        <div className="grid grid-cols-3 rounded border px-3 py-2">
                            <span>Expenses</span><span className="text-right tabular-nums">{formatPhp(pm.total_expenses)}</span><span className="text-right font-semibold tabular-nums">{formatPhp(cm.total_expenses)}</span>
                        </div>
                        <div className="grid grid-cols-3 rounded border px-3 py-2">
                            <span>Net Profit</span><span className="text-right tabular-nums">{formatPhp(pm.net_profit)}</span><span className="text-right font-semibold tabular-nums">{formatPhp(cm.net_profit)}</span>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center justify-between text-base">
                            <span>Financial Health &amp; Subledger Integrity</span>
                            <Badge variant={subledgerReconciliation.is_reconciled ? 'default' : 'destructive'}>
                                {subledgerReconciliation.is_reconciled ? 'GL Reconciled' : 'Variance'}
                            </Badge>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-2 sm:grid-cols-2 text-xs">
                        {Object.entries(intelligence.ratios).map(([k, r]) => (
                            <div key={k} className="flex items-center justify-between rounded border px-3 py-2">
                                <span>{r.label}</span>
                                <span className="font-semibold tabular-nums">{r.value === null ? 'Unavailable' : `${r.value}${r.unit}`}</span>
                            </div>
                        ))}
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle className="text-base">Executive Cash Flow Projections (Forecasts Only)</CardTitle>
                    <CardDescription>Clearly separated from actual posted balances; assumptions disclosed per scenario</CardDescription>
                </CardHeader>
                <CardContent className="space-y-2 text-xs">
                    {intelligence.forecasts.length === 0 ? (
                        <p className="text-muted-foreground">No forecast scenarios created yet.</p>
                    ) : (
                        intelligence.forecasts.map((f) => (
                            <div key={f.id} className="flex flex-wrap items-center justify-between gap-2 rounded border px-3 py-2">
                                <div>
                                    <span className="font-semibold">{f.name}</span> <Badge variant="secondary" className="ml-1">Projection ({f.scenario})</Badge>
                                    <p className="text-muted-foreground">Assumptions: {f.assumptions}</p>
                                </div>
                                <span className="font-semibold tabular-nums">
                                    Projected Net: {formatPhp(f.lines?.[0]?.projected_net_cash_flow ?? 0)}
                                </span>
                            </div>
                        ))
                    )}
                </CardContent>
            </Card>
        </PageContainer>
    );
}
