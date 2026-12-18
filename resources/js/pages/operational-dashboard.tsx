import { Head, Link } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn } from '@/components/ui/data-table';
import { MetricCard, PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { formatPhp } from '@/lib/format';

interface StageItem {
    key: string;
    label: string;
    count: number;
}

interface QueueRow {
    id: number;
    code: string;
    title: string;
    stage: string;
    amount: string | null;
    owner: string;
    href: string;
    updated_at?: string | null;
}

export default function OperationalDashboard({
    roleName,
    roleKey = 'user',
    metrics,
    stageBreakdown = [],
    queueItems = [],
    recentTasks = [],
    upcomingAppointments = [],
}: {
    roleName: string;
    roleKey?: string;
    metrics: {
        my_tasks: number;
        leads_count: number;
        leads_pipeline_amount?: string;
        conversion_rate?: number;
        opportunities_count: number;
        opportunities_pipeline_amount?: string;
        pending_approvals?: number;
        pending_handoffs?: number;
        insurance_count: number;
        scheduled_investigations: number;
        unread_notifications: number;
    };
    stageBreakdown?: StageItem[];
    queueItems?: QueueRow[];
    recentTasks: Array<{ id: number; title: string; status: string; priority: string; due_at?: string | null }>;
    upcomingAppointments: Array<{
        id: number;
        loan_application_id: number;
        scheduled_date?: string | null;
        start_time?: string | null;
        visit_type?: string | null;
        location?: string | null;
        loan_application?: { application_no: string; primary_client?: { display_name: string } | null } | null;
    }>;
}) {
    const { can } = usePermissions();
    const maxStageCount = Math.max(1, ...stageBreakdown.map((s) => s.count));
    const isSalesRole = roleKey === 'sales_manager' || roleKey === 'cro' || roleKey === 'user';
    const isCadRole = roleKey === 'cad';

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="Dashboard" />
            <PageHeader
                title="Dashboard"
                description={`Real-time operational analytics for ${roleName}.`}
            />

            <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <MetricCard
                    label="My Open Tasks"
                    value={metrics.my_tasks}
                    subtitle="Assigned operational tasks"
                    href="/workflows/tasks"
                />
                {can('crm.view') && (
                    <MetricCard
                        label="Active Leads"
                        value={metrics.leads_count}
                        subtitle={isSalesRole ? `${metrics.conversion_rate ?? 0}% conversion rate` : 'Official 6-stage pipeline'}
                        href="/crm/leads"
                    />
                )}
                {isSalesRole && can('crm.view') && (
                    <MetricCard
                        label="Leads Pipeline Value"
                        value={formatPhp(metrics.leads_pipeline_amount ?? 0)}
                        subtitle="Total requested loan amount"
                        href="/crm/leads"
                    />
                )}
                {can('loan-applications.view') && (
                    <MetricCard
                        label="Active Opportunities"
                        value={metrics.opportunities_count}
                        subtitle={isCadRole ? `${metrics.pending_handoffs ?? 0} pending handoffs` : '8-stage lending workflow'}
                        href="/opportunities"
                    />
                )}
                {isCadRole && can('loan-applications.view') && (
                    <MetricCard
                        label="Opportunities Volume"
                        value={formatPhp(metrics.opportunities_pipeline_amount ?? 0)}
                        subtitle={`${metrics.pending_approvals ?? 0} pending approvals`}
                        href="/opportunities"
                    />
                )}
                {can('insurance.view') && (
                    <MetricCard
                        label="Processing Insurance"
                        value={metrics.insurance_count}
                        subtitle="Awaiting policy confirmation"
                        href="/opportunities?stage=processing_insurance"
                    />
                )}
                {(can('credit-investigations.view') || can('activities.view')) && (
                    <MetricCard
                        label="Scheduled Investigations"
                        value={metrics.scheduled_investigations}
                        subtitle="Asia/Manila calendar"
                        href="/workflows/activities"
                    />
                )}
                <MetricCard
                    label="Unread Notifications"
                    value={metrics.unread_notifications}
                    subtitle="Real-time alerts"
                    href="/notifications"
                />
            </div>

            {stageBreakdown.length > 0 && (
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">
                            {isSalesRole ? 'Leads Pipeline Breakdown' : roleKey === 'investigator' ? 'Investigation Status Breakdown' : 'Opportunities Stage Breakdown'}
                        </CardTitle>
                        <CardDescription>Live record distribution across stages</CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {stageBreakdown.map((item) => {
                            const pct = Math.round((item.count / maxStageCount) * 100);
                            return (
                                <div key={item.key} className="space-y-1.5 rounded-lg border border-border/70 p-3">
                                    <div className="flex items-center justify-between text-xs">
                                        <span className="font-medium text-foreground">{item.label}</span>
                                        <span className="font-semibold tabular-nums">{item.count}</span>
                                    </div>
                                    <div className="h-1.5 w-full overflow-hidden rounded-full bg-muted">
                                        <div className="h-full rounded-full bg-primary transition-all" style={{ width: `${pct}%` }} />
                                    </div>
                                </div>
                            );
                        })}
                    </CardContent>
                </Card>
            )}

            {queueItems.length > 0 && (
                <DataTable
                    title={isSalesRole ? 'Active Leads Queue' : roleKey === 'investigator' ? 'Assigned Investigation Queue' : 'Active Opportunities Queue'}
                    data={queueItems}
                    rowKey={(r) => `${r.code}-${r.id}`}
                    searchPlaceholder="Search code, client, or stage..."
                    searchValue={(r) => `${r.code} ${r.title} ${r.stage} ${r.owner}`}
                    defaultPageSize={10}
                    columns={[
                        {
                            key: 'code',
                            header: 'Reference',
                            sortable: true,
                            sortValue: (r) => r.code,
                            render: (r) => (
                                <Link href={r.href} className="font-mono text-xs font-semibold text-primary hover:underline">
                                    {r.code}
                                </Link>
                            ),
                        },
                        {
                            key: 'title',
                            header: 'Client / Account',
                            sortable: true,
                            sortValue: (r) => r.title,
                            render: (r) => <span className="font-medium">{r.title}</span>,
                        },
                        {
                            key: 'stage',
                            header: 'Stage',
                            sortable: true,
                            sortValue: (r) => r.stage,
                            render: (r) => <Badge variant="outline" className="capitalize">{r.stage.replace(/_/g, ' ')}</Badge>,
                        },
                        {
                            key: 'owner',
                            header: roleKey === 'investigator' ? 'Schedule' : 'Owner',
                            sortable: true,
                            sortValue: (r) => r.owner,
                            render: (r) => <span className="text-xs text-muted-foreground">{r.owner}</span>,
                        },
                        ...(roleKey !== 'investigator'
                            ? [
                                  {
                                      key: 'amount',
                                      header: 'Amount',
                                      align: 'right' as const,
                                      sortable: true,
                                      sortValue: (r: QueueRow) => Number(r.amount ?? 0),
                                      render: (r: QueueRow) => <span className="tabular-nums">{formatPhp(r.amount ?? 0)}</span>,
                                  },
                              ]
                            : []),
                    ] satisfies DataTableColumn<QueueRow>[]}
                    printable
                />
            )}

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between pb-2">
                        <div>
                            <CardTitle className="text-base">My Open Tasks</CardTitle>
                            <CardDescription>Pending and in-progress assignments</CardDescription>
                        </div>
                        <Link href="/workflows/tasks">
                            <Button size="sm" variant="outline">View All</Button>
                        </Link>
                    </CardHeader>
                    <CardContent className="space-y-2 text-xs">
                        {recentTasks.length === 0 ? (
                            <p className="text-muted-foreground">No open tasks assigned to you.</p>
                        ) : (
                            recentTasks.map((task) => (
                                <div key={task.id} className="flex items-center justify-between rounded-md border p-2.5">
                                    <span className="font-medium">{task.title}</span>
                                    <Badge variant="outline" className="capitalize">{task.status.replace(/_/g, ' ')}</Badge>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>

                {(can('credit-investigations.view') || can('activities.view')) && (
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <div>
                                <CardTitle className="text-base">Upcoming Investigation Appointments</CardTitle>
                                <CardDescription>Scheduled field &amp; residence visits</CardDescription>
                            </div>
                            <Link href="/workflows/activities">
                                <Button size="sm" variant="outline">Open Calendar</Button>
                            </Link>
                        </CardHeader>
                        <CardContent className="space-y-2 text-xs">
                            {upcomingAppointments.length === 0 ? (
                                <p className="text-muted-foreground">No upcoming scheduled appointments.</p>
                            ) : (
                                upcomingAppointments.map((appt) => (
                                    <Link
                                        key={appt.id}
                                        href={`/opportunities/${appt.loan_application_id}`}
                                        className="flex items-center justify-between rounded-md border p-2.5 hover:border-primary"
                                    >
                                        <div>
                                            <p className="font-semibold">
                                                {appt.loan_application?.application_no} — {appt.loan_application?.primary_client?.display_name ?? 'Client'}
                                            </p>
                                            <p className="text-muted-foreground">
                                                {String(appt.scheduled_date ?? '').slice(0, 10)} {appt.start_time} • {appt.location}
                                            </p>
                                        </div>
                                        <Badge variant="outline" className="capitalize">{appt.visit_type}</Badge>
                                    </Link>
                                ))
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>
        </PageContainer>
    );
}
