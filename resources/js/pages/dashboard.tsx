import { Head, Link } from '@inertiajs/react';
import { ArrowUpRight, ShieldAlert, ShieldCheck } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DataTable, type DataTableColumn } from '@/components/ui/data-table';
import { EmptyState, MetricCard, PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { formatDateTimeManila, formatPhp } from '@/lib/format';

interface DashboardProps {
    metrics: {
        total_users: number;
        active_users: number;
        suspended_users: number;
        departments_count: number;
        roles_count: number;
        permissions_count: number;
        unread_notifications: number;
        queue_connection: string;
        failed_jobs_count: number;
        leads_total?: number;
        applications_total?: number;
        pipeline_volume?: string;
        active_loans?: number;
        documents_total?: number;
    };
    leadsByStage?: Record<string, number>;
    opportunitiesByStage?: Record<string, number>;
    recentAudits: Array<{
        id: number;
        event_uuid: string;
        action: string;
        resource_type: string;
        outcome: string;
        created_at: string;
        actor?: { name: string; email: string } | null;
    }>;
    recentSecurityEvents: Array<{
        id: number;
        event_uuid: string;
        event_type: string;
        severity: string;
        outcome: string;
        created_at: string;
        user?: { name: string; email: string } | null;
    }>;
}

export default function Dashboard({
    metrics,
    leadsByStage = {},
    opportunitiesByStage = {},
    recentAudits,
    recentSecurityEvents,
}: DashboardProps) {
    const { can } = usePermissions();
    const totalPipelineCount = Object.values(leadsByStage).reduce((acc, n) => acc + Number(n || 0), 0);
    const totalOppCount = Object.values(opportunitiesByStage).reduce((acc, n) => acc + Number(n || 0), 0);

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Dashboard"
                    description="FINEX enterprise administration, workflow governance, and security overview."
                />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <MetricCard
                        label="Active Leads"
                        value={metrics.leads_total ?? 0}
                        subtitle={`${totalPipelineCount} total in CRM`}
                        href="/crm/leads"
                    />
                    <MetricCard
                        label="Active Opportunities"
                        value={metrics.applications_total ?? 0}
                        subtitle={`${totalOppCount} total applications`}
                        href="/opportunities"
                    />
                    <MetricCard
                        label="Pipeline Volume"
                        value={formatPhp(metrics.pipeline_volume ?? 0)}
                        subtitle={`${metrics.active_loans ?? 0} active loan accounts`}
                        href="/reports"
                    />
                    <MetricCard
                        label="Documents Stored"
                        value={metrics.documents_total ?? 0}
                        subtitle="Private S3 / MinIO repository"
                        href="/workflows/documents"
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-12">
                    <div className="flex flex-col gap-6 lg:col-span-8">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <MetricCard
                                label="Total Users"
                                value={metrics.total_users}
                                subtitle={`${metrics.active_users} active • ${metrics.suspended_users} suspended`}
                                href={can('users.view') ? '/admin/users' : undefined}
                            />
                            <MetricCard
                                label="Active Departments"
                                value={metrics.departments_count}
                                subtitle={`${metrics.roles_count} roles • ${metrics.permissions_count} permissions`}
                                href={can('departments.view') ? '/admin/departments' : undefined}
                            />
                            <MetricCard
                                label="Unread Notifications"
                                value={metrics.unread_notifications}
                                subtitle={`Queue (${metrics.queue_connection}) • ${metrics.failed_jobs_count} failed`}
                                href="/notifications"
                            />
                            <Card className="flex flex-col justify-between rounded-xl border-0 bg-primary p-5 text-primary-foreground shadow-none">
                                <div>
                                    <div className="text-base font-semibold">Workflow & Kanban</div>
                                    <p className="mt-1 text-xs text-primary-foreground/85">
                                        Open operational boards, tasks, and approvals.
                                    </p>
                                </div>
                                <div className="mt-4">
                                    <Button asChild variant="secondary" size="sm" className="rounded-full bg-white text-primary hover:bg-white/90">
                                        <Link href={can('workflow-instances.view') ? '/workflows/instances' : '/notifications'}>
                                            Open Workspace
                                        </Link>
                                    </Button>
                                </div>
                            </Card>
                        </div>

                        {recentAudits.length === 0 ? (
                            <Card className="rounded-xl border border-border bg-card shadow-none">
                                <CardHeader className="flex flex-row items-center justify-between pb-3">
                                    <CardTitle className="text-base font-semibold">Recent Administrative Activity</CardTitle>
                                    {can('audit-logs.view') && (
                                        <Link href="/admin/audit-logs" className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:text-primary-hover">
                                            Open all <ArrowUpRight className="size-3.5" />
                                        </Link>
                                    )}
                                </CardHeader>
                                <CardContent>
                                    <EmptyState
                                        title="No audit activity visible"
                                        description="Audit logs appear here for authorized roles."
                                    />
                                </CardContent>
                            </Card>
                        ) : (
                            <DataTable
                                title="Recent Administrative Activity"
                                data={recentAudits}
                                rowKey={(log) => log.id}
                                searchPlaceholder="Search action, actor, or outcome..."
                                searchValue={(log) => `${log.action} ${log.actor?.name ?? 'System'} ${log.outcome}`}
                                defaultPageSize={10}
                                toolbarExtra={
                                    can('audit-logs.view') ? (
                                        <Link href="/admin/audit-logs" className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:text-primary-hover">
                                            Open all <ArrowUpRight className="size-3.5" />
                                        </Link>
                                    ) : undefined
                                }
                                columns={[
                                    {
                                        key: 'action',
                                        header: 'Action',
                                        sortable: true,
                                        sortValue: (log) => log.action,
                                        render: (log) => <span className="font-mono text-xs">{log.action}</span>,
                                    },
                                    {
                                        key: 'actor',
                                        header: 'Actor',
                                        sortable: true,
                                        sortValue: (log) => log.actor?.name ?? 'System',
                                        render: (log) => <span className="text-muted-foreground">{log.actor?.name ?? 'System'}</span>,
                                    },
                                    {
                                        key: 'outcome',
                                        header: 'Outcome',
                                        sortable: true,
                                        sortValue: (log) => log.outcome,
                                        render: (log) => <Badge variant="outline" className="text-[11px]">{log.outcome}</Badge>,
                                    },
                                    {
                                        key: 'created_at',
                                        header: 'Timestamp',
                                        align: 'right',
                                        sortable: true,
                                        sortValue: (log) => log.created_at,
                                        render: (log) => (
                                            <span className="text-xs text-muted-foreground tabular-nums">
                                                {formatDateTimeManila(log.created_at)}
                                            </span>
                                        ),
                                    },
                                ] satisfies DataTableColumn<DashboardProps['recentAudits'][number]>[]}
                                printable
                            />
                        )}
                    </div>

                    <div className="flex flex-col gap-6 lg:col-span-4">
                        <Card className="rounded-xl border border-border bg-card shadow-none">
                            <CardHeader className="flex flex-row items-center justify-between pb-3">
                                <CardTitle className="flex items-center gap-2 text-base font-semibold">
                                    <ShieldCheck className="size-4 text-primary" />
                                    System & RBAC Summary
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3 text-sm">
                                <div className="flex items-center justify-between border-b border-border/60 pb-2">
                                    <span className="text-muted-foreground">Active Users</span>
                                    <span className="font-semibold tabular-nums">{metrics.active_users}</span>
                                </div>
                                <div className="flex items-center justify-between border-b border-border/60 pb-2">
                                    <span className="text-muted-foreground">Suspended Users</span>
                                    <span className="font-semibold tabular-nums">{metrics.suspended_users}</span>
                                </div>
                                <div className="flex items-center justify-between border-b border-border/60 pb-2">
                                    <span className="text-muted-foreground">Configured Roles</span>
                                    <span className="font-semibold tabular-nums">{metrics.roles_count}</span>
                                </div>
                                <div className="flex items-center justify-between border-b border-border/60 pb-2">
                                    <span className="text-muted-foreground">Permissions</span>
                                    <span className="font-semibold tabular-nums">{metrics.permissions_count}</span>
                                </div>
                                <div className="flex items-center justify-between">
                                    <span className="text-muted-foreground">Queue Driver</span>
                                    <Badge variant="secondary">{metrics.queue_connection}</Badge>
                                </div>
                            </CardContent>
                        </Card>

                        <Card className="rounded-xl border border-border bg-card shadow-none">
                            <CardHeader className="flex flex-row items-center justify-between pb-3">
                                <CardTitle className="flex items-center gap-2 text-base font-semibold">
                                    <ShieldAlert className="size-4 text-warning" />
                                    Recent Security Events
                                </CardTitle>
                                {can('security-events.view') && (
                                    <Link href="/admin/security-events" className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:text-primary-hover">
                                        View <ArrowUpRight className="size-3.5" />
                                    </Link>
                                )}
                            </CardHeader>
                            <CardContent>
                                {recentSecurityEvents.length === 0 ? (
                                    <EmptyState
                                        title="No security events"
                                        description="Security events appear here for authorized roles."
                                    />
                                ) : (
                                    <div className="space-y-3">
                                        {recentSecurityEvents.map((ev) => (
                                            <div key={ev.id} className="flex items-start justify-between gap-2 border-b border-border/60 pb-2.5 text-sm last:border-0">
                                                <div className="min-w-0">
                                                    <div className="truncate font-mono text-xs font-medium">{ev.event_type}</div>
                                                    <div className="truncate text-xs text-muted-foreground">{ev.user?.email ?? 'Anonymous'}</div>
                                                </div>
                                                <Badge variant={ev.severity === 'high' ? 'destructive' : 'secondary'} className="shrink-0 text-[10px]">
                                                    {ev.severity}
                                                </Badge>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}
