import { Head, Link } from '@inertiajs/react';
import { Eye, Plus } from 'lucide-react';
import CustomerFormDialog from '@/components/customers/customer-form-dialog';
import CustomerListCard from '@/components/customers/customer-list-card';
import type { Customer } from '@/components/customers/types';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import { MobileFab } from '@/components/mobile/mobile-fab';
import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/can';
import {
    index as customersIndex,
    show as customersShow,
} from '@/routes/customers';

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
    customers: PaginatedData<Customer>;
    filters: Record<string, string>;
}

export default function CustomersIndex({ customers }: Props) {
    const can = useCan();

    const columns = [
        {
            header: 'Customer',
            render: (customer: Customer) => (
                <div className="min-w-0">
                    <p className="truncate font-medium">{customer.name}</p>
                    <p className="truncate text-xs text-muted-foreground">
                        {customer.phone}
                    </p>
                </div>
            ),
            isPrimary: true,
            showOnMobile: true,
        },
        {
            header: 'Location',
            render: (customer: Customer) => (
                <span className="text-sm text-muted-foreground">
                    {[customer.city, customer.region]
                        .filter(Boolean)
                        .join(', ') || '—'}
                </span>
            ),
        },
        {
            header: 'Orders',
            render: (customer: Customer) => (
                <span className="text-sm">{customer.orders_count ?? 0}</span>
            ),
            showOnMobile: true,
            className: 'w-20',
        },
    ];

    return (
        <>
            <Head title="Customers" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4 md:gap-6">
                {/* On phones the top bar carries the title and the floating button the action. */}
                <div className="hidden items-start justify-between gap-4 md:flex">
                    <Heading
                        title="Customers"
                        description="People who buy from you, found by phone number."
                    />

                    {can('customers:create') && (
                        <CustomerFormDialog>
                            <Button>
                                <Plus className="mr-2 size-4" />
                                New customer
                            </Button>
                        </CustomerFormDialog>
                    )}
                </div>

                <DataTableWithSearch
                    data={customers}
                    columns={columns}
                    searchPlaceholder="Search by name or phone..."
                    searchUrl={customersIndex.url()}
                    itemLabel="customers"
                    renderMobileItem={(customer: Customer) => (
                        <CustomerListCard customer={customer} />
                    )}
                    renderActions={(customer: Customer) => (
                        <Button
                            variant="ghost"
                            size="icon-xs"
                            title="View"
                            asChild
                        >
                            <Link href={customersShow(customer.id)}>
                                <Eye className="size-4" />
                            </Link>
                        </Button>
                    )}
                />

                {can('customers:create') && (
                    <CustomerFormDialog>
                        <MobileFab icon={Plus} label="New customer" />
                    </CustomerFormDialog>
                )}
            </div>
        </>
    );
}

CustomersIndex.layout = {
    breadcrumbs: [{ title: 'Customers', href: customersIndex() }],
};
