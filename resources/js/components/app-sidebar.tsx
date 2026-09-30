import { Link } from "@inertiajs/react";
import {
    BookOpen,
    Building2,
    FolderGit2,
    Tags,
    LayoutGrid,
    Shield,
    UserRoundCog,
    Users,
} from "lucide-react";
import AppLogo from "@/components/app-logo";
import { NavFooter } from "@/components/nav-footer";
import { NavMain } from "@/components/nav-main";
import { NavUser } from "@/components/nav-user";
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from "@/components/ui/sidebar";
import { dashboard } from "@/routes";
import { index as adminBusinessesIndex } from "@/routes/admin/businesses";
import { index as categoriesIndex } from "@/routes/categories";
import { index as rolesIndex } from "@/routes/roles";
import { index as teamMembersIndex } from "@/routes/team/members";
import { index as usersIndex } from "@/routes/users";
import type { NavItem } from "@/types";

const mainNavItems: NavItem[] = [
    {
        title: "Dashboard",
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: "Team",
        href: teamMembersIndex(),
        icon: UserRoundCog,
        permission: "members:view",
        requiresBusiness: true,
    },
    {
        title: "Categories",
        href: categoriesIndex(),
        icon: Tags,
        permission: "categories:view",
        requiresBusiness: true,
    },
    {
        title: "Roles",
        href: rolesIndex(),
        icon: Shield,
        permission: "roles:view",
    },
    {
        title: "Users",
        href: usersIndex(),
        icon: Users,
        permission: "users:view",
    },
    {
        title: "Businesses",
        href: adminBusinessesIndex(),
        icon: Building2,
        superAdminOnly: true,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: "Repository",
        href: "https://github.com/laravel/react-starter-kit",
        icon: FolderGit2,
    },
    {
        title: "Documentation",
        href: "https://laravel.com/docs/starter-kits#react",
        icon: BookOpen,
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
