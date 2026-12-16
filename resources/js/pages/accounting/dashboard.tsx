import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { MetricCard, PageHeader } from '@/components/ui/page-header';
import { formatPhp } from '@/lib/format';

export default function AccountingDashboard({
    analytics,
    departments,
    filters,
}: {
    analytics: { kpis: Record<string, any>; charts: Record<string, any> };
    departments: Array<{ id: number; name: string }>;
    filters: { date_from?: string | null; date_to?: string | null; department_id?: number | null };
}) {
    const [dateFrom, setDateFrom] = useState(filters.date_from ?? '');
    const [dateTo, setDateTo] = useState(filters.date_to ?? '');
    const [deptId, setDeptId] = useState(filters.department_id ? String(filters.department_id) : '');
    const k = analytics.kpis;
    const c = analytics.charts;

    const applyFilters = (e: React.FormEvent) => {
        e.preventDefault();
        router.get('/accounting/dashboard', {
            date_from: dateFrom || undefined,
            date_to: dateTo || undefined,
            department_id: deptId || undefined,
        }, { preserveState: true });
    };

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="Accounting Dashboard" />
            <PageHeader
                title="Accounting & Financial Dashboard"
                description="Real-time cash position, receivables, payables, lending revenue, tax obligations, and GL status."
                actions={
                    <div className="flex flex-wrap gap-2">
                        <Button asChild variant="outline" size="sm"><Link href="/accounting/reports">Statements</Link></Button>
                        <Button asChild size="sm"><Link href="/accounting">GL &amp; Journals</Link></Button>
                    </div>
                }
            />

            <form onSubmit={applyFilters} className="grid gap-3 rounded-xl border border-border bg-card p-3 sm:grid-cols-4">
                <div>
                    <Label className="text-xs">Date From</Label>
                    <Input type="date" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} className="h-8 text-xs" />
                </div>
                <div>
                    <Label className="text-xs">Date To</Label>
                    <Input type="date" value={dateTo} onChange={(e) => setDateTo(e.target.value)} className="h-8 text-xs" />
                </div>
                <div>
                    <Label className="text-xs">Department</Label>
                    <select value={deptId} onChange={(e) => setDeptId(e.target.value)} className="h-8 w-full rounded-md border border-input bg-background px-2 text-xs">
                        <option value="">All Departments</option>
                        {departments.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
                    </select>
                </div>
                <div className="flex items-end">
                    <Button type="submit" size="sm" className="h-8 w-full">Apply Filters</Button>
                </div>
            </form>

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <MetricCard label="Available Cash" value={formatPhp(k.available_cash)} subtitle={`Banks: ${formatPhp(k.total_bank_balances)}`} href="/accounting/treasury" />
                <MetricCard label="Cash Inflow / Outflow" value={formatPhp(k.net_cash_flow)} subtitle={`In ${formatPhp(k.total_cash_inflow)} • Out ${formatPhp(k.total_cash_outflow)}`} href="/accounting/treasury" />
                <MetricCard label="Accounts Receivable" value={formatPhp(k.total_accounts_receivable)} subtitle={`Overdue: ${formatPhp(k.overdue_accounts_receivable)}`} href="/accounting/receivables" />
                <MetricCard label="Accounts Payable" value={formatPhp(k.total_accounts_payable)} subtitle={`Overdue: ${formatPhp(k.overdue_accounts_payable)}`} href="/accounting/payables" />
                <MetricCard label="Loan Receivables" value={formatPhp(k.total_loan_receivables)} subtitle={`Principal: ${formatPhp(k.outstanding_loan_principal)}`} href="/accounting/receivables" />
                <MetricCard label="Lending Revenue" value={formatPhp(k.total_lending_revenue)} subtitle={`Accrued Int: ${formatPhp(k.accrued_interest)}`} href="/accounting/reports" />
                <MetricCard label="Operating Expenses" value={formatPhp(k.total_operating_expenses)} subtitle={`Net Profit: ${formatPhp(k.net_profit)}`} href="/accounting/expenses-assets" />
                <MetricCard label="Tax Payable & GL Queue" value={formatPhp(k.tax_payable)} subtitle={`${k.unposted_journal_entries} unposted JEs • ${k.unreconciled_bank_transactions} unreconciled`} href="/accounting/tax-operations" />
            </div>

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Receivable vs Payable Aging</CardTitle>
                        <CardDescription>6-bucket aging distribution across open invoices, loans &amp; bills</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        {[
                            ['current', 'Current'],
                            ['1_30', '1–30 Days'],
                            ['31_60', '31–60 Days'],
                            ['61_90', '61–90 Days'],
                            ['91_120', '91–120 Days'],
                            ['over_120', 'Over 120 Days'],
                        ].map(([key, label]) => (
                            <div key={key} className="grid grid-cols-3 items-center rounded-md border px-3 py-2">
                                <span className="font-medium">{label}</span>
                                <span className="text-right tabular-nums text-emerald-700 dark:text-emerald-400">AR: {formatPhp(c.receivable_aging?.[key] ?? 0)}</span>
                                <span className="text-right tabular-nums text-amber-700 dark:text-amber-400">AP: {formatPhp(c.payable_aging?.[key] ?? 0)}</span>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Bank Balance &amp; Department Expense Distribution</CardTitle>
                        <CardDescription>Live book balances and department expense totals</CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4 text-xs">
                        <div className="space-y-1.5">
                            <p className="font-semibold text-muted-foreground uppercase">Bank Accounts</p>
                            {(c.bank_balances ?? []).length === 0 ? (
                                <p className="text-muted-foreground">No bank accounts configured yet.</p>
                            ) : (
                                (c.bank_balances ?? []).map((b: any) => (
                                    <div key={b.id} className="flex items-center justify-between rounded border px-3 py-1.5">
                                        <span>{b.account_code} — {b.bank_name}</span>
                                        <span className="font-semibold tabular-nums">{formatPhp(b.book_balance)}</span>
                                    </div>
                                ))
                            )}
                        </div>
                        <div className="space-y-1.5">
                            <p className="font-semibold text-muted-foreground uppercase">Expenses by Department</p>
                            {(c.expenses_by_department ?? []).length === 0 ? (
                                <p className="text-muted-foreground">No expenses recorded yet.</p>
                            ) : (
                                (c.expenses_by_department ?? []).map((e: any, idx: number) => (
                                    <div key={idx} className="flex items-center justify-between rounded border px-3 py-1.5">
                                        <span>{e.department}</span>
                                        <Badge variant="outline" className="tabular-nums">{formatPhp(e.total)}</Badge>
                                    </div>
                                ))
                            )}
                        </div>
                    </CardContent>
                </Card>
            </div>
        </PageContainer>
    );
}
