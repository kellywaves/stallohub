import { ImageIcon, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import CategoryFormDialog from '@/components/categories/category-form-dialog';
import DeleteCategoryDialog from '@/components/categories/delete-category-dialog';
import type { Category } from '@/components/categories/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

/**
 * One category in the phone list. Categories have no page of their own: tapping the card opens
 * the edit dialog, and delete is a separate button beside it (buttons cannot nest).
 */
export default function CategoryListCard({
    category,
    canEdit,
    canDelete,
}: {
    category: Category;
    canEdit: boolean;
    canDelete: boolean;
}) {
    const content: ReactNode = (
        <>
            <span className="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-lg border bg-muted">
                {category.thumb_url ? (
                    <img
                        src={category.thumb_url}
                        alt=""
                        loading="lazy"
                        className="size-full object-cover"
                    />
                ) : (
                    <ImageIcon className="size-4 text-muted-foreground" />
                )}
            </span>
            <span className="grid min-w-0 flex-1 gap-0.5">
                <span className="truncate font-medium">{category.name}</span>
                {category.description && (
                    <span className="truncate text-xs text-muted-foreground">
                        {category.description}
                    </span>
                )}
            </span>
            {category.status ? (
                <Badge variant="secondary">Visible</Badge>
            ) : (
                <Badge variant="outline">Hidden</Badge>
            )}
        </>
    );

    const bodyClass = 'flex min-w-0 flex-1 items-center gap-3 p-3 text-left';

    return (
        <div className="flex items-center rounded-xl border bg-card">
            {canEdit ? (
                <CategoryFormDialog category={category}>
                    <button
                        type="button"
                        aria-label={`Edit ${category.name}`}
                        className={cn(bodyClass, 'rounded-xl active:bg-muted')}
                    >
                        {content}
                    </button>
                </CategoryFormDialog>
            ) : (
                <div className={bodyClass}>{content}</div>
            )}
            {canDelete && (
                <DeleteCategoryDialog category={category}>
                    <Button
                        variant="ghost"
                        size="icon"
                        aria-label={`Delete ${category.name}`}
                        className="mr-2 shrink-0"
                    >
                        <Trash2 className="size-4 text-destructive" />
                    </Button>
                </DeleteCategoryDialog>
            )}
        </div>
    );
}
