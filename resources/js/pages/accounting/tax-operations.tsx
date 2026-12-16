import { Head, router } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { DataTable, type DataTableColumn } from '@/components/ui/data-table';
import { PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { formatPhp, formatStatusLabel } from '@/lib/format';

export default function TaxAndOperationsPage({
    taxCodes,
    periods,
    postingRules,
    subledgerEntries,
}: {
    taxCodes: Array<any>;
    periods: Array<any>;
    postingRules: Array<any>;
    subledgerEntries: Array<any>;
}) {
    const { can } = usePermissions();

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="Tax, Periods & Lending GL" />
            <PageHeader
                title="Philippine Tax Configuration, Period Closing & Lending GL"
                description="Configurable BIR tax codes, accounting period lock controls, and loan subledger postings."
            />

            <div className="rounded-lg border border-amber-500/40 bg-amber-500/10 px-4 py-2.5 text-xs text-amber-800 dark:text-amber-200">
                <strong>Compliance Notice:</strong> Tax codes and lending posting rules are configurable templates pending Accounting &amp; Compliance policy approval.
            </div>

            <DataTable
                title="Accounting Periods (FY-2026)"
                data={periods}
                rowKey={(p: any) => p.id}
                columns={[
                    { key: 'code', header: 'Period', render: (p: any) => <span className="font-mono text-xs">{p.code}</span> },
                    { key: 'name', header: 'Name', render: (p: any) => p.name },
                    { key: 'dates', header: 'Date Range', render: (p: any) => `${String(p.start_date).slice(0, 10)} → ${String(p.end_date).slice(0, 10)}` },
                    { key: 'status', header: 'Status', render: (p: any) => <Badge variant={p.status === 'open' ? 'outline' : 'secondary'}>{formatStatusLabel(p.status)}</Badge> },
                    {
                        key: 'actions',
                        header: 'Actions',
                        align: 'right',
                        render: (p: any) => (
                            <div className="flex justify-end gap-1.5">
                                {p.status === 'open' && can('accounting.periods.close') && (
                                    <Button size="sm" variant="outline" onClick={() => router.post(`/accounting/periods/${p.id}/close`)}>Lock Period</Button>
                                )}
                                {p.status !== 'open' && can('accounting.periods.reopen') && (
                                    <Button size="sm" variant="ghost" onClick={() => router.post(`/accounting/periods/${p.id}/reopen`, { reason: 'Authorized adjustment reopening' })}>Reopen</Button>
                                )}
                            </div>
                        ),
                    },
                ] satisfies DataTableColumn<any>[]}
                printable
            />

            <DataTable
                title="Philippine Tax Codes & BIR Forms (Configurable)"
                data={taxCodes}
                rowKey={(t: any) => t.id}
                columns={[
                    { key: 'code', header: 'Code', render: (t: any) => <span className="font-mono text-xs">{t.code}</span> },
                    { key: 'name', header: 'Tax Name', render: (t: any) => t.name },
                    { key: 'bir_form_code', header: 'BIR Form', render: (t: any) => t.bir_form_code ?? '—' },
                    { key: 'default_rate', header: 'Rate %', align: 'right', render: (t: any) => <span className="tabular-nums">{t.default_rate}%</span> },
                    { key: 'config_status', header: 'Policy Status', render: (t: any) => <Badge variant={t.config_status === 'approved' ? 'default' : 'secondary'}>{formatStatusLabel(t.config_status)}</Badge> },
                    {
                        key: 'actions',
                        header: 'Actions',
                        align: 'right',
                        render: (t: any) => (t.config_status !== 'approved' && (can('accounting.tax.manage') || can('accounting.configure'))) ? (
                            <Button size="sm" variant="outline" onClick={() => router.post(`/accounting/tax-codes/${t.id}/approve`)}>Approve</Button>
                        ) : null,
                    },
                ] satisfies DataTableColumn<any>[]}
                printable
            />

            <DataTable
                title="Lending & Asset Posting Rules"
                data={postingRules}
                rowKey={(r: any) => r.id}
                columns={[
                    { key: 'event_code', header: 'Event', render: (r: any) => <span className="font-mono text-xs">{r.event_code}</span> },
                    { key: 'event_name', header: 'Name', render: (r: any) => r.event_name },
                    { key: 'debit', header: 'Debit Account', render: (r: any) => r.debit_account ? `${r.debit_account.account_code} ${r.debit_account.account_name}` : '—' },
                    { key: 'credit', header: 'Credit Account', render: (r: any) => r.credit_account ? `${r.credit_account.account_code} ${r.credit_account.account_name}` : '—' },
                    { key: 'config_status', header: 'Status', render: (r: any) => <Badge variant={r.config_status === 'approved' ? 'default' : 'outline'}>{formatStatusLabel(r.config_status)}</Badge> },
                    {
                        key: 'actions',
                        header: 'Actions',
                        align: 'right',
                        render: (r: any) => (r.config_status !== 'approved' && can('accounting.configure')) ? (
                            <Button size="sm" variant="outline" onClick={() => router.post(`/accounting/posting-rules/${r.id}/approve`)}>Approve</Button>
                        ) : null,
                    },
                ] satisfies DataTableColumn<any>[]}
                printable
            />

            <DataTable
                title="Loan Subledger Entries"
                data={subledgerEntries}
                rowKey={(s: any) => s.id}
                columns={[
                    { key: 'loan', header: 'Loan #', render: (s: any) => <span className="font-mono text-xs">{s.loan_account?.account_no ?? s.loan_account_id}</span> },
                    { key: 'event_type', header: 'Event', render: (s: any) => formatStatusLabel(s.event_type) },
                    { key: 'transaction_date', header: 'Date', render: (s: any) => String(s.transaction_date).slice(0, 10) },
                    { key: 'principal_delta', header: 'Principal Δ', align: 'right', render: (s: any) => <span className="tabular-nums">{formatPhp(s.principal_delta)}</span> },
                    { key: 'interest_delta', header: 'Interest Δ', align: 'right', render: (s: any) => <span className="tabular-nums">{formatPhp(s.interest_delta)}</span> },
                ] satisfies DataTableColumn<any>[]}
                emptyMessage="No loan subledger postings recorded yet."
                printable
            />
        </PageContainer>
    );
}
