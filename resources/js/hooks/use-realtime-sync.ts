import { router, usePage } from '@inertiajs/react';
import { echo, echoIsConfigured } from '@laravel/echo-react';
import { useEffect, useRef } from 'react';
import type { Auth } from '@/types';

const RELOAD_DEBOUNCE_MS = 250;

export function useRealtimeSync(): void {
    const { props } = usePage<{ auth: Auth }>();
    const userId = props.auth?.user?.id;
    const departmentId = props.auth?.department?.id;
    const reloadTimerRef = useRef<number | null>(null);

    useEffect(() => {
        if (!userId || typeof window === 'undefined' || !echoIsConfigured()) {
            return;
        }

        let client: ReturnType<typeof echo>;
        try {
            client = echo();
        } catch {
            return;
        }

        const scheduleReload = () => {
            if (reloadTimerRef.current !== null) {
                window.clearTimeout(reloadTimerRef.current);
            }

            reloadTimerRef.current = window.setTimeout(() => {
                reloadTimerRef.current = null;
                router.reload({
                    preserveUrl: true,
                });
            }, RELOAD_DEBOUNCE_MS);
        };

        const userChannelName = `users.${userId}`;
        const userChannel = client.private(userChannelName);
        userChannel.listen('SecurityNotificationBroadcasted', scheduleReload);
        userChannel.listen('WorkflowSynchronized', scheduleReload);

        const deptChannelName = departmentId ? `departments.${departmentId}` : null;
        const deptChannel = deptChannelName ? client.private(deptChannelName) : null;
        if (deptChannel) {
            deptChannel.listen('WorkflowSynchronized', scheduleReload);
        }

        return () => {
            if (reloadTimerRef.current !== null) {
                window.clearTimeout(reloadTimerRef.current);
                reloadTimerRef.current = null;
            }
            userChannel.stopListening('SecurityNotificationBroadcasted', scheduleReload);
            userChannel.stopListening('WorkflowSynchronized', scheduleReload);
            client.leave(userChannelName);

            if (deptChannel && deptChannelName) {
                deptChannel.stopListening('WorkflowSynchronized', scheduleReload);
                client.leave(deptChannelName);
            }
        };
    }, [userId, departmentId]);
}
