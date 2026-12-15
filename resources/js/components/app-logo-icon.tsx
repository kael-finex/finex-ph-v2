import type { ImgHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

export const FINEX_LOGO_ICON_PATH = '/images/branding/finex-logo-icon.webp';
export const FINEX_LOGO_FULL_PATH = '/images/branding/finex-logo-full.webp';

export default function AppLogoIcon({
    className,
    alt = 'FINEX.PH Emblem',
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src={FINEX_LOGO_ICON_PATH}
            alt={alt}
            className={cn('h-9 w-auto object-contain select-none', className)}
            draggable={false}
            {...props}
        />
    );
}
