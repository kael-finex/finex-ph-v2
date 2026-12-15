import { Head } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';

export default function AuditLogsIndex({
    logs,
}: {
    logs: { data: Array<{ id: number; event_uuid: string; action: string; resource_type: string; resource_id: string | null; outcome: string; ip_address: string | null; created_at: string; actor?: { name: string; email: string } | null }> };
}) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Audit Logs', href: '/admin/audit-logs' }]}>
            <Head title="Audit Logs" />
            <div className="p-4 md:p-6">
                <Card>
                    <CardHeader><CardTitle>Immutable Audit Trail</CardTitle></CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full text-left text-sm">
                                <thead><tr className="border-b text-muted-foreground"><th className="py-2">Timestamp</th><th>Actor</th><th>Action</th><th>Resource</th><th>Outcome</th></tr></thead>
                                <tbody>
                                    {logs.data.map((l) => (
                                        <tr key={l.id} className="border-b last:border-0">
                                            <td className="py-2 text-xs text-muted-foreground">{l.created_at}</td>
                                            <td>{l.actor?.email ?? 'System'}</td>
                                            <td className="font-mono text-xs">{l.action}</td>
                                            <td className="text-xs">{l.resource_type} #{l.resource_id ?? '—'}</td>
                                            <td><Badge variant="outline">{l.outcome}</Badge></td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
