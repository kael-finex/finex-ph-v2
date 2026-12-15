import AppLogoIcon from '@/components/app-logo-icon';

export default function AppLogo({ compact = false }: { compact?: boolean }) {
    return (
        <div className="flex items-center gap-2.5">
            <AppLogoIcon className="size-8 shrink-0" />
            {!compact && (
                <div className="grid text-left leading-tight">
                    <span className="text-sm font-bold tracking-tight text-foreground">FINEX</span>
                    <span className="text-[10px] font-medium text-muted-foreground">Lending Solutions</span>
                </div>
            )}
        </div>
    );
}
