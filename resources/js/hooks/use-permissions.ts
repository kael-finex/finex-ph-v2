import { usePage } from '@inertiajs/react';
import type { Auth } from '@/types';

export function usePermissions() {
    const { auth } = usePage<{ auth: Auth }>().props;
    const permissions = auth?.permissions ?? [];
    const roles = auth?.roles ?? [];

    return {
        can: (permission: string): boolean => permissions.includes(permission),
        hasRole: (role: string): boolean => roles.includes(role),
        permissions,
        roles,
        department: auth?.department ?? null,
    };
}
