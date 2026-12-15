import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type PageContainerWidth = 'narrow' | 'standard' | 'wide' | 'full';

const widthClasses: Record<PageContainerWidth, string> = {
    narrow: 'mx-auto w-full max-w-4xl',
    standard: 'mx-auto w-full max-w-[1440px]',
    wide: 'mx-auto w-full max-w-[1680px]',
    full: 'w-full',
};

export function PageContainer({
    children,
    width = 'standard',
    className,
}: {
    children: ReactNode;
    width?: PageContainerWidth;
    className?: string;
}) {
    return <div className={cn(widthClasses[width], className)}>{children}</div>;
}
