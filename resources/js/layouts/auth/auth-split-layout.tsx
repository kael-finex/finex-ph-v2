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
        <div data-workspace="auth" className="flex min-h-dvh w-full bg-background">
            {/* Left Full-Height Corporate Hero Panel */}
            <div className="relative hidden h-dvh w-1/2 shrink-0 p-[20px] lg:block">
                <div className="relative h-full w-full overflow-hidden rounded-[25px]">
                    <img
                        src="/images/branding/finex-login-hero.webp"
                        alt="FINEX.PH business owner at fruit market"
                        className="absolute inset-0 h-full w-full object-cover object-center"
                    />
                    <div className="absolute inset-x-0 bottom-0 z-10 px-[40px] pb-[40px]">
                        <h2 className="text-[36px] leading-[1.15] font-bold tracking-tight text-white xl:text-[42px]">
                            Empowering Businesses.
                            <br />
                            Building Better Futures.
                        </h2>
                        <p className="mt-3 max-w-xl text-[16px] leading-relaxed text-white/95 xl:text-[18px]">
                            Your trusted partner in business growth and financial solutions.
                        </p>
                    </div>
                </div>
            </div>

            {/* Right Authentication Panel */}
            <div className="flex min-h-dvh w-full items-center justify-center overflow-y-auto px-6 py-10 sm:px-8 lg:w-1/2 lg:px-12">
                <div className="mx-auto flex w-full max-w-[500px] flex-col justify-center space-y-6 rounded-xl border bg-card p-5 sm:p-9">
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
