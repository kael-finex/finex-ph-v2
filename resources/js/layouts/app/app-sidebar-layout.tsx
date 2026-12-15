import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { NavigationRail } from '@/components/navigation-rail';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    return (
        <div className="flex min-h-screen w-full bg-background text-foreground">
            <NavigationRail />
            <div className="flex min-w-0 flex-1 flex-col overflow-x-clip">
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                <main className="mx-auto flex w-full max-w-[1440px] flex-1 flex-col">
                    {children}
                </main>
            </div>
        </div>
    );
}
