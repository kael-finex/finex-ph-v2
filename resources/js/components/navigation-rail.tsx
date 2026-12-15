import { Link, router, usePage } from '@inertiajs/react';
import { LogOut, Menu, Plus, Settings, Shield } from 'lucide-react';
import { useState } from 'react';
import { AppLauncher } from '@/components/app-launcher';
import AppLogo from '@/components/app-logo';
import AppLogoIcon from '@/components/app-logo-icon';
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

export function NavigationRail() {
    const { url, props } = usePage<{ auth: Auth }>();
    const { can } = usePermissions();
    const getInitials = useInitials();
    const user = props.auth?.user;

    const primaryItems = APPLICATION_REGISTRY.filter(
        (app) =>
            app.available
            && (!app.requiredPermission || can(app.requiredPermission))
            && ['dashboard', 'workflows', 'my-work', 'approvals', 'documents', 'activities', 'notifications', 'users'].includes(app.id),
    ).sort((a, b) => a.order - b.order);

    const isActive = (route: string) => url === route || (route !== '/dashboard' && url.startsWith(route));

    return (
        <aside
            aria-label="Primary Navigation"
            className="hidden h-screen sticky top-0 w-[76px] shrink-0 flex-col items-center justify-between border-r border-sidebar-border bg-sidebar py-4 md:flex"
        >
            <div className="flex flex-col items-center gap-3">
                <Link href="/dashboard" aria-label="FINEX Home" className="rounded-lg p-1 transition hover:opacity-90">
                    <AppLogoIcon className="size-8" />
                </Link>

                {can('workflow-instances.create') ? (
                    <Tooltip>
                        <TooltipTrigger asChild>
                            <Link
                                href="/workflows/instances"
                                aria-label="Quick Create Workflow"
                                className="flex size-10 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-xs transition hover:bg-primary-hover"
                            >
                                <Plus className="size-5" />
                            </Link>
                        </TooltipTrigger>
                        <TooltipContent side="right">Workflows & Quick Create</TooltipContent>
                    </Tooltip>
                ) : (
                    <AppLauncher />
                )}

                <nav className="mt-2 flex flex-col items-center gap-1.5">
                    {primaryItems.map((item) => {
                        const Icon = item.icon;
                        const active = isActive(item.route);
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

            <div className="flex flex-col items-center gap-2">
                <AppLauncher />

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

                {user && (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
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
                    <SheetTitle><AppLogo /></SheetTitle>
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
                </nav>
            </SheetContent>
        </Sheet>
    );
}
