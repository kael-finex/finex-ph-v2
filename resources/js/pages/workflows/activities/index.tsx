import { Head, router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';

export default function ActivitiesIndex({
    activities,
    scope,
}: {
    activities: { data: any[] };
    scope: string;
}) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Activities & Calendar', href: '/workflows/activities' }]}>
            <Head title="Activities & Calendar" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex gap-2">
                    {['my', 'all', 'overdue'].map((s) => (
                        <Button key={s} size="sm" variant={scope === s ? 'default' : 'outline'} className="capitalize" onClick={() => router.get('/workflows/activities', { scope: s })}>
                            {s}
                        </Button>
                    ))}
                </div>
                <Card>
                    <CardHeader><CardTitle className="text-base">Scheduled Activities</CardTitle></CardHeader>
                    <CardContent>
                        <table className="w-full text-left text-sm">
                            <thead><tr className="border-b text-muted-foreground"><th className="py-2">Date</th><th>Type</th><th>Summary</th><th>Assignee</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                {activities.data.map((a) => (
                                    <tr key={a.id} className="border-b last:border-0">
                                        <td className="py-2 text-xs">{a.scheduled_date}</td>
                                        <td><Badge variant="outline">{a.activity_type}</Badge></td>
                                        <td className="font-medium">{a.summary}</td>
                                        <td>{a.assignee?.name ?? '—'}</td>
                                        <td><Badge variant={a.status === 'done' ? 'default' : 'secondary'}>{a.status}</Badge></td>
                                        <td className="text-right">
                                            {a.status === 'planned' && (
                                                <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/activities/${a.id}/complete`)}>Complete</Button>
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
