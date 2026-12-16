import { Head } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn } from '@/components/ui/data-table';
import { PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { formatDateTimeManila, formatPhp } from '@/lib/format';

export default function AccountingReportsPage({
    trialBalance,
    incomeStatement,
    balanceSheet,
    cashFlow,
    audits,
}: {
    trialBalance: { rows: Array<any>; total_debit: string; total_credit: string; is_balanced: boolean };
    incomeStatement: { total_income: string; total_expenses: string; net_profit: string };
    balanceSheet: { total_assets: string; total_liabilities: string; total_equity: string; current_year_earnings: string };
    cashFlow: { total_inflow: string; total_outflow: string; net_cash_flow: string };
    audits: Array<any>;
}) {
    const { can } = usePermissions();

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="Financial Statements & Reports" />
            <PageHeader
                title="Financial Statements & Reports"
                description="Balance Sheet, Income Statement, Cash Flow Statement, Trial Balance, and Accounting Audit Trail from actual posted entries."
                actions={
                    can('accounting.reports.export') ? (
                        <a href="/accounting/reports/trial-balance.csv">
                            <Button variant="outline" size="sm" className="gap-1.5"><Download className="h-4 w-4" /> Export Trial Balance CSV</Button>
                        </a>
                    ) : undefined
                }
            />

            <div className="grid gap-4 lg:grid-cols-3">
                <Card>
                    <CardHeader><CardTitle className="text-base">Income Statement (P&amp;L)</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        <div className="flex justify-between"><span>Total Revenue</span><span className="font-semibold tabular-nums">{formatPhp(incomeStatement.total_income)}</span></div>
                        <div className="flex justify-between"><span>Total Expenses</span><span className="font-semibold tabular-nums">{formatPhp(incomeStatement.total_expenses)}</span></div>
                        <div className="flex justify-between border-t pt-2 font-bold"><span>Net Profit</span><span className="tabular-nums">{formatPhp(incomeStatement.net_profit)}</span></div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader><CardTitle className="text-base">Balance Sheet</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        <div className="flex justify-between"><span>Total Assets</span><span className="font-semibold tabular-nums">{formatPhp(balanceSheet.total_assets)}</span></div>
                        <div className="flex justify-between"><span>Total Liabilities</span><span className="font-semibold tabular-nums">{formatPhp(balanceSheet.total_liabilities)}</span></div>
                        <div className="flex justify-between border-t pt-2 font-bold"><span>Total Equity (incl. Earnings)</span><span className="tabular-nums">{formatPhp(balanceSheet.total_equity)}</span></div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader><CardTitle className="text-base">Cash Flow Statement</CardTitle></CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        <div className="flex justify-between"><span>Total Cash Inflow</span><span className="font-semibold tabular-nums">{formatPhp(cashFlow.total_inflow)}</span></div>
                        <div className="flex justify-between"><span>Total Cash Outflow</span><span className="font-semibold tabular-nums">{formatPhp(cashFlow.total_outflow)}</span></div>
                        <div className="flex justify-between border-t pt-2 font-bold"><span>Net Cash Flow</span><span className="tabular-nums">{formatPhp(cashFlow.net_cash_flow)}</span></div>
                    </CardContent>
                </Card>
            </div>

            <DataTable
                title={`Trial Balance (${trialBalance.is_balanced ? 'Balanced' : 'Unbalanced'} • DR ${formatPhp(trialBalance.total_debit)} / CR ${formatPhp(trialBalance.total_credit)})`}
                data={trialBalance.rows}
                rowKey={(r: any) => r.id}
                searchPlaceholder="Search account code or name..."
                searchValue={(r: any) => `${r.account_code} ${r.account_name} ${r.account_type}`}
                columns={[
                    { key: 'account_code', header: 'Code', sortable: true, sortValue: (r: any) => r.account_code, render: (r: any) => <span className="font-mono text-xs">{r.account_code}</span> },
                    { key: 'account_name', header: 'Account Name', sortable: true, sortValue: (r: any) => r.account_name, render: (r: any) => r.account_name },
                    { key: 'account_type', header: 'Type', render: (r: any) => <Badge variant="outline" className="capitalize">{r.account_type}</Badge> },
                    { key: 'debit', header: 'Debit', align: 'right', render: (r: any) => <span className="tabular-nums">{formatPhp(r.debit)}</span> },
                    { key: 'credit', header: 'Credit', align: 'right', render: (r: any) => <span className="tabular-nums">{formatPhp(r.credit)}</span> },
                ] satisfies DataTableColumn<any>[]}
                emptyMessage="No posted balances yet."
                printable
            />

            <DataTable
                title="Accounting Audit Trail"
                data={audits}
                rowKey={(a: any) => a.id}
                columns={[
                    { key: 'action', header: 'Action', render: (a: any) => <span className="font-mono text-xs">{a.action}</span> },
                    { key: 'actor', header: 'Actor', render: (a: any) => a.actor?.name ?? 'System' },
                    { key: 'created_at', header: 'Timestamp', align: 'right', render: (a: any) => <span className="text-xs text-muted-foreground">{formatDateTimeManila(a.created_at)}</span> },
                ] satisfies DataTableColumn<any>[]}
                printable
            />
        </PageContainer>
    );
}
