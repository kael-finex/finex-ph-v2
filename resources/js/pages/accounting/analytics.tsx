import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn } from '@/components/ui/data-table';
import { PageHeader } from '@/components/ui/page-header';
import { formatPhp } from '@/lib/format';

export default function AccountingAnalytics({
    ratios,
    subledgerReconciliation,
    filters,
}: {
    analytics: Record<string, any>;
    ratios: Record<string, { label: string; value: string | null; unit: string; formula: string; explanation: string }>;
    subledgerReconciliation: {
        subledger_principal: string;
        gl_principal: string;
        variance: string;
        is_reconciled: boolean;
        open_exceptions: Array<any>;
    };
    filters: { date_from?: string; date_to?: string; as_of_date?: string };
}) {
    const [period, setPeriod] = useState(filters ?? {});
    const ratioList = Object.entries(ratios).map(([key, r]) => ({ key, ...r }));

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="Financial Analytics" />
            <PageHeader
                title="Financial Analytics & Ratios"
                description="Documented financial health ratios, zero-denominator safe metrics, and Lending Subledger vs GL reconciliation."
            />

            <Card>
                <CardContent className="flex flex-wrap items-end gap-3 pt-6">
                    <label className="grid gap-1 text-xs font-medium">From<input type="date" value={period.date_from ?? ''} onChange={(e) => setPeriod({ ...period, date_from: e.target.value })} className="h-9 rounded-md border px-2 text-sm" /></label>
                    <label className="grid gap-1 text-xs font-medium">To<input type="date" value={period.date_to ?? ''} onChange={(e) => setPeriod({ ...period, date_to: e.target.value, as_of_date: e.target.value })} className="h-9 rounded-md border px-2 text-sm" /></label>
                    <label className="grid gap-1 text-xs font-medium">As of<input type="date" value={period.as_of_date ?? ''} onChange={(e) => setPeriod({ ...period, as_of_date: e.target.value })} className="h-9 rounded-md border px-2 text-sm" /></label>
                    <button type="button" className="h-9 rounded-md bg-primary px-3 text-sm text-primary-foreground" onClick={() => router.get('/accounting/analytics', period, { preserveState: true, preserveScroll: true })}>Apply period</button>
                </CardContent>
            </Card>

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {ratioList.map((r) => (
                    <Card key={r.key}>
                        <CardHeader className="pb-2">
                            <CardDescription>{r.label}</CardDescription>
                            <CardTitle className="text-2xl tabular-nums">
                                {r.value === null ? 'Unavailable' : `${r.value}${r.unit}`}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-1 text-xs text-muted-foreground"><div>{r.formula}</div><div>{r.explanation}</div></CardContent>
                    </Card>
                ))}
            </div>

            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        Loan Subledger vs General Ledger Reconciliation
                        <Badge variant={subledgerReconciliation.is_reconciled ? 'default' : 'destructive'}>
                            {subledgerReconciliation.is_reconciled ? 'Reconciled' : 'Variance Detected'}
                        </Badge>
                    </CardTitle>
                </CardHeader>
                <CardContent className="grid gap-4 sm:grid-cols-3 text-sm">
                    <div className="rounded-lg border p-3"><div className="text-xs text-muted-foreground">Subledger Principal</div><div className="mt-1 font-bold tabular-nums">{formatPhp(subledgerReconciliation.subledger_principal)}</div></div>
                    <div className="rounded-lg border p-3"><div className="text-xs text-muted-foreground">GL Principal (1110)</div><div className="mt-1 font-bold tabular-nums">{formatPhp(subledgerReconciliation.gl_principal)}</div></div>
                    <div className="rounded-lg border p-3"><div className="text-xs text-muted-foreground">Variance</div><div className="mt-1 font-bold tabular-nums">{formatPhp(subledgerReconciliation.variance)}</div></div>
                </CardContent>
            </Card>

            <DataTable
                title="Open Reconciliation Exceptions"
                data={subledgerReconciliation.open_exceptions ?? []}
                rowKey={(e: any) => e.id}
                searchPlaceholder="Search exception code or type..."
                searchValue={(e: any) => `${e.exception_code} ${e.exception_type} ${e.description}`}
                columns={[
                    { key: 'exception_code', header: 'Code', sortable: true, sortValue: (e: any) => e.exception_code, render: (e: any) => <span className="font-mono text-xs">{e.exception_code}</span> },
                    { key: 'exception_type', header: 'Type', sortable: true, sortValue: (e: any) => e.exception_type, render: (e: any) => <Badge variant="outline">{e.exception_type}</Badge> },
                    { key: 'variance_amount', header: 'Variance', align: 'right', render: (e: any) => <span className="tabular-nums">{formatPhp(e.variance_amount)}</span> },
                    { key: 'description', header: 'Description', render: (e: any) => <span className="text-xs">{e.description}</span> },
                ] satisfies DataTableColumn<any>[]}
                emptyMessage="No open reconciliation exceptions."
                printable
            />
        </PageContainer>
    );
}
