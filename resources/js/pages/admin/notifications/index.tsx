import { Head, router } from '@inertiajs/react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';

export default function NotificationsIndex({
    notifications,
    unreadCount,
}: {
    notifications: { data: Array<{ id: string; data: { title?: string; category?: string; severity?: string }; read_at: string | null; created_at: string }> };
    unreadCount: number;
}) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Notifications', href: '/notifications' }]}>
            <Head title="Notifications" />
            <div className="p-4 md:p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Notifications ({unreadCount} unread)</CardTitle>
                        {unreadCount > 0 && (
                            <Button size="sm" variant="outline" onClick={() => router.post('/notifications/read-all')}>
                                Mark All Read
                            </Button>
                        )}
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {notifications.data.length === 0 ? (
                            <p className="text-sm text-muted-foreground">No notifications.</p>
                        ) : (
                            notifications.data.map((n) => (
                                <div key={n.id} className="flex items-center justify-between border-b pb-2 last:border-0">
                                    <div>
                                        <div className="font-medium">{n.data.title ?? 'System Notification'}</div>
                                        <div className="text-xs text-muted-foreground">{n.created_at}</div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        {n.read_at ? (
                                            <Badge variant="outline">Read</Badge>
                                        ) : (
                                            <Button size="sm" variant="ghost" onClick={() => router.post(`/notifications/${n.id}/read`)}>
                                                Mark Read
                                            </Button>
                                        )}
                                    </div>
                                </div>
                            ))
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
