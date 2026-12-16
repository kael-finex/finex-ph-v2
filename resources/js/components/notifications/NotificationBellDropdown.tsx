import { Link, router, usePage } from '@inertiajs/react';
import {
    Activity,
    Bell,
    CheckCheck,
    CheckCircle2,
    ClipboardList,
    Loader2,
    MessageSquare,
    RefreshCw,
} from 'lucide-react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

export interface NotificationFeedItem {
    id: string;
    notification_id?: string | null;
    category: 'system' | 'activity' | 'message' | 'approval' | 'task';
    title: string;
    body: string;
    actor_name?: string | null;
    href: string;
    is_unread: boolean;
    created_at: string;
    time_ago: string;
    badge?: string | null;
}

type FilterTab = 'all' | 'unread' | 'activity' | 'message' | 'approval';

function getCsrfToken(): string {
    if (typeof document === 'undefined') {
        return '';
    }
    const meta = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (meta) {
        return meta;
    }
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

function CategoryIcon({ category }: { category: NotificationFeedItem['category'] }) {
    switch (category) {
        case 'message':
            return (
                <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-violet-500/15 text-violet-600 dark:text-violet-400">
                    <MessageSquare className="size-4" />
                </span>
            );
        case 'approval':
            return (
                <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-400">
                    <CheckCircle2 className="size-4" />
                </span>
            );
        case 'task':
            return (
                <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400">
                    <ClipboardList className="size-4" />
                </span>
            );
        case 'system':
            return (
                <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/15 text-primary">
                    <Bell className="size-4" />
                </span>
            );
        default:
            return (
                <span className="flex size-9 shrink-0 items-center justify-center rounded-full bg-sky-500/15 text-sky-600 dark:text-sky-400">
                    <Activity className="size-4" />
                </span>
            );
    }
}

export function NotificationBellDropdown({ initialUnreadCount = 0 }: { initialUnreadCount?: number }) {
    const { auth } = usePage<{ auth?: { user?: { id?: number } } }>().props;
    const userId = auth?.user?.id ?? null;
    const [open, setOpen] = useState(false);
    const [loading, setLoading] = useState(false);
    const [items, setItems] = useState<NotificationFeedItem[]>([]);
    const [unreadCount, setUnreadCount] = useState(initialUnreadCount);
    const [tab, setTab] = useState<FilterTab>('all');
    const containerRef = useRef<HTMLDivElement | null>(null);

    useEffect(() => {
        setUnreadCount(initialUnreadCount);
    }, [initialUnreadCount]);

    const fetchFeed = useCallback(async () => {
        setLoading(true);
        try {
            const res = await fetch('/notifications/feed', {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            if (res.ok) {
                const data = await res.json();
                setItems(Array.isArray(data.items) ? data.items : []);
                if (typeof data.unread_count === 'number') {
                    setUnreadCount(data.unread_count);
                }
            }
        } finally {
            setLoading(false);
        }
    }, []);

    useEffect(() => {
        if (open) {
            void fetchFeed();
        }
    }, [open, fetchFeed]);

    useEffect(() => {
        if (!userId || typeof window === 'undefined') {
            return;
        }
        const echo = (window as unknown as { Echo?: any }).Echo;
        if (!echo) {
            return;
        }
        const channelName = `users.${userId}`;
        const channel = echo.private(channelName);
        const handler = () => {
            void fetchFeed();
        };
        channel.listen('.notification.feed.updated', handler);
        channel.listen('.workflow.synchronized', handler);

        return () => {
            channel.stopListening('.notification.feed.updated');
            channel.stopListening('.workflow.synchronized');
        };
    }, [userId, fetchFeed]);

    useEffect(() => {
        if (!open) {
            return;
        }
        const handleOutside = (e: MouseEvent) => {
            if (containerRef.current && !containerRef.current.contains(e.target as Node)) {
                setOpen(false);
            }
        };
        const handleEscape = (e: KeyboardEvent) => {
            if (e.key === 'Escape') {
                setOpen(false);
            }
        };
        document.addEventListener('mousedown', handleOutside);
        document.addEventListener('keydown', handleEscape);
        return () => {
            document.removeEventListener('mousedown', handleOutside);
            document.removeEventListener('keydown', handleEscape);
        };
    }, [open]);

    const filteredItems = useMemo(() => {
        if (tab === 'unread') {
            return items.filter((i) => i.is_unread);
        }
        if (tab === 'activity') {
            return items.filter((i) => i.category === 'activity' || i.category === 'task');
        }
        if (tab === 'message') {
            return items.filter((i) => i.category === 'message');
        }
        if (tab === 'approval') {
            return items.filter((i) => i.category === 'approval');
        }
        return items;
    }, [items, tab]);

    const handleMarkAllRead = async () => {
        const res = await fetch('/notifications/read-all', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            credentials: 'same-origin',
        });
        if (res.ok) {
            setUnreadCount(0);
            setItems((prev) => prev.map((item) => ({ ...item, is_unread: false })));
        }
    };

    const handleItemClick = async (item: NotificationFeedItem) => {
        if (item.is_unread) {
            setItems((prev) => prev.map((entry) => (entry.id === item.id ? { ...entry, is_unread: false } : entry)));
            setUnreadCount((prev) => Math.max(0, prev - 1));
            const endpoint = item.notification_id ? `/notifications/${item.notification_id}/read` : '/notifications/items/read';
            const payload = item.notification_id ? {} : { item_key: item.id };
            void fetch(endpoint, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify(payload),
                credentials: 'same-origin',
            });
        }
        setOpen(false);
        router.visit(item.href);
    };

    return (
        <div ref={containerRef} className="relative">
            <button
                type="button"
                data-testid="notifications-bell-btn"
                aria-label="Notifications"
                aria-expanded={open}
                onClick={() => setOpen((prev) => !prev)}
                className="relative inline-flex size-9 items-center justify-center rounded-lg text-muted-foreground transition hover:bg-muted hover:text-foreground"
            >
                <Bell className="size-4" />
                {unreadCount > 0 && (
                    <span
                        data-testid="notifications-unread-badge"
                        className="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-semibold text-primary-foreground tabular-nums"
                    >
                        {unreadCount > 99 ? '99+' : unreadCount}
                    </span>
                )}
            </button>

            {open && (
                <div
                    role="dialog"
                    aria-label="Notifications"
                    data-testid="notifications-dropdown"
                    className="fixed inset-x-3 top-16 z-50 flex max-h-[82dvh] flex-col overflow-hidden rounded-xl border border-border bg-card text-card-foreground shadow-2xl sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:mt-2 sm:w-[420px]"
                >
                    {/* Header */}
                    <div className="flex items-center justify-between gap-2 border-b border-border px-4 py-3">
                        <div className="flex items-center gap-2">
                            <h2 className="text-base font-semibold tracking-tight">Notifications</h2>
                            {unreadCount > 0 && (
                                <Badge variant="secondary" className="text-[11px] tabular-nums">
                                    {unreadCount} new
                                </Badge>
                            )}
                        </div>
                        <div className="flex items-center gap-1">
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className="h-7 gap-1 px-2 text-xs text-primary hover:text-primary"
                                onClick={handleMarkAllRead}
                                disabled={unreadCount === 0}
                            >
                                <CheckCheck className="size-3.5" />
                                Mark all read
                            </Button>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                aria-label="Refresh notifications"
                                className="size-7"
                                onClick={() => void fetchFeed()}
                                disabled={loading}
                            >
                                <RefreshCw className={`size-3.5 ${loading ? 'animate-spin' : ''}`} />
                            </Button>
                        </div>
                    </div>

                    {/* Facebook-style filter pills */}
                    <div className="flex items-center gap-1.5 overflow-x-auto border-b border-border bg-muted/20 px-3 py-2">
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
                                className={`shrink-0 rounded-full px-3 py-1 text-xs font-medium transition ${
                                    tab === key
                                        ? 'bg-primary text-primary-foreground shadow-xs'
                                        : 'bg-muted text-muted-foreground hover:bg-muted/80 hover:text-foreground'
                                }`}
                            >
                                {label}
                            </button>
                        ))}
                    </div>

                    {/* Feed */}
                    <div className="flex-1 divide-y divide-border/60 overflow-y-auto">
                        {loading && items.length === 0 ? (
                            <div className="flex items-center justify-center gap-2 py-12 text-xs text-muted-foreground">
                                <Loader2 className="size-4 animate-spin" />
                                Loading notifications...
                            </div>
                        ) : filteredItems.length === 0 ? (
                            <div className="px-4 py-12 text-center text-xs text-muted-foreground">
                                No notifications in this view for your role.
                            </div>
                        ) : (
                            filteredItems.map((item) => (
                                <button
                                    key={item.id}
                                    type="button"
                                    onClick={() => void handleItemClick(item)}
                                    className={`flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-muted/50 ${
                                        item.is_unread ? 'bg-primary/5' : ''
                                    }`}
                                >
                                    <CategoryIcon category={item.category} />
                                    <div className="min-w-0 flex-1">
                                        <div className="flex items-center justify-between gap-2">
                                            <p className="truncate text-xs font-semibold text-foreground">
                                                {item.title}
                                            </p>
                                            {item.badge && (
                                                <Badge variant="outline" className="shrink-0 text-[10px]">
                                                    {item.badge}
                                                </Badge>
                                            )}
                                        </div>
                                        {item.body && (
                                            <p className="mt-0.5 line-clamp-2 text-xs text-muted-foreground">
                                                {item.body}
                                            </p>
                                        )}
                                        <div className="mt-1 flex items-center gap-2 text-[11px] text-muted-foreground">
                                            <span className="font-medium text-primary">{item.time_ago}</span>
                                            {item.actor_name && (
                                                <>
                                                    <span>•</span>
                                                    <span className="truncate">{item.actor_name}</span>
                                                </>
                                            )}
                                        </div>
                                    </div>
                                    {item.is_unread && (
                                        <span
                                            aria-label="Unread"
                                            className="mt-2 size-2 shrink-0 rounded-full bg-primary"
                                        />
                                    )}
                                </button>
                            ))
                        )}
                    </div>

                    {/* Footer */}
                    <div className="border-t border-border bg-muted/20 px-4 py-2 text-center">
                        <Link
                            href="/notifications"
                            onClick={() => setOpen(false)}
                            className="text-xs font-medium text-primary hover:underline"
                        >
                            See all notifications
                        </Link>
                    </div>
                </div>
            )}
        </div>
    );
}
