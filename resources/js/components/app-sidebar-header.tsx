import { Link, router, usePage } from '@inertiajs/react';
import { Bell, Building2, Moon, Sun } from 'lucide-react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { MobileNavigationDrawer } from '@/components/navigation-rail';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useAppearance } from '@/hooks/use-appearance';
import type { Auth, BreadcrumbItem as BreadcrumbItemType } from '@/types';

export function AppSidebarHeader({
    breadcrumbs = [],
}: {
    breadcrumbs?: BreadcrumbItemType[];
}) {
    const { auth, notifications } = usePage<{
        auth: Auth;
        notifications?: { unread_count: number };
    }>().props;
    const { resolvedAppearance, updateAppearance } = useAppearance();
    const unreadCount = notifications?.unread_count ?? 0;
    const departments = auth?.departments ?? [];

    const switchDepartment = (departmentId: number) => {
        router.post('/context/department', { department_id: departmentId }, { preserveScroll: true });
    };

    const pageTitle = breadcrumbs.length > 0 ? breadcrumbs[breadcrumbs.length - 1].title : '';

    return (
        <header className="sticky top-0 z-20 flex h-16 shrink-0 items-center justify-between gap-4 border-b border-border bg-card px-4 md:px-6">
            <div className="flex min-w-0 items-center gap-3">
                <MobileNavigationDrawer />
                <div className="min-w-0">
                    {breadcrumbs.length > 1 ? (
                        <Breadcrumbs breadcrumbs={breadcrumbs} />
                    ) : pageTitle ? (
                        <h1 className="truncate text-lg font-semibold tracking-tight text-foreground md:text-xl">
                            {pageTitle}
                        </h1>
                    ) : null}
                </div>
            </div>

            <div className="flex items-center gap-2">
                {departments.length > 1 ? (
                    <select
                        aria-label="Switch Department"
                        value={auth?.department?.id ?? ''}
                        onChange={(e) => switchDepartment(Number(e.target.value))}
                        className="hidden h-8 rounded-lg border border-border bg-background px-2.5 text-xs font-medium sm:inline-block"
                    >
                        {departments.map((d) => (
                            <option key={d.id} value={d.id}>
                                {d.name}
                            </option>
                        ))}
                    </select>
                ) : (
                    auth?.department && (
                        <Badge variant="outline" className="hidden items-center gap-1.5 rounded-lg px-2.5 py-1 text-xs font-medium sm:inline-flex">
                            <Building2 className="size-3.5 text-primary" />
                            <span>{auth.department.name}</span>
                        </Badge>
                    )
                )}

                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label="Toggle theme"
                    onClick={() => updateAppearance(resolvedAppearance === 'dark' ? 'light' : 'dark')}
                    className="size-9 rounded-lg"
                >
                    {resolvedAppearance === 'dark' ? <Sun className="size-4" /> : <Moon className="size-4" />}
                </Button>

                <Link
                    href="/notifications"
                    aria-label="Notifications"
                    className="relative inline-flex size-9 items-center justify-center rounded-lg text-muted-foreground transition hover:bg-muted hover:text-foreground"
                >
                    <Bell className="size-4" />
                    {unreadCount > 0 && (
                        <span className="absolute -top-0.5 -right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-primary px-1 text-[10px] font-semibold text-primary-foreground tabular-nums">
                            {unreadCount}
                        </span>
                    )}
                </Link>
            </div>
        </header>
    );
}
