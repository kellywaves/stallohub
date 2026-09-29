import { usePage } from '@inertiajs/react';

export function useCan(): (permission: string) => boolean {
    const { auth } = usePage<{ auth: { permissions: string[] } }>().props;

    return (permission) => auth.permissions?.includes(permission) ?? false;
}

export function useHasRole(): (role: string) => boolean {
    const { auth } = usePage<{ auth: { roles: string[] } }>().props;

    return (role) => auth.roles?.includes(role) ?? false;
}

export function useRiderIds(): string[] {
    const { auth } = usePage<{ auth: { rider_ids: string[] } }>().props;

    return auth.rider_ids ?? [];
}
