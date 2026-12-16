import { Link, router, usePage } from '@inertiajs/react';
import {
    CheckSquare,
    ChevronDown,
    ChevronRight,
    FileUp,
    LogOut,
    Menu,
    PanelLeftClose,
    PanelLeftOpen,
    Plus,
    Search,
    Settings,
    Shield,
    UserPlus,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import AppLogo from '@/components/app-logo';
import { Avatar, AvatarFallback } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Sheet, SheetContent, SheetHeader, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { useInitials } from '@/hooks/use-initials';
import { usePermissions } from '@/hooks/use-permissions';
import { resolveAppIcon } from '@/lib/app-registry';
import type { Auth, ServerAppRegistration } from '@/types';

const SIDEBAR_STORAGE_KEY = 'finex.sidebar.expanded';

function readInitialSidebarState(): boolean {
    if (typeof window === 'undefined') return false;
    try {
        const stored = window.localStorage.getItem(SIDEBAR_STORAGE_KEY);
        if (stored === 'true') return true;
        if (stored === 'false') return false;
    } catch {
        // Ignore storage read failures
    }
    return document.cookie.includes('sidebar_state=expanded');
}

function persistSidebarState(expanded: boolean): void {
    try {
        window.localStorage.setItem(SIDEBAR_STORAGE_KEY, expanded ? 'true' : 'false');
    } catch {
        // Ignore storage write failures
    }
    const maxAge = 365 * 24 * 60 * 60;
    document.cookie = `sidebar_state=${expanded ? 'expanded' : 'collapsed'};path=/;max-age=${maxAge};SameSite=Lax`;
}

function QuickCreateMenu({ expanded }: { expanded: boolean }) {
    const { can } = usePermissions();

    const actions = [
        { label: 'New Lead', href: '/crm/leads', icon: Plus, allowed: can('crm.create') },
        { label: 'New Client', href: '/lending/clients', icon: UserPlus, allowed: can('clients.create') },
        { label: 'New Task', href: '/workflows/tasks', icon: CheckSquare, allowed: can('tasks.create') },
        { label: 'Upload Document', href: '/workflows/documents', icon: FileUp, allowed: can('documents.upload') },
        { label: 'Provision User', href: '/admin/users/create', icon: UserPlus, allowed: can('users.create') },
    ].filter((action) => action.allowed);

    if (actions.length === 0) return null;

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                {expanded ? (
                    <Button
                        type="button"
                        className="w-full justify-start gap-2.5 rounded-lg bg-primary px-3 py-2 text-sm font-medium text-primary-foreground shadow-xs hover:bg-primary-hover"
                        aria-label="Quick Create"
                    >
                        <Plus className="size-4 shrink-0" />
                        <span className="truncate">Quick Create</span>
                    </Button>
                ) : (
                    <Button
                        type="button"
                        size="icon"
                        className="size-10 rounded-full bg-primary text-primary-foreground shadow-xs hover:bg-primary-hover"
                        aria-label="Quick Create"
                        title="Quick Create"
                    >
                        <Plus className="size-5" />
                    </Button>
                )}
            </DropdownMenuTrigger>
            <DropdownMenuContent side="right" align="start" className="w-56">
                <DropdownMenuLabel>Quick Create</DropdownMenuLabel>
                <DropdownMenuSeparator />
                {actions.map((action) => {
                    const Icon = action.icon;
                    return (
                        <DropdownMenuItem key={action.href} asChild>
                            <Link href={action.href} className="flex items-center gap-2">
                                <Icon className="size-4 text-primary" />
                                <span>{action.label}</span>
                            </Link>
                        </DropdownMenuItem>
                    );
                })}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

export function NavigationRail() {
    const { url, props } = usePage<{ auth: Auth }>();
    const getInitials = useInitials();
    const user = props.auth?.user;
    const defaultDashboard = props.auth?.default_dashboard ?? '/dashboard';
    const authorizedApps: ServerAppRegistration[] = props.auth?.applications ?? [];
    const [expanded, setExpanded] = useState<boolean>(readInitialSidebarState);
    const [navSearch, setNavSearch] = useState('');
    const [collapsedGroups, setCollapsedGroups] = useState<Record<string, boolean>>({});

    useEffect(() => {
        persistSidebarState(expanded);
    }, [expanded]);

    const filteredApps = useMemo(() => {
        const q = navSearch.trim().toLowerCase();
        if (!q) return authorizedApps;
        return authorizedApps.filter((a) => a.name.toLowerCase().includes(q) || a.group.toLowerCase().includes(q));
    }, [authorizedApps, navSearch]);

    const groupedApps = useMemo(() => {
        const map = new Map<string, ServerAppRegistration[]>();
        for (const app of filteredApps) {
            const list = map.get(app.group) ?? [];
            list.push(app);
            map.set(app.group, list);
        }
        return Array.from(map.entries());
    }, [filteredApps]);

    const isActive = (route: string) => {
        if (route.includes('?')) {
            return url === route;
        }
        const path = url.split('?')[0];
        if (route === '/dashboard' || route === '/admin' || route === '/accounting') {
            return path === route;
        }
        return path === route || path.startsWith(`${route}/`);
    };

    const toggleGroup = (group: string) => {
        setCollapsedGroups((prev) => ({ ...prev, [group]: !prev[group] }));
    };

    return (
        <aside
            aria-label="Primary Navigation"
            data-sidebar-state={expanded ? 'expanded' : 'collapsed'}
            className={`sticky top-0 hidden h-screen shrink-0 flex-col justify-between border-r border-sidebar-border bg-sidebar py-4 transition-[width] duration-200 ease-out md:flex ${
                expanded ? 'w-[252px] px-3' : 'w-[76px] items-center'
            }`}
        >
            <div className={`flex min-h-0 flex-1 flex-col gap-3 ${expanded ? 'w-full' : 'items-center'}`}>
                <div className={`flex shrink-0 items-center ${expanded ? 'justify-between gap-2 px-1' : 'justify-center'}`}>
                    <Link
                        href={defaultDashboard}
                        aria-label="FINEX.PH Home"
                        className="flex items-center rounded-lg p-1 transition hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    >
                        {expanded ? <AppLogo variant="full" size="sm" /> : <AppLogo variant="icon" size="md" />}
                    </Link>

                    {expanded && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            onClick={() => setExpanded(false)}
                            aria-expanded={true}
                            aria-controls="finex-primary-nav"
                            aria-label="Collapse navigation sidebar"
                            title="Collapse sidebar"
                            className="size-8 shrink-0 text-muted-foreground hover:text-foreground"
                        >
                            <PanelLeftClose className="size-4" />
                        </Button>
                    )}
                </div>

                <div className={`shrink-0 ${expanded ? 'w-full' : 'flex justify-center'}`}>
                    <QuickCreateMenu expanded={expanded} />
                </div>

                {expanded && (
                    <div className="relative shrink-0">
                        <Search className="absolute left-2.5 top-2 size-3.5 text-muted-foreground" />
                        <Input
                            value={navSearch}
                            onChange={(e) => setNavSearch(e.target.value)}
                            placeholder="Filter menu..."
                            className="h-7.5 pl-8 text-xs"
                        />
                    </div>
                )}

                <nav id="finex-primary-nav" className={`mt-1 flex min-h-0 flex-1 flex-col gap-2 overflow-y-auto pr-0.5 ${expanded ? 'w-full' : 'items-center'}`}>
                    {expanded ? (
                        groupedApps.map(([groupName, items]) => {
                            const isCollapsed = !!collapsedGroups[groupName] && !navSearch;
                            return (
                                <div key={groupName} className="space-y-0.5">
                                    <button
                                        type="button"
                                        onClick={() => toggleGroup(groupName)}
                                        className="flex w-full items-center justify-between px-2 py-1 text-[11px] font-semibold uppercase tracking-wider text-muted-foreground hover:text-foreground"
                                    >
                                        <span className="truncate">{groupName}</span>
                                        {isCollapsed ? <ChevronRight className="size-3" /> : <ChevronDown className="size-3" />}
                                    </button>
                                    {!isCollapsed &&
                                        items.map((item) => {
                                            const Icon = resolveAppIcon(item.icon);
                                            const active = isActive(item.route);
                                            return (
                                                <Link
                                                    key={item.id}
                                                    href={item.route}
                                                    className={`flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-sm font-medium transition ${
                                                        active
                                                            ? 'bg-primary-subtle text-primary dark:bg-accent dark:text-accent-foreground'
                                                            : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                                                    }`}
                                                >
                                                    <Icon className="size-4 shrink-0 stroke-[1.75]" />
                                                    <span className="truncate">{item.name}</span>
                                                </Link>
                                            );
                                        })}
                                </div>
                            );
                        })
                    ) : (
                        authorizedApps.slice(0, 12).map((item) => {
                            const Icon = resolveAppIcon(item.icon);
                            const active = isActive(item.route);
                            return (
                                <Tooltip key={item.id}>
                                    <TooltipTrigger asChild>
                                        <Link
                                            href={item.route}
                                            aria-label={item.name}
                                            className={`flex size-10 shrink-0 items-center justify-center rounded-lg transition ${
                                                active
                                                    ? 'bg-primary-subtle text-primary dark:bg-accent dark:text-accent-foreground'
                                                    : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                                            }`}
                                        >
                                            <Icon className="size-5 stroke-[1.75]" />
                                        </Link>
                                    </TooltipTrigger>
                                    <TooltipContent side="right">{item.name}</TooltipContent>
                                </Tooltip>
                            );
                        })
                    )}
                </nav>
            </div>

            <div className={`mt-2 flex shrink-0 flex-col gap-1.5 border-t border-sidebar-border pt-2 ${expanded ? 'w-full' : 'items-center'}`}>
                {expanded ? (
                    <Link
                        href="/settings/profile"
                        className={`flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition ${
                            url.startsWith('/settings')
                                ? 'bg-primary-subtle text-primary'
                                : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                        }`}
                    >
                        <Settings className="size-5 shrink-0 stroke-[1.75]" />
                        <span className="truncate">Settings</span>
                    </Link>
                ) : (
                    <>
                        <Tooltip>
                            <TooltipTrigger asChild>
                                <Link
                                    href="/settings/profile"
                                    aria-label="Settings"
                                    className={`flex size-10 items-center justify-center rounded-lg transition ${
                                        url.startsWith('/settings')
                                            ? 'bg-primary-subtle text-primary'
                                            : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                                    }`}
                                >
                                    <Settings className="size-5 stroke-[1.75]" />
                                </Link>
                            </TooltipTrigger>
                            <TooltipContent side="right">Settings</TooltipContent>
                        </Tooltip>

                        <Tooltip>
                            <TooltipTrigger asChild>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    onClick={() => setExpanded(true)}
                                    aria-expanded={false}
                                    aria-controls="finex-primary-nav"
                                    aria-label="Expand navigation sidebar"
                                    className="size-10 text-muted-foreground hover:text-foreground"
                                >
                                    <PanelLeftOpen className="size-5 stroke-[1.75]" />
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent side="right">Expand sidebar</TooltipContent>
                        </Tooltip>
                    </>
                )}

                {user && (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            {expanded ? (
                                <button
                                    type="button"
                                    aria-label="User menu"
                                    className="mt-1 flex w-full items-center gap-3 rounded-lg border border-border/60 bg-card px-2.5 py-2 text-left transition hover:border-primary/40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                                >
                                    <Avatar className="size-8 shrink-0">
                                        <AvatarFallback className="bg-primary-subtle text-xs font-semibold text-primary">
                                            {getInitials(user.name)}
                                        </AvatarFallback>
                                    </Avatar>
                                    <div className="min-w-0 flex-1">
                                        <div className="truncate text-sm font-medium text-foreground">{user.name}</div>
                                        <div className="truncate text-xs text-muted-foreground">{user.email}</div>
                                    </div>
                                </button>
                            ) : (
                                <button
                                    type="button"
                                    aria-label="User menu"
                                    className="mt-1 rounded-full ring-2 ring-transparent transition hover:ring-primary/40 focus-visible:outline-none focus-visible:ring-primary"
                                >
                                    <Avatar className="size-9">
                                        <AvatarFallback className="bg-primary-subtle text-xs font-semibold text-primary">
                                            {getInitials(user.name)}
                                        </AvatarFallback>
                                    </Avatar>
                                </button>
                            )}
                        </DropdownMenuTrigger>
                        <DropdownMenuContent side="right" align="end" className="w-56">
                            <DropdownMenuLabel>
                                <div className="truncate font-medium">{user.name}</div>
                                <div className="truncate text-xs font-normal text-muted-foreground">{user.email}</div>
                            </DropdownMenuLabel>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem asChild>
                                <Link href="/settings/security" className="flex items-center gap-2">
                                    <Shield className="size-4" /> Security &amp; MFA
                                </Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem asChild>
                                <Link href="/settings/profile" className="flex items-center gap-2">
                                    <Settings className="size-4" /> Profile &amp; Theme
                                </Link>
                            </DropdownMenuItem>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem
                                onClick={() => router.post('/logout')}
                                className="text-destructive focus:text-destructive"
                            >
                                <LogOut className="mr-2 size-4" /> Log out
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                )}
            </div>
        </aside>
    );
}

export function MobileNavigationDrawer() {
    const [open, setOpen] = useState(false);
    const { url, props } = usePage<{ auth: Auth }>();
    const items: ServerAppRegistration[] = props.auth?.applications ?? [];

    return (
        <Sheet open={open} onOpenChange={setOpen}>
            <SheetTrigger asChild>
                <Button variant="ghost" size="icon" className="md:hidden" aria-label="Open menu">
                    <Menu className="size-5" />
                </Button>
            </SheetTrigger>
            <SheetContent side="left" className="w-72 p-4">
                <SheetHeader className="pb-4">
                    <SheetTitle>
                        <AppLogo variant="full" size="sm" />
                    </SheetTitle>
                </SheetHeader>
                <nav className="flex max-h-[85vh] flex-col gap-1 overflow-y-auto">
                    {items.map((item) => {
                        const Icon = resolveAppIcon(item.icon);
                        const path = url.split('?')[0];
                        const active = item.route.includes('?')
                            ? url === item.route
                            : (item.route === '/dashboard' || item.route === '/admin' || item.route === '/accounting'
                                ? path === item.route
                                : path === item.route || path.startsWith(`${item.route}/`));
                        return (
                            <Link
                                key={item.id}
                                href={item.route}
                                onClick={() => setOpen(false)}
                                className={`flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition ${
                                    active ? 'bg-primary-subtle text-primary' : 'text-foreground hover:bg-muted'
                                }`}
                            >
                                <Icon className="size-4" />
                                <span>{item.name}</span>
                            </Link>
                        );
                    })}
                    <Link
                        href="/settings/profile"
                        onClick={() => setOpen(false)}
                        className={`flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition ${
                            url.startsWith('/settings') ? 'bg-primary-subtle text-primary' : 'text-foreground hover:bg-muted'
                        }`}
                    >
                        <Settings className="size-4" />
                        <span>Settings</span>
                    </Link>
                </nav>
            </SheetContent>
        </Sheet>
    );
}
