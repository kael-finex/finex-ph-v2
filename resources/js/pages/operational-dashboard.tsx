import { Head, Link } from '@inertiajs/react';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { MetricCard, PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';

export default function OperationalDashboard({
    roleName,
    metrics,
    recentTasks = [],
    upcomingAppointments = [],
}: {
    roleName: string;
    metrics: {
        my_tasks: number;
        leads_count: number;
        opportunities_count: number;
        insurance_count: number;
        scheduled_investigations: number;
        unread_notifications: number;
    };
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

    return (
        <PageContainer width="full" className="space-y-6 p-6">
            <Head title="Dashboard" />
            <PageHeader
                title="Dashboard"
                description={`Operational workspace for ${roleName}.`}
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
                        subtitle="Official 6-stage pipeline"
                        href="/crm/leads"
                    />
                )}
                {can('loan-applications.view') && (
                    <MetricCard
                        label="Active Opportunities"
                        value={metrics.opportunities_count}
                        subtitle="8-stage lending workflow"
                        href="/opportunities"
                    />
                )}
                {can('insurance.view') && (
                    <MetricCard
                        label="Processing Insurance"
                        value={metrics.insurance_count}
                        subtitle="Awaiting policy confirmation"
                        href="/opportunities?stage=awaiting_insurance"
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
