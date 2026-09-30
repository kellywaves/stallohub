import { router } from '@inertiajs/react';
import { Filter, Search, SlidersHorizontal, X } from 'lucide-react';
import { Fragment, useCallback, useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import EmptyTable from '@/components/empty-table';
import PaginatedPagination from '@/components/paginated-pagination';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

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

interface Column<T> {
    header: string | ReactNode;
    accessor?: keyof T;
    render?: (item: T) => ReactNode;
    className?: string;
    showOnMobile?: boolean;
    isPrimary?: boolean;
}

interface FilterOption {
    value: string;
    label: string;
}

interface FilterConfig {
    key: string;
    label: string;
    options: FilterOption[];
    value?: string | null;
}

interface DataTableWithSearchProps<T> {
    data: PaginatedData<T>;
    columns: Column<T>[];
    searchPlaceholder?: string;
    emptyMessage?: string;
    searchUrl: string;
    renderActions?: (item: T) => ReactNode;
    /** Replaces the generic phone card with the page's own, e.g. one tappable row per item. */
    renderMobileItem?: (item: T) => ReactNode;
    itemLabel: string;
    filters?: FilterConfig[];
}

function buildSearchUrl(
    baseSearchUrl: string,
    params: URLSearchParams,
): string {
    const url = new URL(baseSearchUrl, window.location.origin);

    params.forEach((value, key) => {
        url.searchParams.set(key, value);
    });

    return `${url.pathname}${url.search}`;
}

export default function DataTableWithSearch<T extends { id: number | string }>({
    data,
    columns,
    searchPlaceholder = 'Search...',
    emptyMessage = 'No data found',
    searchUrl,
    renderActions,
    renderMobileItem,
    itemLabel,
    filters = [],
}: DataTableWithSearchProps<T>) {
    const [searchValue, setSearchValue] = useState(() => {
        if (typeof window === 'undefined') {
            return '';
        }

        return new URLSearchParams(window.location.search).get('search') || '';
    });
    const [isFilterSheetOpen, setIsFilterSheetOpen] = useState(false);

    const debouncedSearch = useCallback(
        (value: string) => {
            const params = new URLSearchParams(window.location.search);

            if (value.trim()) {
                params.set('search', value);
            } else {
                params.delete('search');
            }

            params.delete('page');

            router.get(
                buildSearchUrl(searchUrl, params),
                {},
                {
                    preserveState: true,
                    preserveScroll: true,
                    replace: true,
                },
            );
        },
        [searchUrl],
    );

    useEffect(() => {
        const timeoutId = setTimeout(() => {
            debouncedSearch(searchValue);
        }, 300);

        return () => clearTimeout(timeoutId);
    }, [searchValue, debouncedSearch]);

    const clearSearch = () => {
        setSearchValue('');
    };

    const handlePerPageChange = (value: string) => {
        const params = new URLSearchParams(window.location.search);

        if (value !== '10') {
            params.set('per_page', value);
        } else {
            params.delete('per_page');
        }

        params.delete('page');

        router.get(
            buildSearchUrl(searchUrl, params),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const handleFilterChange = (filterKey: string, value: string) => {
        const params = new URLSearchParams(window.location.search);

        if (value && value !== 'all') {
            params.set(filterKey, value);
        } else {
            params.delete(filterKey);
        }

        params.delete('page');

        router.get(
            buildSearchUrl(searchUrl, params),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const clearAllFilters = () => {
        const params = new URLSearchParams(window.location.search);

        params.delete('search');
        setSearchValue('');

        filters.forEach((filter) => {
            params.delete(filter.key);
        });

        params.delete('page');

        router.get(
            buildSearchUrl(searchUrl, params),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );

        setIsFilterSheetOpen(false);
    };

    const hasActiveFilters =
        searchValue || filters.some((filter) => filter.value);
    const activeFilterCount = filters.filter((filter) => filter.value).length;

    const getMobileColumns = () => {
        const primaryColumn = columns.find((col) => col.isPrimary);
        const mobileColumns = columns.filter((col) => col.showOnMobile);

        if (mobileColumns.length > 0) {
            return primaryColumn
                ? [
                      primaryColumn,
                      ...mobileColumns.filter((col) => !col.isPrimary),
                  ]
                : mobileColumns;
        }

        return columns.slice(0, 3);
    };

    const mobileColumns = getMobileColumns();
    const primaryColumn = columns.find((col) => col.isPrimary) || columns[0];

    const renderColumnValue = (item: T, column: Column<T>) => {
        if (column.render) {
            return column.render(item);
        }

        if (column.accessor) {
            return String(item[column.accessor] ?? '');
        }

        return null;
    };

    return (
        <div className="flex flex-col gap-4">
            <div className="flex flex-col gap-3">
                <div className="relative w-full">
                    <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={searchValue}
                        onChange={(e) => setSearchValue(e.target.value)}
                        placeholder={searchPlaceholder}
                        className="pr-10 pl-10"
                    />
                    {searchValue && (
                        <button
                            onClick={clearSearch}
                            className="absolute top-1/2 right-3 -translate-y-1/2 text-muted-foreground transition-colors hover:text-foreground"
                            type="button"
                        >
                            <X className="size-4" />
                        </button>
                    )}
                </div>

                {filters.length > 0 && (
                    <div className="flex items-center gap-2 md:hidden">
                        <Sheet
                            open={isFilterSheetOpen}
                            onOpenChange={setIsFilterSheetOpen}
                        >
                            <SheetTrigger asChild>
                                <Button variant="outline" className="flex-1">
                                    <SlidersHorizontal className="mr-2 size-4" />
                                    Filters
                                    {activeFilterCount > 0 && (
                                        <span className="ml-2 flex size-5 items-center justify-center rounded-full bg-primary text-xs text-primary-foreground">
                                            {activeFilterCount}
                                        </span>
                                    )}
                                </Button>
                            </SheetTrigger>
                            <SheetContent
                                side="bottom"
                                className="flex h-auto flex-col px-4"
                            >
                                <SheetHeader className="shrink-0">
                                    <SheetTitle>Filters</SheetTitle>
                                </SheetHeader>
                                <div className="flex-1 overflow-y-auto py-4">
                                    <div className="flex flex-col gap-4">
                                        {filters.map((filter) => (
                                            <div
                                                key={filter.key}
                                                className="flex flex-col gap-2"
                                            >
                                                <label className="text-sm font-medium">
                                                    {filter.label}
                                                </label>
                                                <Select
                                                    value={
                                                        filter.value || 'all'
                                                    }
                                                    onValueChange={(value) =>
                                                        handleFilterChange(
                                                            filter.key,
                                                            value,
                                                        )
                                                    }
                                                >
                                                    <SelectTrigger className="w-full">
                                                        <SelectValue
                                                            placeholder={`Select ${filter.label}`}
                                                        />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="all">
                                                            All {filter.label}
                                                        </SelectItem>
                                                        {filter.options.map(
                                                            (option) => (
                                                                <SelectItem
                                                                    key={
                                                                        option.value
                                                                    }
                                                                    value={
                                                                        option.value
                                                                    }
                                                                >
                                                                    {
                                                                        option.label
                                                                    }
                                                                </SelectItem>
                                                            ),
                                                        )}
                                                    </SelectContent>
                                                </Select>
                                            </div>
                                        ))}
                                    </div>
                                </div>
                                {hasActiveFilters && (
                                    <div className="shrink-0 border-t pt-4 pb-2">
                                        <Button
                                            variant="outline"
                                            onClick={clearAllFilters}
                                            className="w-full"
                                        >
                                            <X className="mr-2 size-4" />
                                            Clear all filters
                                        </Button>
                                    </div>
                                )}
                            </SheetContent>
                        </Sheet>

                        {hasActiveFilters && (
                            <Button
                                variant="ghost"
                                size="icon"
                                onClick={clearAllFilters}
                            >
                                <X className="size-4" />
                            </Button>
                        )}
                    </div>
                )}

                {filters.length > 0 && (
                    <div className="hidden flex-wrap items-center gap-2 md:flex">
                        {filters.map((filter) => (
                            <Select
                                key={filter.key}
                                value={filter.value || 'all'}
                                onValueChange={(value) =>
                                    handleFilterChange(filter.key, value)
                                }
                            >
                                <SelectTrigger className="w-[180px]">
                                    <Filter className="mr-2 size-4" />
                                    <SelectValue placeholder={filter.label} />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        All {filter.label}
                                    </SelectItem>
                                    {filter.options.map((option) => (
                                        <SelectItem
                                            key={option.value}
                                            value={option.value}
                                        >
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        ))}
                        {hasActiveFilters && (
                            <Button
                                variant="ghost"
                                size="sm"
                                onClick={clearAllFilters}
                            >
                                <X className="mr-1 size-4" />
                                Clear filters
                            </Button>
                        )}
                    </div>
                )}
            </div>

            {data.data.length === 0 ? (
                <div className="border border-sidebar-border/70 bg-card p-8 dark:border-sidebar-border">
                    <EmptyTable description={emptyMessage} />
                </div>
            ) : (
                <>
                    <div className="flex flex-col gap-3 md:hidden">
                        {data.data.map((item) =>
                            renderMobileItem ? (
                                <Fragment key={item.id}>
                                    {renderMobileItem(item)}
                                </Fragment>
                            ) : (
                                <Card
                                    key={item.id}
                                    className="overflow-hidden shadow-none"
                                >
                                    <CardContent className="p-4">
                                        <div className="mb-3 flex items-start justify-between gap-2">
                                            <div className="font-medium">
                                                {renderColumnValue(
                                                    item,
                                                    primaryColumn,
                                                )}
                                            </div>
                                            {renderActions && (
                                                <div className="flex shrink-0 items-center gap-1">
                                                    {renderActions(item)}
                                                </div>
                                            )}
                                        </div>

                                        <div className="space-y-2 text-sm">
                                            {mobileColumns
                                                .filter(
                                                    (col) =>
                                                        col !== primaryColumn,
                                                )
                                                .map((column, index) => (
                                                    <div
                                                        key={index}
                                                        className="flex items-center justify-between gap-2"
                                                    >
                                                        <span className="text-muted-foreground">
                                                            {typeof column.header ===
                                                            'string'
                                                                ? column.header
                                                                : ''}
                                                        </span>
                                                        <span className="text-right">
                                                            {renderColumnValue(
                                                                item,
                                                                column,
                                                            )}
                                                        </span>
                                                    </div>
                                                ))}
                                        </div>
                                    </CardContent>
                                </Card>
                            ),
                        )}
                    </div>

                    <div className="hidden border border-sidebar-border/70 bg-card md:block dark:border-sidebar-border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    {columns.map((column, index) => (
                                        <TableHead
                                            key={index}
                                            className={column.className}
                                        >
                                            {column.header}
                                        </TableHead>
                                    ))}
                                    {renderActions && (
                                        <TableHead className="text-right">
                                            Actions
                                        </TableHead>
                                    )}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {data.data.map((item) => (
                                    <TableRow key={item.id}>
                                        {columns.map((column, index) => (
                                            <TableCell
                                                key={index}
                                                className={column.className}
                                            >
                                                {renderColumnValue(
                                                    item,
                                                    column,
                                                )}
                                            </TableCell>
                                        ))}
                                        {renderActions && (
                                            <TableCell className="text-right">
                                                <div className="flex items-center justify-end gap-2">
                                                    {renderActions(item)}
                                                </div>
                                            </TableCell>
                                        )}
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                </>
            )}

            {data.data.length > 0 && (
                <div className="flex flex-col gap-4 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="text-center text-sm text-muted-foreground sm:text-left">
                        Showing {(data.current_page - 1) * data.per_page + 1}-
                        {Math.min(
                            data.current_page * data.per_page,
                            data.total,
                        )}{' '}
                        of {data.total} {itemLabel}
                    </div>

                    <div className="flex flex-col items-center gap-3 sm:flex-row sm:gap-4">
                        <div className="hidden items-center gap-2 sm:flex">
                            <span className="text-sm whitespace-nowrap text-muted-foreground">
                                Per page:
                            </span>
                            <Select
                                value={String(data.per_page)}
                                onValueChange={handlePerPageChange}
                            >
                                <SelectTrigger className="w-20">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="10">10</SelectItem>
                                    <SelectItem value="25">25</SelectItem>
                                    <SelectItem value="50">50</SelectItem>
                                    <SelectItem value="100">100</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        {data.last_page > 1 && (
                            <PaginatedPagination
                                links={data.links}
                                currentPage={data.current_page}
                                lastPage={data.last_page}
                            />
                        )}
                    </div>
                </div>
            )}
        </div>
    );
}
