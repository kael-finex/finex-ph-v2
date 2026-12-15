import { Link } from '@inertiajs/react';
import {
    Activity,
    Bell,
    Briefcase,
    Building2,
    KeyRound,
    LayoutGrid,
    Settings2,
    ShieldAlert,
    ShieldCheck,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { usePermissions } from '@/hooks/use-permissions';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const { can } = usePermissions();

    const navItems: NavItem[] = [
        { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
        { title: 'Notifications', href: '/notifications', icon: Bell },
    ];

    if (can('users.view')) {
        navItems.push({ title: 'Users', href: '/admin/users', icon: Users });
    }
    if (can('departments.view')) {
        navItems.push({ title: 'Departments', href: '/admin/departments', icon: Building2 });
    }
    if (can('positions.view')) {
        navItems.push({ title: 'Positions', href: '/admin/positions', icon: Briefcase });
    }
    if (can('roles.view')) {
        navItems.push({ title: 'Roles', href: '/admin/roles', icon: ShieldCheck });
    }
    if (can('permissions.view')) {
        navItems.push({ title: 'Permissions', href: '/admin/permissions', icon: KeyRound });
    }
    if (can('audit-logs.view')) {
        navItems.push({ title: 'Audit Logs', href: '/admin/audit-logs', icon: Activity });
    }
    if (can('security-events.view')) {
        navItems.push({ title: 'Security Events', href: '/admin/security-events', icon: ShieldAlert });
    }
    if (can('settings.view')) {
        navItems.push({ title: 'App Settings', href: '/admin/settings', icon: Settings2 });
    }

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={navItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
