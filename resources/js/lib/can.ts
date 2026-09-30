import { usePage } from '@inertiajs/react';

export function useCan(): (permission: string) => boolean {
    const { auth } = usePage<{ auth: { permissions: string[] } }>().props;

    return (permission) => auth.permissions?.includes(permission) ?? false;
}

export function useHasRole(): (role: string) => boolean {
    const { auth } = usePage<{ auth: { roles: string[] } }>().props;

    return (role) => auth.roles?.includes(role) ?? false;
}

export function useIsSuperAdmin(): boolean {
    const { auth } = usePage<{ auth: { is_super_admin?: boolean } }>().props;

    return auth.is_super_admin ?? false;
}

export type CurrentBusiness = {
    id: string;
    name: string;
    currency: string | null;
    status: string;
    status_label: string;
    review_note: string | null;
};

export function useCurrentBusiness(): CurrentBusiness | null {
    const { auth } = usePage<{
        auth: { current_business?: CurrentBusiness | null };
    }>().props;

    return auth.current_business ?? null;
}

export function useRiderIds(): string[] {
    const { auth } = usePage<{ auth: { rider_ids: string[] } }>().props;

    return auth.rider_ids ?? [];
}
