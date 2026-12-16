import { Head, router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type LaravelPaginationMeta } from '@/components/ui/data-table';
import { usePermissions } from '@/hooks/use-permissions';
import { formatDateTimeManila } from '@/lib/format';

export default function SecurityEventsIndex({
    events,
}: {
    events: { data: Array<{ id: number; event_type: string; severity: string; outcome: string; reviewed_at: string | null; created_at: string; user?: { email: string } | null }> } & LaravelPaginationMeta;
}) {
    const { can } = usePermissions();

    return (
        <>
            <Head title="Security Events" />
            <div className="p-4 md:p-6">
                <Card>
                    <CardHeader><CardTitle>Security Events</CardTitle></CardHeader>
                    <CardContent>
                        <DataTable
                            title="Security Events"
                            data={events.data}
                            rowKey={(ev) => ev.id}
                            pagination={events}
                            searchPlaceholder="Search security events..."
                            searchValue={(ev) => `${ev.event_type} ${ev.user?.email ?? ''} ${ev.severity}`}
                            filters={[
                                {
                                    key: 'severity',
                                    label: 'Severities',
                                    options: [
                                        { value: 'low', label: 'Low' },
                                        { value: 'medium', label: 'Medium' },
                                        { value: 'high', label: 'High' },
                                        { value: 'critical', label: 'Critical' },
                                    ],
                                    match: (ev, v) => ev.severity === v,
                                },
                            ]}
                            columns={[
                                { key: 'created_at', header: 'Time', sortable: true, sortValue: (ev) => ev.created_at, render: (ev) => <span className="text-xs text-muted-foreground">{formatDateTimeManila(ev.created_at)}</span> },
                                { key: 'event_type', header: 'Event', sortable: true, sortValue: (ev) => ev.event_type, render: (ev) => <span className="font-mono text-xs">{ev.event_type}</span> },
                                { key: 'user', header: 'User', render: (ev) => ev.user?.email ?? 'Anonymous' },
                                { key: 'severity', header: 'Severity', render: (ev) => <Badge variant={ev.severity === 'high' || ev.severity === 'critical' ? 'destructive' : 'secondary'}>{ev.severity}</Badge> },
                                {
                                    key: 'action',
                                    header: 'Action',
                                    align: 'right',
                                    className: 'print:hidden',
                                    render: (ev) => ev.reviewed_at ? (
                                        <Badge variant="outline">Reviewed</Badge>
                                    ) : can('security-events.review') ? (
                                        <Button size="sm" variant="outline" onClick={() => router.post(`/admin/security-events/${ev.id}/review`)}>
                                            Mark Reviewed
                                        </Button>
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
