import { usePage } from '@inertiajs/react';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { NavigationRail } from '@/components/navigation-rail';
import { useRealtimeSync } from '@/hooks/use-realtime-sync';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    useRealtimeSync();
    const { component } = usePage();
    const workspace = !/^(workflows\/approvals\/|accounting\/|lending\/(?!clients\/)|settings\/lending\/|executive\/financial-intelligence|collections\/)/.test(component);

    return (
        <div className="flex min-h-screen w-full bg-background text-foreground">
            <NavigationRail />
            <div className="flex min-w-0 flex-1 flex-col overflow-x-clip">
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                <main data-workspace={workspace ? component : undefined} className="flex w-full flex-1 flex-col">
                    {children}
                </main>
            </div>
        </div>
    );
}
