import { Head, router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type LaravelPaginationMeta } from '@/components/ui/data-table';
import { usePermissions } from '@/hooks/use-permissions';
import { formatDateTimeManila } from '@/lib/format';

export default function SlaIndex({
    policies,
    slaInstances,
}: {
    policies: any[];
    slaInstances: { data: any[] } & LaravelPaginationMeta;
}) {
    const { can } = usePermissions();

    return (
        <>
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
                        <DataTable
                            title="Active SLA Clocks"
                            data={slaInstances.data}
                            rowKey={(s) => s.id}
                            pagination={slaInstances}
                            searchPlaceholder="Search SLA clocks..."
                            searchValue={(s) => `${s.instance?.reference_no ?? ''} ${s.policy?.name ?? ''} ${s.status}`}
                            filters={[
                                {
                                    key: 'status',
                                    label: 'Statuses',
                                    options: [
                                        { value: 'on_track', label: 'On Track' },
                                        { value: 'warning', label: 'Warning' },
                                        { value: 'breached', label: 'Breached' },
                                        { value: 'paused', label: 'Paused' },
                                    ],
                                    match: (s, v) => s.status === v,
                                },
                            ]}
                            columns={[
                                { key: 'workflow', header: 'Workflow', render: (s) => <span className="font-mono text-xs">{s.instance?.reference_no ?? '—'}</span> },
                                { key: 'policy', header: 'Policy', render: (s) => s.policy?.name ?? '—' },
                                { key: 'due_at', header: 'Due At', render: (s) => <span className="text-xs">{formatDateTimeManila(s.due_at)}</span> },
                                { key: 'status', header: 'Status', render: (s) => <Badge variant={s.status === 'breached' ? 'destructive' : 'outline'}>{s.status}</Badge> },
                                {
                                    key: 'actions',
                                    header: 'Actions',
                                    align: 'right',
                                    className: 'print:hidden',
                                    render: (s) => (
                                        <>
                                            {can('sla.manage') && s.status !== 'paused' && s.status !== 'completed' && (
                                                <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/sla/${s.id}/pause`)}>Pause</Button>
                                            )}
                                            {can('sla.manage') && s.status === 'paused' && (
                                                <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/sla/${s.id}/resume`)}>Resume</Button>
                                            )}
                                        </>
                                    ),
                                },
                            ]}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
