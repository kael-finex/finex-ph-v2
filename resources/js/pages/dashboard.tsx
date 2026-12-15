import { Head } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Administration Dashboard',
        href: dashboard(),
    },
];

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
    const cards = [
        { label: 'Total Users', value: metrics.total_users },
        { label: 'Active Users', value: metrics.active_users },
        { label: 'Suspended Users', value: metrics.suspended_users },
        { label: 'Active Departments', value: metrics.departments_count },
        { label: 'Roles', value: metrics.roles_count },
        { label: 'Permissions', value: metrics.permissions_count },
        { label: 'Unread Notifications', value: metrics.unread_notifications },
        { label: `Queue (${metrics.queue_connection}) Failed`, value: metrics.failed_jobs_count },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Administration Dashboard" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {cards.map((item) => (
                        <Card key={item.label}>
                            <CardHeader className="pb-2">
                                <CardTitle className="text-sm font-medium text-muted-foreground">
                                    {item.label}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <div className="text-2xl font-bold">{item.value}</div>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Recent Administrative Activity</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {recentAudits.length === 0 ? (
                                <p className="text-sm text-muted-foreground">No audit entries visible for your role.</p>
                            ) : (
                                <div className="space-y-3">
                                    {recentAudits.map((log) => (
                                        <div key={log.id} className="flex items-center justify-between border-b pb-2 text-sm last:border-0">
                                            <div>
                                                <div className="font-medium">{log.action}</div>
                                                <div className="text-xs text-muted-foreground">
                                                    {log.actor?.name ?? 'System'} • {log.created_at}
                                                </div>
                                            </div>
                                            <Badge variant="outline">{log.outcome}</Badge>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Recent Security Events</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {recentSecurityEvents.length === 0 ? (
                                <p className="text-sm text-muted-foreground">No security events visible for your role.</p>
                            ) : (
                                <div className="space-y-3">
                                    {recentSecurityEvents.map((ev) => (
                                        <div key={ev.id} className="flex items-center justify-between border-b pb-2 text-sm last:border-0">
                                            <div>
                                                <div className="font-medium">{ev.event_type}</div>
                                                <div className="text-xs text-muted-foreground">
                                                    {ev.user?.email ?? 'Anonymous'} • {ev.created_at}
                                                </div>
                                            </div>
                                            <Badge variant={ev.severity === 'high' ? 'destructive' : 'secondary'}>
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
        </AppLayout>
    );
}
