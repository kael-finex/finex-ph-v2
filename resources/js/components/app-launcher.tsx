import { Link } from '@inertiajs/react';
import { LayoutGrid } from 'lucide-react';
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
import { APPLICATION_REGISTRY } from '@/lib/app-registry';

export function AppLauncher({ expanded = false }: { expanded?: boolean }) {
    const { can } = usePermissions();
    const [open, setOpen] = useState(false);

    const activeApps = APPLICATION_REGISTRY.filter(
        (app) => app.available && (!app.requiredPermission || can(app.requiredPermission)),
    ).sort((a, b) => a.order - b.order);

    const roadmapApps = APPLICATION_REGISTRY.filter((app) => !app.available);

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                {expanded ? (
                    <Button
                        variant="ghost"
                        className="w-full justify-start gap-3 px-3 py-2 text-sm font-medium text-muted-foreground hover:bg-muted hover:text-foreground"
                        aria-label="Open Application Launcher"
                    >
                        <LayoutGrid className="size-5 shrink-0 stroke-[1.75]" />
                        <span className="truncate">Applications</span>
                    </Button>
                ) : (
                    <Button variant="ghost" size="icon" aria-label="Open Application Launcher" title="App Launcher">
                        <LayoutGrid className="size-5 stroke-[1.75]" />
                    </Button>
                )}
            </DialogTrigger>
            <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Finex Application Launcher</DialogTitle>
                    <DialogDescription>
                        Authorized applications registered for your current role.
                    </DialogDescription>
                </DialogHeader>
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    {activeApps.map((app) => {
                        const Icon = app.icon;
                        return (
                            <Link
                                key={app.id}
                                href={app.route}
                                onClick={() => setOpen(false)}
                                className="flex flex-col items-start gap-1.5 rounded-lg border p-3 text-left text-sm transition hover:border-primary hover:bg-muted/50"
                            >
                                <div className="flex items-center gap-2 font-medium">
                                    <Icon className="h-4 w-4 text-primary" />
                                    <span>{app.name}</span>
                                </div>
                                <span className="text-xs text-muted-foreground">{app.description}</span>
                            </Link>
                        );
                    })}
                </div>
                {roadmapApps.length > 0 && (
                    <div className="mt-4 border-t pt-4">
                        <div className="mb-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                            Upcoming Lending Modules (Roadmap)
                        </div>
                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            {roadmapApps.map((app) => {
                                const Icon = app.icon;
                                return (
                                    <div key={app.id} className="flex flex-col gap-1 rounded-lg border border-dashed p-3 text-sm opacity-60">
                                        <div className="flex items-center justify-between">
                                            <Icon className="h-4 w-4 text-muted-foreground" />
                                            <Badge variant="outline" className="text-[10px]">{app.phaseLabel}</Badge>
                                        </div>
                                        <span className="font-medium">{app.name}</span>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
