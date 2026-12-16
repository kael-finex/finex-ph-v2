import { Head } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type LaravelPaginationMeta } from '@/components/ui/data-table';
import { formatDateTimeManila } from '@/lib/format';

export default function AuditLogsIndex({
    logs,
}: {
    logs: { data: Array<{ id: number; event_uuid: string; action: string; resource_type: string; resource_id: string | null; outcome: string; ip_address: string | null; created_at: string; actor?: { name: string; email: string } | null }> } & LaravelPaginationMeta;
}) {
    return (
        <>
            <Head title="Audit Logs" />
            <div className="p-4 md:p-6">
                <Card>
                    <CardHeader><CardTitle>Immutable Audit Trail</CardTitle></CardHeader>
                    <CardContent>
                        <DataTable
                            title="Immutable Audit Trail"
                            data={logs.data}
                            rowKey={(l) => l.id}
                            pagination={logs}
                            searchPlaceholder="Search audit logs..."
                            searchValue={(l) => `${l.action} ${l.actor?.email ?? ''} ${l.resource_type} ${l.outcome}`}
                            filters={[
                                {
                                    key: 'outcome',
                                    label: 'Outcomes',
                                    options: [
                                        { value: 'success', label: 'Success' },
                                        { value: 'failure', label: 'Failure' },
                                        { value: 'denied', label: 'Denied' },
                                    ],
                                    match: (l, v) => l.outcome === v,
                                },
                            ]}
                            columns={[
                                { key: 'created_at', header: 'Timestamp', sortable: true, sortValue: (l) => l.created_at, render: (l) => <span className="text-xs text-muted-foreground">{formatDateTimeManila(l.created_at)}</span> },
                                { key: 'actor', header: 'Actor', sortable: true, sortValue: (l) => l.actor?.email ?? 'System', render: (l) => l.actor?.email ?? 'System' },
                                { key: 'action', header: 'Action', sortable: true, sortValue: (l) => l.action, render: (l) => <span className="font-mono text-xs">{l.action}</span> },
                                { key: 'resource', header: 'Resource', render: (l) => <span className="text-xs">{l.resource_type} #{l.resource_id ?? '—'}</span> },
                                { key: 'outcome', header: 'Outcome', render: (l) => <Badge variant="outline">{l.outcome}</Badge> },
                            ]}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
