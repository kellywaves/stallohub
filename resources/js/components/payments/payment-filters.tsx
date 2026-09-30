import { router } from '@inertiajs/react';
import { Input } from '@/components/ui/input';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import type { Option } from './types';

interface Props {
    url: string;
    filters: Record<string, string>;
    selects: Array<{ key: string; label: string; options: Option[] }>;
    withDates?: boolean;
}

/**
 * Filter controls that keep the other filters (and the search) in the query string.
 */
export default function PaymentFilters({
    url,
    filters,
    selects,
    withDates = true,
}: Props) {
    const applyFilter = (key: string, value: string) => {
        router.get(
            url,
            { ...filters, [key]: value || undefined, page: undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    // Phones: the selects scroll sideways in one row and the dates sit side by side. From md up
    // both wrappers are `contents`, so every control is one item of a single wrapping row.
    return (
        <div className="grid gap-2 md:flex md:flex-wrap md:items-center">
            <div className="-mx-4 flex gap-2 overflow-x-auto px-4 md:contents">
                {selects.map(({ key, label, options }) => (
                    <NativeSelect
                        key={key}
                        aria-label={label}
                        className="shrink-0"
                        value={filters[key] ?? ''}
                        onChange={(event) =>
                            applyFilter(key, event.target.value)
                        }
                    >
                        <NativeSelectOption value="">
                            {label}
                        </NativeSelectOption>
                        {options.map((option) => (
                            <NativeSelectOption
                                key={option.value}
                                value={option.value}
                            >
                                {option.label}
                            </NativeSelectOption>
                        ))}
                    </NativeSelect>
                ))}
            </div>
            {withDates && (
                <div className="grid grid-cols-2 gap-2 md:contents">
                    <Input
                        type="date"
                        aria-label="From"
                        className="w-full md:w-auto"
                        value={filters.from ?? ''}
                        onChange={(event) =>
                            applyFilter('from', event.target.value)
                        }
                    />
                    <span className="hidden text-sm text-muted-foreground md:inline">
                        to
                    </span>
                    <Input
                        type="date"
                        aria-label="To"
                        className="w-full md:w-auto"
                        value={filters.to ?? ''}
                        onChange={(event) =>
                            applyFilter('to', event.target.value)
                        }
                    />
                </div>
            )}
        </div>
    );
}
