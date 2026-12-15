import { Link } from '@inertiajs/react';
import {
    Activity,
    Bell,
    Briefcase,
    Building2,
    FileCheck2,
    Gavel,
    KeyRound,
    Landmark,
    LayoutGrid,
    Settings2,
    ShieldAlert,
    ShieldCheck,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { usePermissions } from '@/hooks/use-permissions';

export function AppLauncher() {
    const { can } = usePermissions();
    const [open, setOpen] = useState(false);

    const activeApps = [
        { title: 'Admin Dashboard', href: '/dashboard', icon: LayoutGrid, show: true },
        { title: 'Notifications', href: '/notifications', icon: Bell, show: true },
        { title: 'Users', href: '/admin/users', icon: Users, show: can('users.view') },
        { title: 'Departments', href: '/admin/departments', icon: Building2, show: can('departments.view') },
        { title: 'Positions', href: '/admin/positions', icon: Briefcase, show: can('positions.view') },
        { title: 'Roles', href: '/admin/roles', icon: ShieldCheck, show: can('roles.view') },
        { title: 'Permissions', href: '/admin/permissions', icon: KeyRound, show: can('permissions.view') },
        { title: 'Audit Logs', href: '/admin/audit-logs', icon: Activity, show: can('audit-logs.view') },
        { title: 'Security Events', href: '/admin/security-events', icon: ShieldAlert, show: can('security-events.view') },
        { title: 'App Settings', href: '/admin/settings', icon: Settings2, show: can('settings.view') },
    ].filter((a) => a.show);

    const plannedApps = [
        { title: 'Credit Assessment', phase: 'Phase 5', icon: FileCheck2 },
        { title: 'Loan Servicing', phase: 'Phase 6', icon: Landmark },
        { title: 'Collections & Legal', phase: 'Phase 7', icon: Gavel },
    ];

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button variant="ghost" size="icon" aria-label="Open Application Launcher" title="App Launcher">
                    <LayoutGrid className="h-4 w-4" />
                </Button>
            </DialogTrigger>
            <DialogContent className="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Finex Application Launcher</DialogTitle>
                    <DialogDescription>
                        Authorized workspace modules for your current role.
                    </DialogDescription>
                </DialogHeader>
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    {activeApps.map((app) => {
                        const Icon = app.icon;
                        return (
                            <Link
                                key={app.href}
                                href={app.href}
                                onClick={() => setOpen(false)}
                                className="flex flex-col items-center gap-2 rounded-lg border p-3 text-center text-sm transition hover:bg-muted"
                            >
                                <Icon className="h-5 w-5 text-primary" />
                                <span className="font-medium">{app.title}</span>
                            </Link>
                        );
                    })}
                    {plannedApps.map((app) => {
                        const Icon = app.icon;
                        return (
                            <div
                                key={app.title}
                                className="flex flex-col items-center gap-1.5 rounded-lg border border-dashed p-3 text-center text-sm opacity-60"
                            >
                                <Icon className="h-5 w-5 text-muted-foreground" />
                                <span className="font-medium">{app.title}</span>
                                <Badge variant="outline" className="text-[10px]">{app.phase}</Badge>
                            </div>
                        );
                    })}
                </div>
            </DialogContent>
        </Dialog>
    );
}
