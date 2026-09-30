import { Head, Link } from "@inertiajs/react";
import { Eye, Plus } from "lucide-react";
import BusinessStatusBadge from "@/components/admin/businesses/business-status-badge";
import type { BusinessListItem } from "@/components/admin/businesses/types";
import DataTableWithSearch from "@/components/data-table-with-search";
import Heading from "@/components/heading";
import { Button } from "@/components/ui/button";
import {
    create as businessesCreate,
    index as businessesIndex,
    show as businessesShow,
} from "@/routes/admin/businesses";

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
}

export default function BusinessesIndex({ businesses }: Props) {
    const columns = [
        {
            header: "Business",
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
            header: "Status",
            render: (business: BusinessListItem) => (
                <BusinessStatusBadge status={business.status} />
            ),
            showOnMobile: true,
            className: "w-28",
        },
        {
            header: "Owner",
            render: (business: BusinessListItem) => {
                const invitation = business.invitations[0];

                if (invitation) {
                    return (
                        <span className="text-sm text-muted-foreground">
                            Invited {invitation.email}
                        </span>
                    );
                }

                return (
                    <span className="text-sm text-muted-foreground">
                        {business.members_count}{" "}
                        {business.members_count === 1 ? "member" : "members"}
                    </span>
                );
            },
        },
        {
            header: "City",
            render: (business: BusinessListItem) => (
                <span className="text-sm text-muted-foreground">
                    {business.city ?? "—"}
                </span>
            ),
            className: "w-32",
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

                <DataTableWithSearch
                    data={businesses}
                    columns={columns}
                    searchPlaceholder="Search businesses..."
                    searchUrl={businessesIndex.url()}
                    itemLabel="businesses"
                    renderActions={(business: BusinessListItem) => (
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
                    )}
                />
            </div>
        </>
    );
}

BusinessesIndex.layout = {
    breadcrumbs: [
        {
            title: "Businesses",
            href: businessesIndex(),
        },
    ],
};
