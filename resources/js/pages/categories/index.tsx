import { Head } from '@inertiajs/react';
import { ImageIcon, Pencil, Plus, Trash2 } from 'lucide-react';
import CategoryFormDialog from '@/components/categories/category-form-dialog';
import CategoryListCard from '@/components/categories/category-list-card';
import DeleteCategoryDialog from '@/components/categories/delete-category-dialog';
import type { Category } from '@/components/categories/types';
import DataTableWithSearch from '@/components/data-table-with-search';
import Heading from '@/components/heading';
import { MobileFab } from '@/components/mobile/mobile-fab';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/can';
import { index as categoriesIndex } from '@/routes/categories';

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
    categories: PaginatedData<Category>;
    filters: Record<string, string>;
}

export default function CategoriesIndex({ categories }: Props) {
    const can = useCan();

    const columns = [
        {
            header: 'Category',
            render: (category: Category) => (
                <div className="flex min-w-0 items-center gap-3">
                    <div className="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-md border bg-muted">
                        {category.thumb_url ? (
                            <img
                                src={category.thumb_url}
                                alt=""
                                className="size-full object-cover"
                            />
                        ) : (
                            <ImageIcon className="size-4 text-muted-foreground" />
                        )}
                    </div>
                    <div className="min-w-0">
                        <p className="truncate font-medium">{category.name}</p>
                        {category.description && (
                            <p className="truncate text-xs text-muted-foreground">
                                {category.description}
                            </p>
                        )}
                    </div>
                </div>
            ),
            isPrimary: true,
            showOnMobile: true,
        },
        {
            header: 'Status',
            render: (category: Category) =>
                category.status ? (
                    <Badge variant="secondary">Visible</Badge>
                ) : (
                    <Badge variant="outline">Hidden</Badge>
                ),
            showOnMobile: true,
            className: 'w-28',
        },
        {
            header: 'Order',
            render: (category: Category) => (
                <span className="text-sm text-muted-foreground">
                    {category.sort_order}
                </span>
            ),
            className: 'w-20',
        },
    ];

    return (
        <>
            <Head title="Categories" />

            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4 md:gap-6">
                {/* On phones the top bar carries the title and the floating button the action. */}
                <div className="hidden items-start justify-between gap-4 md:flex">
                    <Heading
                        title="Categories"
                        description="Group your products so customers can find them."
                    />

                    {can('categories:create') && (
                        <CategoryFormDialog>
                            <Button>
                                <Plus className="mr-2 size-4" />
                                New category
                            </Button>
                        </CategoryFormDialog>
                    )}
                </div>

                <DataTableWithSearch
                    data={categories}
                    columns={columns}
                    searchPlaceholder="Search categories..."
                    searchUrl={categoriesIndex.url()}
                    itemLabel="categories"
                    renderMobileItem={(category: Category) => (
                        <CategoryListCard
                            category={category}
                            canEdit={can('categories:update')}
                            canDelete={can('categories:delete')}
                        />
                    )}
                    renderActions={
                        can('categories:update') || can('categories:delete')
                            ? (category: Category) => (
                                  <div className="flex items-center gap-1">
                                      {can('categories:update') && (
                                          <CategoryFormDialog
                                              category={category}
                                          >
                                              <Button
                                                  variant="ghost"
                                                  size="icon-xs"
                                                  title="Edit"
                                              >
                                                  <Pencil className="size-4" />
                                              </Button>
                                          </CategoryFormDialog>
                                      )}
                                      {can('categories:delete') && (
                                          <DeleteCategoryDialog
                                              category={category}
                                          >
                                              <Button
                                                  variant="ghost"
                                                  size="icon-xs"
                                                  title="Delete"
                                              >
                                                  <Trash2 className="size-4 text-destructive" />
                                              </Button>
                                          </DeleteCategoryDialog>
                                      )}
                                  </div>
                              )
                            : undefined
                    }
                />

                {can('categories:create') && (
                    <CategoryFormDialog>
                        <MobileFab icon={Plus} label="New category" />
                    </CategoryFormDialog>
                )}
            </div>
        </>
    );
}

CategoriesIndex.layout = {
    breadcrumbs: [{ title: 'Categories', href: categoriesIndex() }],
};
