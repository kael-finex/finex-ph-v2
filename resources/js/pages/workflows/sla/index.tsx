import { Head, router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';

export default function SlaIndex({
    policies,
    slaInstances,
}: {
    policies: any[];
    slaInstances: { data: any[] };
}) {
    const { can } = usePermissions();

    return (
        <AppLayout breadcrumbs={[{ title: 'SLA & TAT Monitor', href: '/workflows/sla' }]}>
            <Head title="SLA & TAT Monitor" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Card>
                    <CardHeader><CardTitle className="text-base">Configured SLA Policies ({policies.length})</CardTitle></CardHeader>
                    <CardContent className="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                        {policies.map((p) => (
                            <div key={p.id} className="rounded border p-3 text-sm">
                                <div className="font-medium">{p.name}</div>
                                <div className="text-xs text-muted-foreground">
                                    Warn: {p.warning_hours}h • Due: {p.deadline_hours}h • Clock: {p.clock_basis}
                                </div>
                            </div>
                        ))}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader><CardTitle className="text-base">Active SLA Clocks</CardTitle></CardHeader>
                    <CardContent>
                        <table className="w-full text-left text-sm">
                            <thead><tr className="border-b text-muted-foreground"><th className="py-2">Workflow</th><th>Policy</th><th>Due At</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                {slaInstances.data.map((s) => (
                                    <tr key={s.id} className="border-b last:border-0">
                                        <td className="py-2 font-mono text-xs">{s.instance?.reference_no}</td>
                                        <td>{s.policy?.name}</td>
                                        <td className="text-xs">{s.due_at}</td>
                                        <td><Badge variant={s.status === 'breached' ? 'destructive' : 'outline'}>{s.status}</Badge></td>
                                        <td className="text-right">
                                            {can('sla.manage') && s.status !== 'paused' && s.status !== 'completed' && (
                                                <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/sla/${s.id}/pause`)}>Pause</Button>
                                            )}
                                            {can('sla.manage') && s.status === 'paused' && (
                                                <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/sla/${s.id}/resume`)}>Resume</Button>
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
