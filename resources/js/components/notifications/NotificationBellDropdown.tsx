import { Link, router, usePage } from '@inertiajs/react';
import { echo, echoIsConfigured } from '@laravel/echo-react';
import {
    Activity,
    Banknote,
    Bell,
    Briefcase,
    CheckCheck,
    CheckCircle2,
    ClipboardList,
    FileText,
    GitBranch,
    Landmark,
    Loader2,
    MessageSquare,
    RefreshCw,
    SearchCheck,
    ShieldAlert,
    ShieldCheck,
} from 'lucide-react';
import { useCallback, useEffect, useMemo, useRef, useState } from 'react';
import { toast } from 'sonner';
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

export function NotificationItemIcon({
    category,
    badge,
}: {
    category: NotificationFeedItem['category'];
    badge?: string | null;
}) {
    const b = (badge ?? '').toLowerCase();

    if (b === 'opportunity') {
        return (
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-emerald-500/12 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400">
                <GitBranch className="size-[18px]" />
            </span>
        );
    }
    if (b === 'lead') {
        return (
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-sky-500/12 text-sky-600 dark:bg-sky-500/20 dark:text-sky-400">
                <Briefcase className="size-[18px]" />
            </span>
        );
    }
    if (b === 'accounting' || b === 'receivable' || b === 'payable') {
        return (
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-indigo-500/12 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-400">
                <Landmark className="size-[18px]" />
            </span>
        );
    }
    if (b === 'investigation') {
        return (
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-teal-500/12 text-teal-600 dark:bg-teal-500/20 dark:text-teal-400">
                <SearchCheck className="size-[18px]" />
            </span>
        );
    }
    if (b === 'contract' || b === 'document') {
        return (
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-blue-500/12 text-blue-600 dark:bg-blue-500/20 dark:text-blue-400">
                <FileText className="size-[18px]" />
            </span>
        );
    }
    if (b === 'insurance') {
        return (
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-emerald-500/12 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400">
                <ShieldCheck className="size-[18px]" />
            </span>
        );
    }
    if (b === 'disbursement') {
        return (
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-emerald-500/12 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400">
                <Banknote className="size-[18px]" />
            </span>
        );
    }
    if (b === 'security') {
        return (
            <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-rose-500/12 text-rose-600 dark:bg-rose-500/20 dark:text-rose-400">
                <ShieldAlert className="size-[18px]" />
            </span>
        );
    }

    switch (category) {
        case 'message':
            return (
                <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-violet-500/12 text-violet-600 dark:bg-violet-500/20 dark:text-violet-400">
                    <MessageSquare className="size-[18px]" />
                </span>
            );
        case 'approval':
            return (
                <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-emerald-500/12 text-emerald-600 dark:bg-emerald-500/20 dark:text-emerald-400">
                    <CheckCircle2 className="size-[18px]" />
                </span>
            );
        case 'task':
            return (
                <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-amber-500/12 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400">
                    <ClipboardList className="size-[18px]" />
                </span>
            );
        case 'system':
            return (
                <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/12 text-primary">
                    <Bell className="size-[18px]" />
                </span>
            );
        default:
            return (
                <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-sky-500/12 text-sky-600 dark:bg-sky-500/20 dark:text-sky-400">
                    <Activity className="size-[18px]" />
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
    const [desktopPermission, setDesktopPermission] = useState<NotificationPermission | 'unsupported'>('default');
    const containerRef = useRef<HTMLDivElement | null>(null);
    const knownNotificationIdsRef = useRef<Set<string>>(new Set());
    const notificationBaselineReadyRef = useRef(false);

    useEffect(() => {
        setUnreadCount(initialUnreadCount);
    }, [initialUnreadCount]);

    useEffect(() => {
        setDesktopPermission(typeof window !== 'undefined' && 'Notification' in window ? Notification.permission : 'unsupported');
    }, []);

    const requestDesktopPermission = useCallback(async () => {
        if (typeof window === 'undefined' || !('Notification' in window)) {
            setDesktopPermission('unsupported');
            return;
        }
        if (Notification.permission === 'default') {
            setDesktopPermission(await Notification.requestPermission());
        } else {
            setDesktopPermission(Notification.permission);
        }
    }, []);

    const fetchFeed = useCallback(async (announceNew = false) => {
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
                const nextItems: NotificationFeedItem[] = Array.isArray(data.items) ? data.items : [];
                if (!notificationBaselineReadyRef.current) {
                    nextItems.forEach((item) => knownNotificationIdsRef.current.add(item.id));
                    notificationBaselineReadyRef.current = true;
                } else if (announceNew) {
                    const newUnreadItems = nextItems.filter(
                        (item) => item.is_unread && !knownNotificationIdsRef.current.has(item.id),
                    );
                    newUnreadItems.slice(0, 3).forEach((item) => {
                        toast(item.title, {
                            description: item.body || 'You have a new notification.',
                            duration: 7000,
                            action: item.href
                                ? {
                                      label: 'View',
                                      onClick: () => router.visit(item.href),
                                  }
                                : undefined,
                        });
                        if (typeof window !== 'undefined' && 'Notification' in window && Notification.permission === 'granted') {
                            const desktopNotification = new Notification(item.title, {
                                body: item.body || 'You have a new FINEX notification.',
                                icon: '/images/branding/finex-logo-icon.webp',
                                tag: `finex-notification-${item.id}`,
                            });
                            desktopNotification.onclick = () => {
                                window.focus();
                                desktopNotification.close();
                                if (item.href) {
                                    router.visit(item.href);
                                }
                            };
                        }
                    });
                }
                nextItems.forEach((item) => knownNotificationIdsRef.current.add(item.id));
                setItems(nextItems);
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
        if (!echoIsConfigured()) {
            return;
        }
        let client: ReturnType<typeof echo>;
        try {
            client = echo();
        } catch {
            return;
        }
        const channelName = `users.${userId}`;
        const channel = client.private(channelName);
        // Seed the known set quietly so existing unread records do not pop up
        // when a page is first opened. Later events announce only new records.
        void fetchFeed();
        const handler = () => {
            void fetchFeed(true);
        };
        channel.listen('.notification.feed.updated', handler);
        channel.listen('.workflow.synchronized', handler);

        return () => {
            channel.stopListening('.notification.feed.updated');
            channel.stopListening('.workflow.synchronized');
            client.leave(channelName);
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

    const unreadItems = useMemo(() => filteredItems.filter((i) => i.is_unread), [filteredItems]);
    const earlierItems = useMemo(() => filteredItems.filter((i) => !i.is_unread), [filteredItems]);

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

    const renderRow = (item: NotificationFeedItem) => (
        <button
            key={item.id}
            type="button"
            onClick={() => void handleItemClick(item)}
            className={`group flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left transition ${
                item.is_unread ? 'bg-primary/[0.06] hover:bg-primary/[0.11]' : 'hover:bg-muted/60'
            }`}
        >
            <NotificationItemIcon category={item.category} badge={item.badge} />
            <div className="min-w-0 flex-1">
                <div className="flex items-start justify-between gap-2">
                    <p className="line-clamp-1 text-[13px] font-semibold leading-snug text-foreground group-hover:text-primary">
                        {item.title}
                    </p>
                    {item.badge && (
                        <span className="shrink-0 rounded-md bg-muted/80 px-1.5 py-0.5 text-[10px] font-medium text-muted-foreground">
                            {item.badge}
                        </span>
                    )}
                </div>
                {item.body && (
                    <p className="mt-0.5 line-clamp-2 text-xs leading-relaxed text-muted-foreground">
                        {item.body}
                    </p>
                )}
                <div className="mt-1 flex items-center gap-1.5 text-[11px] text-muted-foreground">
                    <span className={item.is_unread ? 'font-semibold text-primary' : 'font-medium'}>
                        {item.time_ago}
                    </span>
                    {item.actor_name && (
                        <>
                            <span>·</span>
                            <span className="truncate">{item.actor_name}</span>
                        </>
                    )}
                </div>
            </div>
            {item.is_unread && (
                <span
                    aria-label="Unread"
                    className="mt-2.5 size-2.5 shrink-0 rounded-full bg-primary shadow-xs"
                />
            )}
        </button>
    );

    return (
        <div ref={containerRef} className="relative">
            {desktopPermission === 'default' && (
                <div
                    role="alert"
                    className="absolute top-full right-0 z-50 mt-2 flex w-[min(21rem,calc(100vw-2rem))] items-center gap-3 rounded-xl border border-primary/20 bg-card p-3 text-xs text-foreground shadow-xl"
                >
                    <Bell className="size-4 shrink-0 text-primary" />
                    <span className="flex-1">Enable browser notifications to receive desktop alerts.</span>
                    <Button
                        type="button"
                        size="sm"
                        className="h-7 shrink-0 rounded-lg px-2 text-[11px]"
                        onClick={() => void requestDesktopPermission()}
                    >
                        Allow
                    </Button>
                </div>
            )}
            {desktopPermission === 'denied' && (
                <div
                    role="alert"
                    className="absolute top-full right-0 z-50 mt-2 w-[min(24rem,calc(100vw-2rem))] rounded-xl border border-amber-500/30 bg-card p-3 text-xs text-foreground shadow-xl"
                >
                    Desktop notifications are blocked. Use the browser site settings for finex.test and set Notifications to Allow.
                </div>
            )}
            <button
                type="button"
                data-testid="notifications-bell-btn"
                aria-label="Notifications"
                aria-expanded={open}
                onClick={() => {
                    setOpen((prev) => !prev);
                    if (desktopPermission === 'default') {
                        void requestDesktopPermission();
                    }
                }}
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
                    className="fixed inset-x-3 top-16 z-50 flex max-h-[82dvh] flex-col overflow-hidden rounded-2xl border border-border/80 bg-card text-card-foreground shadow-2xl ring-1 ring-black/5 sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:mt-2 sm:w-[430px] dark:ring-white/10"
                >
                    {/* Header */}
                    <div className="flex items-center justify-between gap-2 px-4 pt-3.5 pb-2.5">
                        <div className="flex items-center gap-2">
                            <h2 className="text-lg font-bold tracking-tight">Notifications</h2>
                            {unreadCount > 0 && (
                                <span className="rounded-full bg-primary/12 px-2 py-0.5 text-[11px] font-semibold text-primary tabular-nums">
                                    {unreadCount} new
                                </span>
                            )}
                        </div>
                        <div className="flex items-center gap-1">
                            {desktopPermission === 'default' && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    className="h-7 rounded-lg px-2 text-xs font-medium text-primary hover:bg-primary/10 hover:text-primary"
                                    onClick={() => void requestDesktopPermission()}
                                >
                                    Enable desktop alerts
                                </Button>
                            )}
                            {desktopPermission === 'denied' && (
                                <span className="hidden text-[11px] text-muted-foreground sm:inline">
                                    Desktop alerts blocked in browser settings
                                </span>
                            )}
                            {desktopPermission === 'unsupported' && (
                                <span className="hidden text-[11px] text-muted-foreground sm:inline">
                                    Desktop alerts unavailable in this browser
                                </span>
                            )}
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                className="h-7 gap-1 rounded-lg px-2 text-xs font-medium text-primary hover:bg-primary/10 hover:text-primary"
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
                                className="size-7 rounded-lg"
                                onClick={() => void fetchFeed()}
                                disabled={loading}
                            >
                                <RefreshCw className={`size-3.5 ${loading ? 'animate-spin' : ''}`} />
                            </Button>
                        </div>
                    </div>

                    {/* Facebook-style filter pills (wraps cleanly without horizontal scrollbar) */}
                    <div className="flex flex-wrap items-center gap-1.5 border-b border-border/70 px-4 pb-3">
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
                                        ? 'bg-primary text-primary-foreground shadow-xs'
                                        : 'bg-muted/70 text-muted-foreground hover:bg-muted hover:text-foreground'
                                }`}
                            >
                                {label}
                            </button>
                        ))}
                    </div>

                    {/* Feed */}
                    <div className="flex-1 space-y-1 overflow-y-auto p-2">
                        {loading && items.length === 0 ? (
                            <div className="flex items-center justify-center gap-2 py-14 text-xs text-muted-foreground">
                                <Loader2 className="size-4 animate-spin text-primary" />
                                Loading notifications...
                            </div>
                        ) : filteredItems.length === 0 ? (
                            <div className="flex flex-col items-center justify-center gap-2 px-4 py-14 text-center">
                                <span className="flex size-10 items-center justify-center rounded-full bg-muted text-muted-foreground">
                                    <Bell className="size-5" />
                                </span>
                                <p className="text-xs font-medium text-muted-foreground">
                                    No notifications in this view for your role.
                                </p>
                            </div>
                        ) : (
                            <>
                                {unreadItems.length > 0 && (
                                    <div className="space-y-0.5">
                                        {earlierItems.length > 0 && (
                                            <div className="px-3 pt-1 pb-0.5 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                                                New
                                            </div>
                                        )}
                                        {unreadItems.map(renderRow)}
                                    </div>
                                )}
                                {earlierItems.length > 0 && (
                                    <div className="space-y-0.5">
                                        {unreadItems.length > 0 && (
                                            <div className="px-3 pt-2 pb-0.5 text-[11px] font-semibold tracking-wider text-muted-foreground uppercase">
                                                Earlier
                                            </div>
                                        )}
                                        {earlierItems.map(renderRow)}
                                    </div>
                                )}
                            </>
                        )}
                    </div>

                    {/* Footer */}
                    <div className="border-t border-border/70 bg-muted/20 px-4 py-2.5 text-center">
                        <Link
                            href="/notifications"
                            onClick={() => setOpen(false)}
                            className="text-xs font-semibold text-primary hover:underline"
                        >
                            See all notifications
                        </Link>
                    </div>
                </div>
            )}
        </div>
    );
}
