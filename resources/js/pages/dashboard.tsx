import { Head, Link } from '@inertiajs/react';
import { ArrowUpRight, ShieldAlert, ShieldCheck } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { EmptyState, MetricCard, PageHeader } from '@/components/ui/page-header';
import { usePermissions } from '@/hooks/use-permissions';
import { formatDateTimeManila } from '@/lib/format';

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
    };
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

export default function Dashboard({ metrics, recentAudits, recentSecurityEvents }: DashboardProps) {
    const { can } = usePermissions();

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Dashboard"
                    description="FINEX enterprise administration, workflow governance, and security overview."
                />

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
                                {recentAudits.length === 0 ? (
                                    <EmptyState
                                        title="No audit activity visible"
                                        description="Audit logs appear here for authorized roles."
                                    />
                                ) : (
                                    <div className="overflow-x-auto">
                                        <table className="w-full text-left text-sm">
                                            <thead>
                                                <tr className="border-b border-border text-xs uppercase tracking-wide text-muted-foreground">
                                                    <th className="py-2.5 pr-4 font-medium">Action</th>
                                                    <th className="py-2.5 pr-4 font-medium">Actor</th>
                                                    <th className="py-2.5 pr-4 font-medium">Outcome</th>
                                                    <th className="py-2.5 text-right font-medium">Timestamp</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {recentAudits.map((log) => (
                                                    <tr key={log.id} className="border-b border-border/60 last:border-0 hover:bg-muted/40">
                                                        <td className="py-2.5 pr-4 font-mono text-xs">{log.action}</td>
                                                        <td className="py-2.5 pr-4 text-muted-foreground">{log.actor?.name ?? 'System'}</td>
                                                        <td className="py-2.5 pr-4">
                                                            <Badge variant="outline" className="text-[11px]">{log.outcome}</Badge>
                                                        </td>
                                                        <td className="py-2.5 text-right text-xs text-muted-foreground tabular-nums">{formatDateTimeManila(log.created_at)}</td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </CardContent>
                        </Card>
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
