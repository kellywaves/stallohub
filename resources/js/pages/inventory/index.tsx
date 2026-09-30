import { Head, Link, router } from '@inertiajs/react';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import StockMovementCard, {
    QuantityChange,
} from '@/components/inventory/stock-movement-card';
import type { StockMovement } from '@/components/inventory/stock-movement-card';
import { Badge } from '@/components/ui/badge';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { index as inventoryIndex } from '@/routes/inventory';
import { show as ordersShow } from '@/routes/orders';
import { edit as productsEdit } from '@/routes/products';

type Option = { value: string; label: string };

type Transaction = StockMovement;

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
    transactions: PaginatedData<Transaction>;
    filters: Record<string, string>;
    typeOptions: Option[];
    productOptions: Option[];
}

export default function InventoryIndex({
    transactions,
    filters,
    typeOptions,
    productOptions,
}: Props) {
    const applyFilter = (key: string, value: string) => {
        router.get(
            inventoryIndex.url(),
            { ...filters, [key]: value || undefined, page: undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const columns = [
        {
            header: 'Product',
            render: (transaction: Transaction) => (
                <div className="min-w-0">
                    {transaction.product.deleted ? (
                        <p className="truncate font-medium text-muted-foreground">
                            {transaction.product.name} (deleted)
                        </p>
                    ) : (
                        <Link
                            href={productsEdit(transaction.product.id)}
                            className="truncate font-medium hover:underline"
                        >
                            {transaction.product.name}
                        </Link>
                    )}
                    <p className="truncate text-xs text-muted-foreground">
                        {new Date(transaction.created_at).toLocaleString()}
                        {transaction.variation && ` · ${transaction.variation}`}
                    </p>
                </div>
            ),
            isPrimary: true,
            showOnMobile: true,
        },
        {
            header: 'Type',
            render: (transaction: Transaction) => (
                <Badge variant="outline">{transaction.type_label}</Badge>
            ),
            showOnMobile: true,
            className: 'w-32',
        },
        {
            header: 'Qty',
            render: (transaction: Transaction) => (
                <QuantityChange quantity={transaction.quantity} />
            ),
            showOnMobile: true,
            className: 'w-20',
        },
        {
            header: 'Reason',
            render: (transaction: Transaction) => (
                <div className="min-w-0 text-sm">
                    {transaction.reference ? (
                        <Link
                            href={ordersShow(transaction.reference.id)}
                            className="font-medium hover:underline"
                        >
                            {transaction.reference.label}
                        </Link>
                    ) : null}
                    {transaction.notes && (
                        <p className="truncate text-muted-foreground">
                            {transaction.notes}
                        </p>
                    )}
                    {!transaction.reference && !transaction.notes && (
                        <span className="text-muted-foreground">—</span>
                    )}
                </div>
            ),
        },
        {
            header: 'By',
            render: (transaction: Transaction) => (
                <span className="text-sm text-muted-foreground">
                    {transaction.by ?? 'System'}
                </span>
            ),
            className: 'w-36',
        },
    ];

    return (
        <>
            <Head title="Inventory" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4 md:gap-6">
                {/* On phones the top bar carries the title. */}
                <div className="hidden md:block">
                    <Heading
                        title="Inventory"
                        description="Every stock movement: deliveries, adjustments, and stock held or sold by orders."
                    />
                </div>

                <div className="grid grid-cols-2 gap-2 md:flex md:flex-wrap">
                    <NativeSelect
                        aria-label="Filter by type"
                        className="w-full md:w-fit"
                        value={filters.type ?? ''}
                        onChange={(event) =>
                            applyFilter('type', event.target.value)
                        }
                    >
                        <NativeSelectOption value="">
                            All types
                        </NativeSelectOption>
                        {typeOptions.map((option) => (
                            <NativeSelectOption
                                key={option.value}
                                value={option.value}
                            >
                                {option.label}
                            </NativeSelectOption>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        aria-label="Filter by product"
                        className="w-full md:w-fit"
                        value={filters.product ?? ''}
                        onChange={(event) =>
                            applyFilter('product', event.target.value)
                        }
                    >
                        <NativeSelectOption value="">
                            All products
                        </NativeSelectOption>
                        {productOptions.map((option) => (
                            <NativeSelectOption
                                key={option.value}
                                value={option.value}
                            >
                                {option.label}
                            </NativeSelectOption>
                        ))}
                    </NativeSelect>
                </div>

                <DataTableWithSearch
                    data={transactions}
                    columns={columns}
                    searchPlaceholder="Search product or notes..."
                    searchUrl={inventoryIndex.url()}
                    itemLabel="stock movements"
                    emptyMessage="No stock movements yet."
                    renderMobileItem={(transaction: Transaction) => (
                        <StockMovementCard movement={transaction} />
                    )}
                />
            </div>
        </>
    );
}

InventoryIndex.layout = {
    breadcrumbs: [{ title: 'Inventory', href: inventoryIndex() }],
};
