import { useCan, useCurrentBusiness, useIsSuperAdmin } from '@/lib/can';
import type { NavItem } from '@/types';

/**
 * The navigation items this user may open: their permissions, super-admin-only entries, and
 * business pages only while they are working inside a business.
 */
export function useVisibleNavItems(items: NavItem[]): NavItem[] {
    const can = useCan();
    const isSuperAdmin = useIsSuperAdmin();
    const currentBusiness = useCurrentBusiness();

    return items.filter(
        (item) =>
            (!item.permission || can(item.permission)) &&
            (!item.superAdminOnly || isSuperAdmin) &&
            (!item.requiresBusiness || currentBusiness !== null),
    );
}
