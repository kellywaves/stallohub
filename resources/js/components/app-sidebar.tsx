import { Link } from '@inertiajs/react';
import {
    Building2,
    ClipboardList,
    Contact,
    History,
    Package,
    Tags,
    LayoutGrid,
    Shield,
    UserRoundCog,
    Users,
    CreditCard,
    TicketPercent,
    HandCoins,
    Landmark,
    LifeBuoy,
    ReceiptText,
    BadgeCheck,
    Megaphone,
    MessageSquareText,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard, help } from '@/routes';
import { index as adminBusinessesIndex } from '@/routes/admin/businesses';
import { index as adminOrdersIndex } from '@/routes/admin/orders';
import { index as adminPaymentsIndex } from '@/routes/admin/payments';
import { index as adminOrderPayoutsIndex } from '@/routes/admin/order-payouts';
import { index as adminBroadcastsIndex } from '@/routes/admin/broadcasts';
import { index as adminSenderIdsIndex } from '@/routes/admin/sender-ids';
import { index as adminSubscriptionPaymentsIndex } from '@/routes/admin/subscription-payments';
import { index as categoriesIndex } from '@/routes/categories';
import { index as couponsIndex } from '@/routes/coupons';
import { index as broadcastsIndex } from '@/routes/broadcasts';
import { index as customersIndex } from '@/routes/customers';
import { index as inventoryIndex } from '@/routes/inventory';
import { index as ordersIndex } from '@/routes/orders';
import { index as paymentsIndex } from '@/routes/payments';
import { index as productsIndex } from '@/routes/products';
import { index as rolesIndex } from '@/routes/roles';
import { index as teamMembersIndex } from '@/routes/team/members';
import { index as usersIndex } from '@/routes/users';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Orders',
        href: ordersIndex(),
        icon: ClipboardList,
        permission: 'orders:view',
        requiresBusiness: true,
    },
    {
        title: 'Coupons',
        href: couponsIndex(),
        icon: TicketPercent,
        permission: 'coupons:view',
        requiresBusiness: true,
    },
    {
        title: 'Payments',
        href: paymentsIndex(),
        icon: CreditCard,
        permission: 'payments:view',
        requiresBusiness: true,
    },
    {
        title: 'Customers',
        href: customersIndex(),
        icon: Contact,
        permission: 'customers:view',
        requiresBusiness: true,
    },
    {
        title: 'Messages',
        href: broadcastsIndex(),
        icon: MessageSquareText,
        permission: 'broadcasts:view',
        requiresBusiness: true,
    },
    {
        title: 'Team',
        href: teamMembersIndex(),
        icon: UserRoundCog,
        permission: 'members:view',
        requiresBusiness: true,
    },
    {
        title: 'Categories',
        href: categoriesIndex(),
        icon: Tags,
        permission: 'categories:view',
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
        title: 'Inventory',
        href: inventoryIndex(),
        icon: History,
        permission: 'products:view',
        requiresBusiness: true,
    },
    {
        title: 'Roles',
        href: rolesIndex(),
        icon: Shield,
        permission: 'roles:view',
    },
    {
        title: 'Users',
        href: usersIndex(),
        icon: Users,
        permission: 'users:view',
    },
    {
        title: 'Businesses',
        href: adminBusinessesIndex(),
        icon: Building2,
        superAdminOnly: true,
    },
    {
        title: 'All orders',
        href: adminOrdersIndex(),
        icon: ClipboardList,
        superAdminOnly: true,
    },
    {
        title: 'All payments',
        href: adminPaymentsIndex(),
        icon: Landmark,
        superAdminOnly: true,
    },
    {
        title: 'Subscription payments',
        href: adminSubscriptionPaymentsIndex(),
        icon: ReceiptText,
        superAdminOnly: true,
    },
    {
        title: 'Vendor payouts',
        href: adminOrderPayoutsIndex(),
        icon: HandCoins,
        superAdminOnly: true,
    },
    {
        title: 'Broadcasts',
        href: adminBroadcastsIndex(),
        icon: Megaphone,
        superAdminOnly: true,
    },
    {
        title: 'Sender IDs',
        href: adminSenderIdsIndex(),
        icon: BadgeCheck,
        superAdminOnly: true,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Help & support',
        href: help(),
        icon: LifeBuoy,
    },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
