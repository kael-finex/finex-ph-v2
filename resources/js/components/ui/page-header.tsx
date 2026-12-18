import { Link } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';
import type { ReactNode } from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

export function PageHeader({
    title,
    description,
    actions,
}: {
    title: string;
    description?: string;
    actions?: ReactNode;
}) {
    return (
        <div className="workspace-heading flex flex-wrap items-center justify-between gap-4 pb-2">
            <div>
                <h2 className="text-2xl font-bold tracking-tight text-foreground md:text-[28px]">
                    {title}
                </h2>
                {description && (
                    <p className="mt-0.5 text-sm text-muted-foreground">{description}</p>
                )}
            </div>
            {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
        </div>
    );
}

export function MetricCard({
    label,
    value,
    subtitle,
    href,
    linkLabel = 'Open',
}: {
    label: string;
    value: string | number;
    subtitle?: string;
    href?: string;
    linkLabel?: string;
}) {
    return (
        <Card className="workspace-metric rounded-xl border border-border bg-card shadow-none">
            <CardHeader className="flex flex-row items-center justify-between pb-2">
                <CardTitle className="text-sm font-medium text-muted-foreground">
                    {label}
                </CardTitle>
                {href && (
                    <Link
                        href={href}
                        className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:text-primary-hover"
                    >
                        {linkLabel}
                        <ArrowUpRight className="size-3.5" />
                    </Link>
                )}
            </CardHeader>
            <CardContent>
                <div className="text-3xl font-bold tracking-tight text-foreground tabular-nums">
                    {value}
                </div>
                {subtitle && (
                    <p className="mt-1 text-xs text-muted-foreground">{subtitle}</p>
                )}
            </CardContent>
        </Card>
    );
}

export function EmptyState({
    title,
    description,
    action,
}: {
    title: string;
    description: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center justify-center rounded-xl border border-dashed border-border bg-card px-6 py-10 text-center">
            <p className="text-sm font-medium text-foreground">{title}</p>
            <p className="mt-1 max-w-sm text-xs text-muted-foreground">{description}</p>
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}
