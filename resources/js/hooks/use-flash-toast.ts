import { router } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { toast } from 'sonner';
import type { FlashToast } from '@/types/ui';

type SharedFlashProps = {
    flash?: {
        status?: string | null;
        error?: string | null;
        toast?: FlashToast | null;
    };
};

export function useFlashToast(): void {
    const lastToastKey = useRef<string | null>(null);

    const announce = (flash?: SharedFlashProps['flash']): void => {
        const data = flash?.toast;
        const type = data?.type ?? (flash?.error ? 'error' : flash?.status ? 'success' : null);
        const message = data?.message ?? flash?.error ?? flash?.status ?? null;

        if (!type || !message) {
            return;
        }

        const key = `${type}:${message}`;
        if (lastToastKey.current === key) {
            return;
        }

        lastToastKey.current = key;
        toast[type](message);
    };

    useEffect(() => {
        return router.on('flash', (event) => {
            const flash = (event as CustomEvent).detail?.flash;
            announce(flash);
        });
    }, []);

    useEffect(() => {
        // Standard controller session flashes are available on the page carried
        // by Inertia's navigate event. This avoids requiring usePage() from the
        // global Toaster, which is rendered outside the Inertia page context.
        return router.on('navigate', (event) => {
            const page = (event as CustomEvent).detail?.page;
            announce(page?.props?.flash);
        });
    }, []);
}
