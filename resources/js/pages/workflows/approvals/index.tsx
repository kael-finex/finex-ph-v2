import { Head, Link, router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type LaravelPaginationMeta } from '@/components/ui/data-table';
import { usePermissions } from '@/hooks/use-permissions';

export default function ApprovalsIndex({
    approvals,
    filter,
}: {
    approvals: { data: any[] } & LaravelPaginationMeta;
    filter: string;
}) {
    const { can } = usePermissions();
    const tabs = ['pending', 'mine', 'approved', 'rejected', 'returned'];

    return (
        <>
            <Head title="Approval Inbox" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap gap-2 print:hidden">
                    {tabs.map((t) => (
                        <Button key={t} size="sm" variant={filter === t ? 'default' : 'outline'} className="capitalize" onClick={() => router.get('/workflows/approvals', { filter: t })}>
                            {t}
                        </Button>
                    ))}
                </div>
                <Card>
                    <CardHeader><CardTitle className="text-base">Approval Requests</CardTitle></CardHeader>
                    <CardContent>
                        <DataTable
                            title="Approval Requests"
                            data={approvals.data}
                            rowKey={(a) => a.id}
                            pagination={approvals}
                            searchPlaceholder="Search approvals..."
                            searchValue={(a) => `${a.reference_no} ${a.instance?.reference_no ?? ''} ${a.instance?.title ?? ''} ${a.requester?.name ?? ''}`}
                            columns={[
                                { key: 'ref', header: 'Ref', sortable: true, sortValue: (a) => a.reference_no, render: (a) => <span className="font-mono text-xs">{a.reference_no}</span> },
                                { key: 'workflow', header: 'Workflow', render: (a) => <Link href={`/workflows/instances/${a.workflow_instance_id}`} className="text-primary underline">{a.instance?.reference_no} — {a.instance?.title}</Link> },
                                { key: 'requester', header: 'Requester', sortable: true, sortValue: (a) => a.requester?.name ?? '', render: (a) => a.requester?.name ?? '—' },
                                { key: 'status', header: 'Status', render: (a) => <Badge variant="outline">{a.status}</Badge> },
                                {
                                    key: 'actions',
                                    header: 'Actions',
                                    align: 'right',
                                    className: 'print:hidden',
                                    render: (a) => a.status === 'pending' && can('approvals.decide') ? (
                                        <div className="inline-flex gap-1.5">
                                            <Button size="sm" onClick={() => router.post(`/workflows/approvals/${a.id}/decide`, { decision: 'approved' })}>Approve</Button>
                                            <Button size="sm" variant="destructive" onClick={() => router.post(`/workflows/approvals/${a.id}/decide`, { decision: 'rejected', reason: 'Rejected via inbox' })}>Reject</Button>
                                        </div>
                                    ) : null,
                                },
                            ]}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
