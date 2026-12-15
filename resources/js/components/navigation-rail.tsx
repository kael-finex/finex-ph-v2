import { Link, router, usePage } from '@inertiajs/react';
import {
    CheckSquare,
    FileUp,
    GitBranch,
    LogOut,
    Menu,
    PanelLeftClose,
    PanelLeftOpen,
    Plus,
    Settings,
    Shield,
    UserPlus,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { AppLauncher } from '@/components/app-launcher';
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
import { Sheet, SheetContent, SheetHeader, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip';
import { useInitials } from '@/hooks/use-initials';
import { usePermissions } from '@/hooks/use-permissions';
import { APPLICATION_REGISTRY } from '@/lib/app-registry';
import type { Auth } from '@/types';

const SIDEBAR_STORAGE_KEY = 'finex.sidebar.expanded';

function readInitialSidebarState(): boolean {
    if (typeof window === 'undefined') {
        return false;
    }

    try {
        const stored = window.localStorage.getItem(SIDEBAR_STORAGE_KEY);
        if (stored === 'true') {
            return true;
        }
        if (stored === 'false') {
            return false;
        }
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
        {
            label: 'New Client',
            href: '/lending/clients',
            icon: UserPlus,
            allowed: can('clients.create'),
        },
        {
            label: 'New Loan Application',
            href: '/lending/applications',
            icon: GitBranch,
            allowed: can('loan-applications.create'),
        },
        {
            label: 'New Workflow Instance',
            href: '/workflows/instances',
            icon: GitBranch,
            allowed: can('workflow-instances.create'),
        },
        {
            label: 'New Task',
            href: '/workflows/tasks',
            icon: CheckSquare,
            allowed: can('tasks.create'),
        },
        {
            label: 'Upload Document',
            href: '/workflows/documents',
            icon: FileUp,
            allowed: can('documents.upload'),
        },
        {
            label: 'Provision User',
            href: '/admin/users/create',
            icon: UserPlus,
            allowed: can('users.create'),
        },
    ].filter((action) => action.allowed);

    if (actions.length === 0) {
        return null;
    }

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
    const { can } = usePermissions();
    const getInitials = useInitials();
    const user = props.auth?.user;
    const [expanded, setExpanded] = useState<boolean>(readInitialSidebarState);

    useEffect(() => {
        persistSidebarState(expanded);
    }, [expanded]);

    const primaryItems = APPLICATION_REGISTRY.filter(
        (app) =>
            app.available
            && (!app.requiredPermission || can(app.requiredPermission))
            && ['dashboard', 'credit-assessment', 'clients', 'loan-applications', 'workflows', 'my-work', 'approvals', 'documents', 'notifications', 'users'].includes(app.id),
    ).sort((a, b) => a.order - b.order);

    const isActive = (route: string) => url === route || (route !== '/dashboard' && url.startsWith(route));

    return (
        <aside
            aria-label="Primary Navigation"
            data-sidebar-state={expanded ? 'expanded' : 'collapsed'}
            className={`sticky top-0 hidden h-screen shrink-0 flex-col justify-between border-r border-sidebar-border bg-sidebar py-4 transition-[width] duration-200 ease-out md:flex ${
                expanded ? 'w-[252px] px-3' : 'w-[76px] items-center'
            }`}
        >
            <div className={`flex flex-col gap-3 ${expanded ? 'w-full' : 'items-center'}`}>
                <div className={`flex items-center ${expanded ? 'justify-between gap-2 px-1' : 'justify-center'}`}>
                    <Link
                        href="/dashboard"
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

                <div className={expanded ? 'w-full' : 'flex justify-center'}>
                    <QuickCreateMenu expanded={expanded} />
                </div>

                <nav id="finex-primary-nav" className={`mt-1 flex flex-col gap-1 ${expanded ? 'w-full' : 'items-center'}`}>
                    {primaryItems.map((item) => {
                        const Icon = item.icon;
                        const active = isActive(item.route);

                        if (expanded) {
                            return (
                                <Link
                                    key={item.id}
                                    href={item.route}
                                    className={`flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition ${
                                        active
                                            ? 'bg-primary-subtle text-primary dark:bg-accent dark:text-accent-foreground'
                                            : 'text-muted-foreground hover:bg-muted hover:text-foreground'
                                    }`}
                                >
                                    <Icon className="size-5 shrink-0 stroke-[1.75]" />
                                    <span className="truncate">{item.name}</span>
                                </Link>
                            );
                        }

                        return (
                            <Tooltip key={item.id}>
                                <TooltipTrigger asChild>
                                    <Link
                                        href={item.route}
                                        aria-label={item.name}
                                        className={`flex size-10 items-center justify-center rounded-lg transition ${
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
                    })}
                </nav>
            </div>

            <div className={`flex flex-col gap-1.5 ${expanded ? 'w-full' : 'items-center'}`}>
                <AppLauncher expanded={expanded} />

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
                                    <Shield className="size-4" /> Security & MFA
                                </Link>
                            </DropdownMenuItem>
                            <DropdownMenuItem asChild>
                                <Link href="/settings/profile" className="flex items-center gap-2">
                                    <Settings className="size-4" /> Profile & Theme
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
    const { url } = usePage();
    const { can } = usePermissions();

    const items = APPLICATION_REGISTRY.filter(
        (app) => app.available && (!app.requiredPermission || can(app.requiredPermission)),
    ).sort((a, b) => a.order - b.order);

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
                <nav className="flex flex-col gap-1 overflow-y-auto">
                    {items.map((item) => {
                        const Icon = item.icon;
                        const active = url === item.route || (item.route !== '/dashboard' && url.startsWith(item.route));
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
