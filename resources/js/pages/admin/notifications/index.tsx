import { Head, router } from '@inertiajs/react';
import { Activity, Bell, CheckCheck, CheckCircle2, ClipboardList, MessageSquare } from 'lucide-react';
import { useMemo, useState } from 'react';
import type { NotificationFeedItem } from '@/components/notifications/NotificationBellDropdown';
import { PageContainer } from '@/components/page-container';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

type FilterTab = 'all' | 'unread' | 'activity' | 'message' | 'approval';

function FeedIcon({ category }: { category: NotificationFeedItem['category'] }) {
    switch (category) {
        case 'message':
            return <MessageSquare className="size-4 text-violet-600 dark:text-violet-400" />;
        case 'approval':
            return <CheckCircle2 className="size-4 text-emerald-600 dark:text-emerald-400" />;
        case 'task':
            return <ClipboardList className="size-4 text-amber-600 dark:text-amber-400" />;
        case 'system':
            return <Bell className="size-4 text-primary" />;
        default:
            return <Activity className="size-4 text-sky-600 dark:text-sky-400" />;
    }
}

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
                    <div className="flex items-center gap-2">
                        <CardTitle>Notifications</CardTitle>
                        <Badge variant="secondary" className="tabular-nums">
                            {unreadCount} unread
                        </Badge>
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

                <CardContent className="divide-y divide-border p-0">
                    {filtered.length === 0 ? (
                        <p className="px-6 py-10 text-center text-sm text-muted-foreground">
                            No notifications in this view for your role.
                        </p>
                    ) : (
                        filtered.map((item) => (
                            <button
                                key={item.id}
                                type="button"
                                onClick={() => router.visit(item.href)}
                                className={`flex w-full items-start gap-3 px-6 py-3.5 text-left transition hover:bg-muted/40 ${
                                    item.is_unread ? 'bg-primary/5' : ''
                                }`}
                            >
                                <span className="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-full bg-muted">
                                    <FeedIcon category={item.category} />
                                </span>
                                <div className="min-w-0 flex-1">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="truncate text-sm font-medium text-foreground">
                                            {item.title}
                                        </span>
                                        {item.badge && (
                                            <Badge variant="outline" className="shrink-0 text-[10px]">
                                                {item.badge}
                                            </Badge>
                                        )}
                                    </div>
                                    {item.body && (
                                        <p className="mt-0.5 text-xs text-muted-foreground">{item.body}</p>
                                    )}
                                    <p className="mt-1 text-[11px] text-muted-foreground">
                                        <span className="font-medium text-primary">{item.time_ago}</span>
                                        {item.actor_name ? ` • ${item.actor_name}` : ''}
                                    </p>
                                </div>
                                {item.is_unread && (
                                    <span className="mt-2 size-2 shrink-0 rounded-full bg-primary" />
                                )}
                            </button>
                        ))
                    )}
                </CardContent>
            </Card>
        </PageContainer>
    );
}
