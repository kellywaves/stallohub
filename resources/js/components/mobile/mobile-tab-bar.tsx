import { Link } from '@inertiajs/react';
import {
    ClipboardList,
    Contact,
    LayoutGrid,
    Menu,
    Package,
} from 'lucide-react';
import { useSidebar } from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useVisibleNavItems } from '@/hooks/use-visible-nav-items';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import { index as customersIndex } from '@/routes/customers';
import { index as ordersIndex } from '@/routes/orders';
import { index as productsIndex } from '@/routes/products';
import type { NavItem } from '@/types';

/** The sections staff open most on a phone; everything else stays under "More". */
const tabs: NavItem[] = [
    { title: 'Home', href: dashboard(), icon: LayoutGrid },
    {
        title: 'Orders',
        href: ordersIndex(),
        icon: ClipboardList,
        permission: 'orders:view',
        requiresBusiness: true,
    },
    {
        title: 'Products',
        href: productsIndex(),
        icon: Package,
        permission: 'products:view',
        requiresBusiness: true,
    },
    {
        title: 'Customers',
        href: customersIndex(),
        icon: Contact,
        permission: 'customers:view',
        requiresBusiness: true,
    },
];

const itemClass =
    'flex flex-1 flex-col items-center justify-center gap-0.5 text-[11px] font-medium';

/**
 * Phone-only navigation pinned to the bottom of every business page. "More" opens the full sidebar.
 * A spacer the bar's height keeps the end of the page from hiding behind it.
 */
export function MobileTabBar() {
    const visibleTabs = useVisibleNavItems(tabs);
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const { setOpenMobile } = useSidebar();

    return (
        <>
            <div
                aria-hidden
                className="h-[calc(4rem+env(safe-area-inset-bottom))] shrink-0 md:hidden"
            />
            <nav
                aria-label="Main"
                className="fixed inset-x-0 bottom-0 z-40 border-t bg-background/95 pb-[env(safe-area-inset-bottom)] backdrop-blur md:hidden"
            >
                <div className="flex h-16">
                    {visibleTabs.map((tab) => {
                        const isActive = isCurrentOrParentUrl(tab.href);

                        return (
                            <Link
                                key={tab.title}
                                href={tab.href}
                                prefetch
                                aria-current={isActive ? 'page' : undefined}
                                className={cn(
                                    itemClass,
                                    isActive
                                        ? 'text-primary'
                                        : 'text-muted-foreground',
                                )}
                            >
                                {tab.icon && <tab.icon className="size-5" />}
                                {tab.title}
                            </Link>
                        );
                    })}
                    <button
                        type="button"
                        onClick={() => setOpenMobile(true)}
                        className={cn(itemClass, 'text-muted-foreground')}
                    >
                        <Menu className="size-5" />
                        More
                    </button>
                </div>
            </nav>
        </>
    );
}
