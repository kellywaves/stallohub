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

    return (
        <div className="flex flex-wrap items-center gap-2">
            {selects.map(({ key, label, options }) => (
                <NativeSelect
                    key={key}
                    aria-label={label}
                    value={filters[key] ?? ''}
                    onChange={(event) => applyFilter(key, event.target.value)}
                >
                    <NativeSelectOption value="">{label}</NativeSelectOption>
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
            {withDates && (
                <>
                    <Input
                        type="date"
                        aria-label="From"
                        className="w-auto"
                        value={filters.from ?? ''}
                        onChange={(event) =>
                            applyFilter('from', event.target.value)
                        }
                    />
                    <span className="text-sm text-muted-foreground">to</span>
                    <Input
                        type="date"
                        aria-label="To"
                        className="w-auto"
                        value={filters.to ?? ''}
                        onChange={(event) =>
                            applyFilter('to', event.target.value)
                        }
                    />
                </>
            )}
        </div>
    );
}
