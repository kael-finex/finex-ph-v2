import { FINEX_LOGO_FULL_PATH, FINEX_LOGO_ICON_PATH } from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

export type AppLogoVariant = 'icon' | 'full' | 'responsive';
export type AppLogoSize = 'sm' | 'md' | 'lg';

interface AppLogoProps {
    variant?: AppLogoVariant;
    size?: AppLogoSize;
    className?: string;
    alt?: string;
}

const iconSizeClasses: Record<AppLogoSize, string> = {
    sm: 'h-7 w-auto',
    md: 'h-9 w-auto',
    lg: 'h-11 w-auto',
};

const fullSizeClasses: Record<AppLogoSize, string> = {
    sm: 'h-8 w-auto max-w-[160px]',
    md: 'h-10 w-auto max-w-[200px]',
    lg: 'h-12 w-auto max-w-[240px]',
};

export default function AppLogo({
    variant = 'full',
    size = 'md',
    className,
    alt = 'FINEX.PH Lending Solutions Corp.',
}: AppLogoProps) {
    if (variant === 'icon') {
        return (
            <span className={cn('inline-flex shrink-0 items-center justify-center', className)}>
                <img
                    src={FINEX_LOGO_ICON_PATH}
                    alt={alt}
                    className={cn('object-contain select-none', iconSizeClasses[size])}
                    draggable={false}
                />
            </span>
        );
    }

    if (variant === 'responsive') {
        return (
            <span className={cn('inline-flex shrink-0 items-center', className)}>
                <img
                    src={FINEX_LOGO_ICON_PATH}
                    alt={alt}
                    className={cn('object-contain select-none md:hidden', iconSizeClasses[size])}
                    draggable={false}
                />
                <span className="hidden items-center md:inline-flex dark:rounded-lg dark:bg-white/95 dark:px-2.5 dark:py-1 dark:ring-1 dark:ring-white/15">
                    <img
                        src={FINEX_LOGO_FULL_PATH}
                        alt={alt}
                        className={cn('object-contain select-none', fullSizeClasses[size])}
                        draggable={false}
                    />
                </span>
            </span>
        );
    }

    return (
        <span
            className={cn(
                'inline-flex shrink-0 items-center dark:rounded-lg dark:bg-white/95 dark:px-2.5 dark:py-1 dark:ring-1 dark:ring-white/15',
                className,
            )}
        >
            <img
                src={FINEX_LOGO_FULL_PATH}
                alt={alt}
                className={cn('object-contain select-none', fullSizeClasses[size])}
                draggable={false}
            />
        </span>
    );
}
