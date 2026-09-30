import { Head } from '@inertiajs/react';
import type { Option } from '@/components/admin/businesses/types';
import BusinessForm from '@/components/businesses/business-form';
import StoreLinkCard from '@/components/businesses/store-link-card';
import type { EditableBusiness } from '@/components/businesses/business-form';
import Heading from '@/components/heading';
import { settingsMobileBack } from '@/layouts/settings/layout';
import { edit, update } from '@/routes/business';

export default function BusinessSettings({
    business,
    businessTypes,
    storeUrl,
}: {
    business: EditableBusiness;
    businessTypes: Option[];
    storeUrl: string;
}) {
    return (
        <>
            <Head title="Business settings" />

            <h1 className="sr-only">Business settings</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Business"
                    description="Update how your business appears to customers and where it is located"
                />

                <StoreLinkCard url={storeUrl} businessName={business.name} />

                <BusinessForm
                    business={business}
                    businessTypes={businessTypes}
                    action={update.form()}
                />
            </div>
        </>
    );
}

BusinessSettings.layout = {
    mobileBack: settingsMobileBack,
    breadcrumbs: [
        {
            title: 'Business settings',
            href: edit(),
        },
    ],
};
