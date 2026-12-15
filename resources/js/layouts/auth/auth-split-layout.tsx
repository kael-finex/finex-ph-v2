import { Link } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    return (
        <div className="relative grid min-h-svh flex-col items-center justify-center bg-background lg:max-w-none lg:grid-cols-2">
            {/* Left Promotional Brand Panel */}
            <div className="relative hidden h-full min-h-svh items-center justify-center overflow-hidden border-r border-border bg-[#F4F8F6] p-6 dark:bg-[#121816] lg:flex">
                <Link href={home()} className="flex h-full max-h-[92vh] w-full items-center justify-center">
                    <img
                        src="/images/branding/finex-auth-banner.jpg"
                        alt="FINEX.PH Lending Solutions Corp. — Business Expansion Loan"
                        className="h-full max-h-[90vh] w-auto rounded-2xl object-contain shadow-sm"
                    />
                </Link>
            </div>

            {/* Right Auth Form Panel */}
            <div className="flex w-full items-center justify-center px-6 py-10 sm:px-8 lg:p-12">
                <div className="mx-auto flex w-full max-w-[400px] flex-col justify-center space-y-6">
                    <Link
                        href={home()}
                        className="flex items-center justify-center"
                    >
                        <AppLogo variant="full" size="lg" />
                    </Link>

                    <div className="flex flex-col items-center gap-1.5 text-center">
                        <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
                        {description && (
                            <p className="text-sm text-balance text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </div>

                    <div className="rounded-xl border border-border bg-card p-6 shadow-xs">
                        {children}
                    </div>
                </div>
            </div>
        </div>
    );
}
