import { cn } from '@/lib/utils';

type ChipOption = { value: string; label: string };

/**
 * A one-tap filter for phones: a row of chips that scrolls sideways, with "All" first.
 * An empty string means no filter, matching the "All …" option of the desktop select.
 */
export function FilterChips({
    label,
    allLabel = 'All',
    options,
    value,
    onChange,
    className,
}: {
    label: string;
    allLabel?: string;
    options: ChipOption[];
    value: string;
    onChange: (value: string) => void;
    className?: string;
}) {
    if (options.length === 0) {
        return null;
    }

    return (
        <div
            role="group"
            aria-label={label}
            className={cn('-mx-4 flex gap-2 overflow-x-auto px-4', className)}
        >
            {[{ value: '', label: allLabel }, ...options].map((option) => {
                const isActive = option.value === value;

                return (
                    <button
                        key={option.value || 'all'}
                        type="button"
                        aria-pressed={isActive}
                        onClick={() => onChange(option.value)}
                        className={cn(
                            'shrink-0 rounded-full border px-3 py-1.5 text-sm whitespace-nowrap',
                            isActive
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'bg-background text-muted-foreground',
                        )}
                    >
                        {option.label}
                    </button>
                );
            })}
        </div>
    );
}
