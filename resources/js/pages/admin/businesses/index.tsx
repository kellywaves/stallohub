import { Form, Head, Link } from '@inertiajs/react';
import { Eye, LogIn, Plus } from 'lucide-react';
import UserImpersonationController from '@/actions/App/Http/Controllers/UserImpersonationController';
import BusinessStatusBadge from '@/components/admin/businesses/business-status-badge';
import type { BusinessListItem } from '@/components/admin/businesses/types';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    create as businessesCreate,
    index as businessesIndex,
    show as businessesShow,
} from '@/routes/admin/businesses';

interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
}

interface Props {
    businesses: PaginatedData<BusinessListItem>;
    filters: Record<string, string>;
    awaitingReview: number;
    statusOptions: Array<{ value: string; label: string }>;
}

export default function BusinessesIndex({
    businesses,
    filters,
    awaitingReview,
    statusOptions,
}: Props) {
    const columns = [
        {
            header: 'Business',
            render: (business: BusinessListItem) => (
                <div className="min-w-0">
                    <p className="truncate font-medium">{business.name}</p>
                    <p className="truncate text-xs text-muted-foreground">
                        {business.email}
                    </p>
                </div>
            ),
            isPrimary: true,
            showOnMobile: true,
        },
        {
            header: 'Status',
            render: (business: BusinessListItem) => (
                <BusinessStatusBadge status={business.status} />
            ),
            showOnMobile: true,
            className: 'w-28',
        },
        {
            header: 'Owner',
            render: (business: BusinessListItem) => {
                const invitation = business.invitations[0];

                if (business.owner) {
                    return (
                        <div className="min-w-0">
                            <p className="truncate text-sm font-medium">
                                {business.owner.name}
                            </p>
                            <p className="truncate text-xs text-muted-foreground">
                                {business.owner.email ?? business.owner.phone}
                            </p>
                        </div>
                    );
                }

                if (invitation) {
                    return (
                        <span className="text-sm text-muted-foreground">
                            Invited {invitation.email ?? invitation.phone}
                        </span>
                    );
                }

                return (
                    <span className="text-sm text-muted-foreground">
                        {business.members_count}{' '}
                        {business.members_count === 1 ? 'member' : 'members'}
                    </span>
                );
            },
        },
        {
            header: 'City',
            render: (business: BusinessListItem) => (
                <span className="text-sm text-muted-foreground">
                    {business.city ?? '—'}
                </span>
            ),
            className: 'w-32',
        },
    ];

    return (
        <>
            <Head title="Businesses" />

            <div className="flex h-full flex-1 flex-col gap-6 overflow-x-auto rounded-xl p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Businesses"
                        description="Onboard merchants and track their activation."
                    />

                    <Button asChild>
                        <Link href={businessesCreate()}>
                            <Plus className="mr-2 size-4" />
                            Onboard Business
                        </Link>
                    </Button>
                </div>

                {awaitingReview > 0 && filters.status !== 'under_review' && (
                    <Link
                        href={businessesIndex({
                            query: { status: 'under_review' },
                        })}
                        className="flex items-center justify-between gap-3 border border-sky-500/40 bg-sky-500/5 p-4 text-sm hover:bg-sky-500/10"
                    >
                        <span>
                            <strong>{awaitingReview}</strong>{' '}
                            {awaitingReview === 1
                                ? 'business is'
                                : 'businesses are'}{' '}
                            waiting for your review.
                        </span>
                        <span className="font-medium text-primary">
                            Review now →
                        </span>
                    </Link>
                )}

                <DataTableWithSearch
                    filters={[
                        {
                            key: 'status',
                            label: 'Status',
                            value: filters.status ?? null,
                            options: statusOptions,
                        },
                    ]}
                    data={businesses}
                    columns={columns}
                    searchPlaceholder="Search businesses..."
                    searchUrl={businessesIndex.url()}
                    itemLabel="businesses"
                    renderActions={(business: BusinessListItem) => (
                        <div className="flex items-center gap-1">
                            {business.owner?.can_be_impersonated && (
                                <Form
                                    action={
                                        UserImpersonationController.store({
                                            user: business.owner.id,
                                        }).url
                                    }
                                    method="post"
                                    className="contents"
                                >
                                    {({ processing }) => (
                                        <Button
                                            type="submit"
                                            variant="ghost"
                                            size="icon-xs"
                                            title={`Impersonate ${business.owner?.name}`}
                                            disabled={processing}
                                        >
                                            <LogIn className="size-4" />
                                        </Button>
                                    )}
                                </Form>
                            )}
                            <Button
                                variant="ghost"
                                size="icon-xs"
                                title="View"
                                asChild
                            >
                                <Link href={businessesShow(business.slug)}>
                                    <Eye className="size-4" />
                                </Link>
                            </Button>
                        </div>
                    )}
                />
            </div>
        </>
    );
}

BusinessesIndex.layout = {
    breadcrumbs: [
        {
            title: 'Businesses',
            href: businessesIndex(),
        },
    ],
};
