import { Head, Link, usePage } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';
import { dashboard, login } from '@/routes';
import type { Auth } from '@/types';

export default function Welcome() {
    const { auth } = usePage<{ auth: Auth }>().props;

    return (
        <>
            <Head title="FINEX — Integrated Lending Management System" />
            <div className="flex min-h-screen flex-col bg-background text-foreground">
                <header className="border-b border-border bg-card">
                    <div className="mx-auto flex h-16 max-w-6xl items-center justify-between px-6">
                        <AppLogo />
                        <div>
                            {auth?.user ? (
                                <Button asChild size="sm">
                                    <Link href={dashboard()}>Open Dashboard</Link>
                                </Button>
                            ) : (
                                <Button asChild size="sm">
                                    <Link href={login()}>Sign In</Link>
                                </Button>
                            )}
                        </div>
                    </div>
                </header>

                <main className="mx-auto flex w-full max-w-4xl flex-1 flex-col items-center justify-center px-6 py-16 text-center">
                    <span className="mb-3 rounded-full bg-primary-subtle px-3 py-1 text-xs font-medium text-primary">
                        FINEX.PH Lending Solutions Corp.
                    </span>
                    <h1 className="text-3xl font-bold tracking-tight sm:text-4xl">
                        Integrated Lending Management System
                    </h1>
                    <p className="mt-4 max-w-2xl text-sm text-muted-foreground sm:text-base">
                        Enterprise modular monolith for credit assessment, compliance governance,
                        loan servicing, collections, and audit-ready financial operations.
                    </p>
                    <div className="mt-8">
                        {auth?.user ? (
                            <Button asChild size="lg">
                                <Link href={dashboard()}>Go to Dashboard</Link>
                            </Button>
                        ) : (
                            <Button asChild size="lg">
                                <Link href={login()}>Internal Staff Sign In</Link>
                            </Button>
                        )}
                    </div>
                </main>
            </div>
        </>
    );
}
