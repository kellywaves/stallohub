import { Head, setLayoutProps } from '@inertiajs/react';
import type { Option } from '@/components/admin/businesses/types';
import BusinessForm from '@/components/businesses/business-form';
import type { EditableBusiness } from '@/components/businesses/business-form';
import Heading from '@/components/heading';
import { Card, CardContent } from '@/components/ui/card';
import {
    edit as businessesEdit,
    index as businessesIndex,
    update as businessesUpdate,
} from '@/routes/admin/businesses';

export default function EditBusiness({
    business,
    businessTypes,
}: {
    business: EditableBusiness;
    businessTypes: Option[];
}) {
    // Nested, so phones show a back arrow and no tab bar, leaving room for the form's sticky Save.
    setLayoutProps({
        breadcrumbs: [
            { title: 'Businesses', href: businessesIndex() },
            { title: business.name, href: businessesEdit(business.slug) },
        ],
    });

    return (
        <>
            <Head title={`Edit ${business.name}`} />

            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
                <Heading
                    title={`Edit ${business.name}`}
                    description="Changes apply immediately. The business link stays the same."
                />

                <Card className="max-w-2xl">
                    <CardContent>
                        <BusinessForm
                            business={business}
                            businessTypes={businessTypes}
                            action={businessesUpdate.form(business.slug)}
                        />
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
