import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import { MobileTabBar } from '@/components/mobile/mobile-tab-bar';
import { MobileTopBar } from '@/components/mobile/mobile-top-bar';
import type { AppLayoutProps } from '@/types';

/**
 * The business app. On desktop: sidebar and breadcrumb header. On phones: a top bar with the
 * page title, and a bottom tab bar on top-level pages; nested pages (deeper breadcrumbs, or a
 * `mobileBack` target) show a back arrow instead.
 */
export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
    mobileBack,
}: AppLayoutProps) {
    const back =
        mobileBack ?? (breadcrumbs.length > 1 ? breadcrumbs.at(-2) : undefined);

    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar" className="min-w-0 overflow-x-clip">
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                <MobileTopBar title={breadcrumbs.at(-1)?.title} back={back} />
                {children}
                {back === undefined && <MobileTabBar />}
            </AppContent>
        </AppShell>
    );
}
