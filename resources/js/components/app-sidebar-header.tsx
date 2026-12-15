import { Link, router, usePage } from '@inertiajs/react';
import { Bell, Building2 } from 'lucide-react';
import { AppLauncher } from '@/components/app-launcher';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { Badge } from '@/components/ui/badge';
import { SidebarTrigger } from '@/components/ui/sidebar';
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
    const unreadCount = notifications?.unread_count ?? 0;
    const departments = auth?.departments ?? [];

    const switchDepartment = (departmentId: number) => {
        router.post('/context/department', { department_id: departmentId }, { preserveScroll: true });
    };

    return (
        <header className="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-sidebar-border/50 px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4">
            <div className="flex items-center gap-2">
                <SidebarTrigger className="-ml-1" />
                <AppLauncher />
                <Breadcrumbs breadcrumbs={breadcrumbs} />
            </div>

            <div className="flex items-center gap-3">
                {departments.length > 1 ? (
                    <select
                        aria-label="Switch Department"
                        value={auth?.department?.id ?? ''}
                        onChange={(e) => switchDepartment(Number(e.target.value))}
                        className="hidden h-8 rounded-md border bg-background px-2 text-xs sm:inline-block"
                    >
                        {departments.map((d) => (
                            <option key={d.id} value={d.id}>
                                {d.name}
                            </option>
                        ))}
                    </select>
                ) : (
                    auth?.department && (
                        <Badge variant="outline" className="hidden items-center gap-1.5 sm:inline-flex">
                            <Building2 className="h-3.5 w-3.5" />
                            <span>{auth.department.name}</span>
                        </Badge>
                    )
                )}

                <Link
                    href="/notifications"
                    aria-label="Notifications"
                    className="relative inline-flex items-center rounded-md p-2 text-muted-foreground hover:bg-muted hover:text-foreground"
                >
                    <Bell className="h-4 w-4" />
                    {unreadCount > 0 && (
                        <span className="ml-1 rounded-full bg-primary px-1.5 py-0.5 text-[10px] font-semibold text-primary-foreground">
                            {unreadCount}
                        </span>
                    )}
                </Link>
            </div>
        </header>
    );
}
