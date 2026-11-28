import { Link } from '@inertiajs/react';
import type { PropsWithChildren } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { useCan, useCurrentBusiness } from '@/lib/can';
import { cn, toUrl } from '@/lib/utils';
import { dashboard } from '@/routes';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editBusiness } from '@/routes/business';
import { edit as editPayouts } from '@/routes/payouts';
import { edit as editSenderId } from '@/routes/sender-id';
import { edit } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { BreadcrumbItem, NavItem } from '@/types';

/**
 * Settings has no page above it, so on phones its back arrow leads home. Spread into each
 * settings page's `.layout` as `mobileBack`; it also hides the tab bar, freeing the bottom
 * edge for a sticky save.
 */
export const settingsMobileBack: BreadcrumbItem = {
    title: 'Home',
    href: dashboard(),
};

const sidebarNavItems: NavItem[] = [
    {
        title: 'Profile',
        href: edit(),
        icon: null,
    },
    {
        title: 'Security',
        href: editSecurity(),
        icon: null,
    },
    {
        title: 'Appearance',
        href: editAppearance(),
        icon: null,
    },
];

export default function SettingsLayout({ children }: PropsWithChildren) {
    const { isCurrentOrParentUrl } = useCurrentUrl();
    const can = useCan();
    const currentBusiness = useCurrentBusiness();

    const businessItems: NavItem[] = currentBusiness
        ? [
              ...(can('business:update')
                  ? [{ title: 'Business', href: editBusiness(), icon: null }]
                  : []),
              ...(can('business:payouts')
                  ? [{ title: 'Payouts', href: editPayouts(), icon: null }]
                  : []),
              ...(can('business:update')
                  ? [{ title: 'Sender ID', href: editSenderId(), icon: null }]
                  : []),
          ]
        : [];

    const navItems: NavItem[] = [
        ...sidebarNavItems.slice(0, 1),
        ...businessItems,
        ...sidebarNavItems.slice(1),
    ];

    // Phones: the top bar names the page, so the heading hides and the nav is a row of tabs that
    // scrolls sideways instead of a stack pushing the form down. lg: the vertical sidebar.
    return (
        <div className="px-4 py-4 md:py-6">
            <div className="hidden md:block">
                <Heading
                    title="Settings"
                    description="Manage your profile, business and account settings"
                />
            </div>

            <div className="flex flex-col lg:flex-row lg:space-x-12">
                <aside className="w-full max-w-xl lg:w-48">
                    <nav
                        className="-mx-4 flex gap-1 overflow-x-auto px-4 lg:mx-0 lg:flex-col lg:gap-0 lg:space-y-1 lg:overflow-visible lg:px-0"
                        aria-label="Settings"
                    >
                        {navItems.map((item, index) => {
                            const isActive = isCurrentOrParentUrl(item.href);

                            return (
                                <Button
                                    key={`${toUrl(item.href)}-${index}`}
                                    size="sm"
                                    variant="ghost"
                                    asChild
                                    className={cn(
                                        'shrink-0 lg:w-full lg:justify-start',
                                        { 'bg-muted': isActive },
                                    )}
                                >
                                    <Link
                                        href={item.href}
                                        aria-current={
                                            isActive ? 'page' : undefined
                                        }
                                    >
                                        {item.icon && (
                                            <item.icon className="h-4 w-4" />
                                        )}
                                        {item.title}
                                    </Link>
                                </Button>
                            );
                        })}
                    </nav>
                </aside>

                <Separator className="my-4 md:my-6 lg:hidden" />

                <div className="flex-1 md:max-w-2xl">
                    <section className="max-w-xl space-y-12">
                        {children}
                    </section>
                </div>
            </div>
        </div>
    );
}
