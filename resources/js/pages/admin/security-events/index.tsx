import { Head, router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { usePermissions } from '@/hooks/use-permissions';
import AppLayout from '@/layouts/app-layout';

export default function SecurityEventsIndex({
    events,
}: {
    events: { data: Array<{ id: number; event_type: string; severity: string; outcome: string; reviewed_at: string | null; created_at: string; user?: { email: string } | null }> };
}) {
    const { can } = usePermissions();

    return (
        <AppLayout breadcrumbs={[{ title: 'Security Events', href: '/admin/security-events' }]}>
            <Head title="Security Events" />
            <div className="p-4 md:p-6">
                <Card>
                    <CardHeader><CardTitle>Security Events</CardTitle></CardHeader>
                    <CardContent>
                        <table className="w-full text-left text-sm">
                            <thead><tr className="border-b text-muted-foreground"><th className="py-2">Time</th><th>Event</th><th>User</th><th>Severity</th><th>Action</th></tr></thead>
                            <tbody>
                                {events.data.map((ev) => (
                                    <tr key={ev.id} className="border-b last:border-0">
                                        <td className="py-2 text-xs text-muted-foreground">{ev.created_at}</td>
                                        <td className="font-mono text-xs">{ev.event_type}</td>
                                        <td>{ev.user?.email ?? 'Anonymous'}</td>
                                        <td><Badge variant={ev.severity === 'high' ? 'destructive' : 'secondary'}>{ev.severity}</Badge></td>
                                        <td>
                                            {ev.reviewed_at ? (
                                                <Badge variant="outline">Reviewed</Badge>
                                            ) : can('security-events.review') ? (
                                                <Button size="sm" variant="outline" onClick={() => router.post(`/admin/security-events/${ev.id}/review`)}>
                                                    Mark Reviewed
                                                </Button>
                                            ) : 'Pending'}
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
