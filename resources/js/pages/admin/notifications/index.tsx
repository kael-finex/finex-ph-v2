import { Head, router } from '@inertiajs/react';
import { Bell, CheckCheck } from 'lucide-react';
import { useMemo, useState } from 'react';
import { type NotificationFeedItem, NotificationItemIcon } from '@/components/notifications/NotificationBellDropdown';
import { PageContainer } from '@/components/page-container';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type FilterTab = 'all' | 'unread' | 'activity' | 'message' | 'approval';

export default function NotificationsIndex({
    feed = [],
    unreadCount = 0,
}: {
    feed?: NotificationFeedItem[];
    unreadCount: number;
}) {
    const [tab, setTab] = useState<FilterTab>('all');

    const filtered = useMemo(() => {
        if (tab === 'unread') {
            return feed.filter((i) => i.is_unread);
        }
        if (tab === 'activity') {
            return feed.filter((i) => i.category === 'activity' || i.category === 'task');
        }
        if (tab === 'message') {
            return feed.filter((i) => i.category === 'message');
        }
        if (tab === 'approval') {
            return feed.filter((i) => i.category === 'approval');
        }
        return feed;
    }, [feed, tab]);

    return (
        <PageContainer width="standard" className="space-y-4 p-4 md:p-6">
            <Head title="Notifications" />

            <Card>
                <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-3 border-b border-border pb-4">
                    <div className="flex items-center gap-2.5">
                        <CardTitle className="text-lg">Notifications</CardTitle>
                        {unreadCount > 0 && (
                            <span className="rounded-full bg-primary/12 px-2.5 py-0.5 text-xs font-semibold text-primary tabular-nums">
                                {unreadCount} unread
                            </span>
                        )}
                    </div>
                    {unreadCount > 0 && (
                        <Button
                            size="sm"
                            variant="outline"
                            className="gap-1.5"
                            onClick={() => router.post('/notifications/read-all', {}, { preserveScroll: true })}
                        >
                            <CheckCheck className="size-4" />
                            Mark All Read
                        </Button>
                    )}
                </CardHeader>

                <div className="flex flex-wrap items-center gap-1.5 border-b border-border bg-muted/20 px-6 py-2.5">
                    {(
                        [
                            ['all', 'All'],
                            ['unread', 'Unread'],
                            ['activity', 'Activities'],
                            ['message', 'Messages'],
                            ['approval', 'Approvals'],
                        ] as Array<[FilterTab, string]>
                    ).map(([key, label]) => (
                        <button
                            key={key}
                            type="button"
                            onClick={() => setTab(key)}
                            className={`rounded-full px-3 py-1 text-xs font-medium transition ${
                                tab === key
                                    ? 'bg-primary text-primary-foreground'
                                    : 'bg-muted text-muted-foreground hover:bg-muted/80 hover:text-foreground'
                            }`}
                        >
                            {label}
                        </button>
                    ))}
                </div>

                <CardContent className="space-y-1 p-3">
                    {filtered.length === 0 ? (
                        <div className="flex flex-col items-center justify-center gap-2 py-12 text-center">
                            <span className="flex size-10 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                <Bell className="size-5" />
                            </span>
                            <p className="text-sm text-muted-foreground">
                                No notifications in this view for your role.
                            </p>
                        </div>
                    ) : (
                        filtered.map((item) => (
                            <button
                                key={item.id}
                                type="button"
                                onClick={() => router.visit(item.href)}
                                className={`group flex w-full items-start gap-3.5 rounded-xl px-4 py-3 text-left transition ${
                                    item.is_unread ? 'bg-primary/[0.06] hover:bg-primary/[0.11]' : 'hover:bg-muted/60'
                                }`}
                            >
                                <NotificationItemIcon category={item.category} badge={item.badge} />
                                <div className="min-w-0 flex-1">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="truncate text-sm font-semibold text-foreground group-hover:text-primary">
                                            {item.title}
                                        </span>
                                        {item.badge && (
                                            <span className="shrink-0 rounded-md bg-muted/80 px-2 py-0.5 text-[10px] font-medium text-muted-foreground">
                                                {item.badge}
                                            </span>
                                        )}
                                    </div>
                                    {item.body && (
                                        <p className="mt-0.5 text-xs text-muted-foreground">{item.body}</p>
                                    )}
                                    <p className="mt-1 text-[11px] text-muted-foreground">
                                        <span className={item.is_unread ? 'font-semibold text-primary' : 'font-medium'}>
                                            {item.time_ago}
                                        </span>
                                        {item.actor_name ? ` · ${item.actor_name}` : ''}
                                    </p>
                                </div>
                                {item.is_unread && (
                                    <span className="mt-2.5 size-2.5 shrink-0 rounded-full bg-primary" />
                                )}
                            </button>
                        ))
                    )}
                </CardContent>
            </Card>
        </PageContainer>
    );
}
