import { Head, Link, router } from '@inertiajs/react';
import { ImageIcon, Pencil, Plus } from 'lucide-react';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import { FilterChips } from '@/components/mobile/filter-chips';
import { MobileFab } from '@/components/mobile/mobile-fab';
import ProductListCard from '@/components/products/product-list-card';
import ProductStockBadge from '@/components/products/product-stock-badge';
import type { Option, ProductListItem } from '@/components/products/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { useCan } from '@/lib/can';
import { useMoney } from '@/lib/money';
import {
    create as productsCreate,
    edit as productsEdit,
    index as productsIndex,
} from '@/routes/products';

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
    products: PaginatedData<ProductListItem>;
    categories: Option[];
    filters: Record<string, string>;
}

export default function ProductsIndex({
    products,
    categories,
    filters,
}: Props) {
    const can = useCan();
    const money = useMoney();

    const filterByCategory = (category: string) => {
        router.get(
            productsIndex.url(),
            { ...filters, category: category || undefined, page: undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    const columns = [
        {
            header: 'Product',
            render: (product: ProductListItem) => (
                <div className="flex min-w-0 items-center gap-3">
                    <div className="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-muted">
                        {product.cover_url ? (
                            <img
                                src={product.cover_url}
                                alt=""
                                className="size-full object-cover"
                            />
                        ) : (
                            <ImageIcon className="size-4 text-muted-foreground" />
                        )}
                    </div>
                    <div className="min-w-0">
                        <p className="truncate font-medium">{product.name}</p>
                        <p className="truncate text-xs text-muted-foreground">
                            {product.category}
                            {product.has_variations &&
                                ` · ${product.variations_count} options`}
                        </p>
                    </div>
                </div>
            ),
            isPrimary: true,
            showOnMobile: true,
        },
        {
            header: 'Price',
            render: (product: ProductListItem) => (
                <div className="text-sm">
                    <span className="font-medium">{money(product.price)}</span>
                    {product.compare_at_price && (
                        <span className="ml-2 text-xs text-muted-foreground line-through">
                            {money(product.compare_at_price)}
                        </span>
                    )}
                </div>
            ),
            showOnMobile: true,
            className: 'w-40',
        },
        {
            header: 'Stock',
            render: (product: ProductListItem) => (
                <ProductStockBadge product={product} />
            ),
            className: 'w-32',
        },
        {
            header: 'Status',
            render: (product: ProductListItem) =>
                product.status ? (
                    <Badge variant="secondary">Active</Badge>
                ) : (
                    <Badge variant="outline">Hidden</Badge>
                ),
            className: 'w-24',
        },
    ];

    return (
        <>
            <Head title="Products" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4 md:gap-6">
                {/* On phones the top bar carries the title and the floating button the action. */}
                <div className="hidden flex-wrap items-start justify-between gap-4 md:flex">
                    <Heading
                        title="Products"
                        description="What you sell, with prices, options and stock."
                    />

                    <div className="flex gap-2">
                        <NativeSelect
                            aria-label="Filter by category"
                            value={filters.category ?? ''}
                            onChange={(event) =>
                                filterByCategory(event.target.value)
                            }
                        >
                            <NativeSelectOption value="">
                                All categories
                            </NativeSelectOption>
                            {categories.map((category) => (
                                <NativeSelectOption
                                    key={category.value}
                                    value={category.value}
                                >
                                    {category.label}
                                </NativeSelectOption>
                            ))}
                        </NativeSelect>

                        {can('products:create') && (
                            <Button asChild>
                                <Link href={productsCreate()}>
                                    <Plus className="mr-2 size-4" />
                                    New product
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                <FilterChips
                    label="Filter by category"
                    allLabel="All categories"
                    options={categories}
                    value={filters.category ?? ''}
                    onChange={filterByCategory}
                    className="md:hidden"
                />

                <DataTableWithSearch
                    data={products}
                    columns={columns}
                    searchPlaceholder="Search products..."
                    searchUrl={productsIndex.url()}
                    itemLabel="products"
                    renderMobileItem={(product: ProductListItem) => (
                        <ProductListCard
                            product={product}
                            money={money}
                            canEdit={can('products:update')}
                        />
                    )}
                    emptyMessage={
                        categories.length === 0
                            ? 'Create a category first, then add products to it.'
                            : undefined
                    }
                    renderActions={
                        can('products:update')
                            ? (product: ProductListItem) => (
                                  <Button
                                      variant="ghost"
                                      size="icon-xs"
                                      title="Edit"
                                      asChild
                                  >
                                      <Link href={productsEdit(product.id)}>
                                          <Pencil className="size-4" />
                                      </Link>
                                  </Button>
                              )
                            : undefined
                    }
                />

                {can('products:create') && (
                    <MobileFab
                        href={productsCreate()}
                        icon={Plus}
                        label="New product"
                    />
                )}
            </div>
        </>
    );
}

ProductsIndex.layout = {
    breadcrumbs: [{ title: 'Products', href: productsIndex() }],
};
