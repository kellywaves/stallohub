import BusinessReviewBanner from '@/components/business-review-banner';
import ImpersonationBanner from '@/components/impersonation-banner';
import AppLayoutTemplate from '@/layouts/app/app-sidebar-layout';
import type { AppLayoutProps } from '@/types';

export default function AppLayout({
    breadcrumbs = [],
    mobileBack,
    children,
}: AppLayoutProps) {
    return (
        <AppLayoutTemplate breadcrumbs={breadcrumbs} mobileBack={mobileBack}>
            <BusinessReviewBanner />
            <ImpersonationBanner />
            {children}
        </AppLayoutTemplate>
    );
}
