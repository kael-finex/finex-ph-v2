import { Head, Link, router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type LaravelPaginationMeta } from '@/components/ui/data-table';
import { EmployeeProfilePopover } from '@/components/employee-profile-popover';

export default function TasksIndex({
    tasks,
    counts,
    scope,
}: {
    tasks: { data: any[] } & LaravelPaginationMeta;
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
        <>
            <Head title="My Work — Tasks" />
            <div className="flex flex-1 flex-col gap-4 p-4 md:p-6">
                <div className="flex flex-wrap gap-2 print:hidden">
                    {scopes.map((s) => (
                        <Button key={s.key} size="sm" variant={scope === s.key ? 'default' : 'outline'} onClick={() => router.get('/workflows/tasks', { scope: s.key })}>
                            {s.label}
                        </Button>
                    ))}
                </div>
                <Card>
                    <CardHeader><CardTitle className="text-base">Task Inbox</CardTitle></CardHeader>
                    <CardContent>
                        <DataTable
                            title="Task Inbox"
                            data={tasks.data}
                            rowKey={(t) => t.id}
                            pagination={tasks}
                            searchPlaceholder="Search tasks..."
                            searchValue={(t) => `${t.reference_no} ${t.title} ${t.instance?.reference_no ?? ''}`}
                            filters={[
                                {
                                    key: 'status',
                                    label: 'Statuses',
                                    options: [
                                        { value: 'pending', label: 'Pending' },
                                        { value: 'in_progress', label: 'In Progress' },
                                        { value: 'completed', label: 'Completed' },
                                    ],
                                    match: (t, v) => t.status === v,
                                },
                            ]}
                            columns={[
                                { key: 'ref', header: 'Ref', sortable: true, sortValue: (t) => t.reference_no, render: (t) => <span className="font-mono text-xs">{t.reference_no}</span> },
                                { key: 'title', header: 'Title', sortable: true, sortValue: (t) => t.title, render: (t) => (
                                    <div className="min-w-52">
                                        <span className="font-medium">{t.title}</span>
                                        <div className="mt-1 text-[11px] text-muted-foreground">Required role: {t.required_role ?? 'Pending configuration'}</div>
                                    </div>
                                ) },
                                { key: 'workflow', header: 'Workflow', render: (t) => <Link href={`/workflows/instances/${t.workflow_instance_id}`} className="text-xs text-primary underline">{t.instance?.reference_no ?? '—'}</Link> },
                                {
                                    key: 'assignment',
                                    header: 'Assignment',
                                    render: (t) => t.assigned_employee ? (
                                        <div className="space-y-1">
                                            <EmployeeProfilePopover employee={t.assigned_employee} />
                                            <div className="text-[11px] text-muted-foreground">{t.assigned_employee.role ?? 'Role pending'} • {t.assigned_employee.department ?? 'Department pending'}</div>
                                            {t.delegation && <Badge variant="outline" className="text-[10px]">Delegated from {t.delegation.from_user}</Badge>}
                                        </div>
                                    ) : (
                                        <div className="space-y-1 text-xs text-muted-foreground"><div>Unassigned</div><div>Required: {t.required_role ?? 'Pending configuration'}</div></div>
                                    ),
                                },
                                { key: 'status', header: 'Status', render: (t) => <Badge variant="outline">{t.status}</Badge> },
                                {
                                    key: 'actions',
                                    header: 'Actions',
                                    align: 'right',
                                    className: 'print:hidden',
                                    render: (t) => t.status !== 'completed' ? (
                                        <Button size="sm" variant="outline" onClick={() => router.post(`/workflows/tasks/${t.id}/complete`)}>Complete</Button>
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
