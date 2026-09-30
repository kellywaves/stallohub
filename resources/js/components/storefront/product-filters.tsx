import { Search } from 'lucide-react';
import type { ReactNode } from 'react';
import type { Category } from '@/components/storefront/types';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

export default function ProductFilters({
    query,
    onQueryChange,
    categories,
    categoryId,
    onCategoryChange,
}: {
    query: string;
    onQueryChange: (query: string) => void;
    categories: Category[];
    categoryId: string | null;
    onCategoryChange: (categoryId: string | null) => void;
}) {
    return (
        <div className="grid gap-3">
            <div className="relative">
                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    value={query}
                    onChange={(event) => onQueryChange(event.target.value)}
                    placeholder="Search products"
                    className="bg-background pl-9"
                    aria-label="Search products"
                />
            </div>
            {categories.length > 0 && (
                <div className="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1">
                    <CategoryChip
                        active={categoryId === null}
                        onClick={() => onCategoryChange(null)}
                    >
                        All
                    </CategoryChip>
                    {categories.map((category) => (
                        <CategoryChip
                            key={category.id}
                            active={categoryId === category.id}
                            onClick={() => onCategoryChange(category.id)}
                        >
                            {category.name}
                        </CategoryChip>
                    ))}
                </div>
            )}
        </div>
    );
}

function CategoryChip({
    active,
    onClick,
    children,
}: {
    active: boolean;
    onClick: () => void;
    children: ReactNode;
}) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={active}
            className={cn(
                'shrink-0 rounded-full border px-3 py-1.5 text-sm whitespace-nowrap',
                active
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'bg-background text-muted-foreground',
            )}
        >
            {children}
        </button>
    );
}
