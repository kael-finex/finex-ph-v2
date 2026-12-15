import { Head, Link, router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';

export default function ApprovalsIndex({
    approvals,
    filter,
}: {
    approvals: { data: any[] };
    filter: string;
}) {
    const { can } = usePermissions();
    const tabs = ['pending', 'mine', 'approved', 'rejected', 'returned'];

    return (
        <AppLayout breadcrumbs={[{ title: 'Approval Inbox', href: '/workflows/approvals' }]}>
            <Head title="Approval Inbox" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap gap-2">
                    {tabs.map((t) => (
                        <Button key={t} size="sm" variant={filter === t ? 'default' : 'outline'} className="capitalize" onClick={() => router.get('/workflows/approvals', { filter: t })}>
                            {t}
                        </Button>
                    ))}
                </div>
                <Card>
                    <CardHeader><CardTitle className="text-base">Approval Requests</CardTitle></CardHeader>
                    <CardContent>
                        <table className="w-full text-left text-sm">
                            <thead><tr className="border-b text-muted-foreground"><th className="py-2">Ref</th><th>Workflow</th><th>Requester</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                {approvals.data.map((a) => (
                                    <tr key={a.id} className="border-b last:border-0">
                                        <td className="py-2 font-mono text-xs">{a.reference_no}</td>
                                        <td><Link href={`/workflows/instances/${a.workflow_instance_id}`} className="underline">{a.instance?.reference_no} — {a.instance?.title}</Link></td>
                                        <td>{a.requester?.name ?? '—'}</td>
                                        <td><Badge variant="outline">{a.status}</Badge></td>
                                        <td className="flex justify-end gap-1.5 py-2">
                                            {a.status === 'pending' && can('approvals.decide') && (
                                                <>
                                                    <Button size="sm" onClick={() => router.post(`/workflows/approvals/${a.id}/decide`, { decision: 'approved' })}>Approve</Button>
                                                    <Button size="sm" variant="destructive" onClick={() => router.post(`/workflows/approvals/${a.id}/decide`, { decision: 'rejected', reason: 'Rejected via inbox' })}>Reject</Button>
                                                </>
                                            )}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
