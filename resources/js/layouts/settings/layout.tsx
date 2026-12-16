import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import Heading from '@/components/heading';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { usePermissions } from '@/hooks/use-permissions';
import { cn, toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const { can } = usePermissions();

    const tabs: NavItem[] = [
        { title: 'Profile', href: edit(), icon: null },
        { title: 'Security', href: editSecurity(), icon: null },
        { title: 'Appearance', href: editAppearance(), icon: null },
        ...(can('industries.manage')
            ? [{ title: 'Industry Rules', href: '/settings/lending/industries', icon: null }]
            : []),
    ];

    return (
        <div className="flex w-full flex-1 flex-col gap-5 px-6 py-5">
            <div className="space-y-4">
                <Heading
                    title="Settings"
                    description="Manage your profile, security, appearance, and lending configuration"
                />

                <nav
                    aria-label="Settings"
                    className="flex flex-wrap items-center gap-1 border-b border-border"
                >
                    {tabs.map((item, index) => {
                        const active = isCurrentOrParentUrl(item.href);
                        return (
                            <Link
                                key={`${toUrl(item.href)}-${index}`}
                                href={item.href}
                                className={cn(
                                    '-mb-px border-b-2 px-3.5 py-2 text-sm font-medium transition-colors',
                                    active
                                        ? 'border-primary text-primary'
                                        : 'border-transparent text-muted-foreground hover:border-border hover:text-foreground',
                                )}
                            >
                                {item.title}
                            </Link>
                        );
                    })}
                </nav>
            </div>

            <div className="w-full flex-1">
                {children}
            </div>
        </div>
    );
}
