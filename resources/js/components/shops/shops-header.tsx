import { Link } from '@inertiajs/react';
import { Search } from 'lucide-react';
import type { ReactNode } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import type { ShopTypeOption } from '@/components/shops/types';
import { Input } from '@/components/ui/input';
import { cn } from '@/lib/utils';

export default function ShopsHeader({
    query,
    onQueryChange,
    types,
    type,
    onTypeChange,
}: {
    query: string;
    onQueryChange: (query: string) => void;
    types: ShopTypeOption[];
    type: string | null;
    onTypeChange: (type: string | null) => void;
}) {
    return (
        <header className="grid gap-3 border-b px-4 py-3">
            <div className="flex flex-wrap items-center gap-3">
                <Link href="/" aria-label="Home" className="flex items-center">
                    <AppLogoIcon className="h-8 w-auto" />
                </Link>
                <h1 className="flex items-center gap-2 text-lg font-semibold">
                    Shops near you
                </h1>
                <div className="relative min-w-0 flex-1 sm:max-w-sm">
                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                    <Input
                        value={query}
                        onChange={(event) => onQueryChange(event.target.value)}
                        placeholder="Search shops or cities"
                        className="pl-9"
                        aria-label="Search shops or cities"
                    />
                </div>
            </div>
            {types.length > 1 && (
                <div className="-mx-4 flex gap-2 overflow-x-auto px-4">
                    <Chip
                        active={type === null}
                        onClick={() => onTypeChange(null)}
                    >
                        All shops
                    </Chip>
                    {types.map((option) => (
                        <Chip
                            key={option.value}
                            active={type === option.value}
                            onClick={() => onTypeChange(option.value)}
                        >
                            {option.label}
                        </Chip>
                    ))}
                </div>
            )}
        </header>
    );
}

function Chip({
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
                'shrink-0 border px-3 py-1.5 text-sm whitespace-nowrap',
                active
                    ? 'border-primary bg-primary text-primary-foreground'
                    : 'text-muted-foreground hover:bg-muted',
            )}
        >
            {children}
        </button>
    );
}
