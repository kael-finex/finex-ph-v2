import { Head } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn } from '@/components/ui/data-table';
import { PageHeader } from '@/components/ui/page-header';
import { formatPhp } from '@/lib/format';

export default function AccountingAnalytics({
    ratios,
    subledgerReconciliation,
}: {
    analytics: Record<string, any>;
    ratios: Record<string, { label: string; value: string | null; unit: string; formula: string }>;
    subledgerReconciliation: {
        subledger_principal: string;
        gl_principal: string;
        variance: string;
        is_reconciled: boolean;
        open_exceptions: Array<any>;
    };
}) {
    const ratioList = Object.entries(ratios).map(([key, r]) => ({ key, ...r }));

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="Financial Analytics" />
            <PageHeader
                title="Financial Analytics & Ratios"
                description="Documented financial health ratios, zero-denominator safe metrics, and Lending Subledger vs GL reconciliation."
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                {ratioList.map((r) => (
                    <Card key={r.key}>
                        <CardHeader className="pb-2">
                            <CardDescription>{r.label}</CardDescription>
                            <CardTitle className="text-2xl tabular-nums">
                                {r.value === null ? 'Unavailable' : `${r.value}${r.unit}`}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="text-xs text-muted-foreground">{r.formula}</CardContent>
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
