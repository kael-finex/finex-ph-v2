import { Head, Link, router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';

export default function TasksIndex({
    tasks,
    counts,
    scope,
}: {
    tasks: { data: any[] };
    counts: { my: number; department: number; overdue: number };
    scope: string;
}) {
    const scopes = [
        { key: 'my', label: `My Tasks (${counts.my})` },
        { key: 'department', label: `Department (${counts.department})` },
        { key: 'today', label: 'Due Today' },
        { key: 'overdue', label: `Overdue (${counts.overdue})` },
    ];

    return (
        <AppLayout breadcrumbs={[{ title: 'My Work (Tasks)', href: '/workflows/tasks' }]}>
            <Head title="My Work — Tasks" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap gap-2">
                    {scopes.map((s) => (
                        <Button key={s.key} size="sm" variant={scope === s.key ? 'default' : 'outline'} onClick={() => router.get('/workflows/tasks', { scope: s.key })}>
                            {s.label}
                        </Button>
                    ))}
                </div>
                <Card>
                    <CardHeader><CardTitle className="text-base">Task Inbox</CardTitle></CardHeader>
                    <CardContent>
                        <table className="w-full text-left text-sm">
                            <thead><tr className="border-b text-muted-foreground"><th className="py-2">Ref</th><th>Title</th><th>Workflow</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                {tasks.data.map((t) => (
                                    <tr key={t.id} className="border-b last:border-0">
                                        <td className="py-2 font-mono text-xs">{t.reference_no}</td>
                                        <td className="font-medium">{t.title}</td>
                                        <td className="text-xs"><Link href={`/workflows/instances/${t.workflow_instance_id}`} className="underline">{t.instance?.reference_no}</Link></td>
                                        <td><Badge variant="outline">{t.status}</Badge></td>
                                        <td className="text-right">
                                            {t.status !== 'completed' && (
                                                <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/tasks/${t.id}/complete`)}>Complete</Button>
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
