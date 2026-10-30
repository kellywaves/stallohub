import { Plus, X } from 'lucide-react';
import { useMemo } from 'react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import type { OrderableProduct } from '@/components/orders/types';
import { Button } from '@/components/ui/button';
import {
    Combobox,
    ComboboxContent,
    ComboboxEmpty,
    ComboboxInput,
    ComboboxItem,
    ComboboxList,
} from '@/components/ui/combobox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { useMoney } from '@/lib/money';
import { cn } from '@/lib/utils';

export type ItemRow = {
    product_id: string;
    product_variation_id: string;
    quantity: string;
};

export const emptyItemRow = (): ItemRow => ({
    product_id: '',
    product_variation_id: '',
    quantity: '1',
});

/**
 * Money is summed in pesewas so previews match the server's totals exactly.
 */
export const toMinor = (amount: string | null | undefined): number =>
    Math.round((Number(amount) || 0) * 100);

type Line = {
    product: OrderableProduct;
    variation: OrderableProduct['variations'][number];
};

function useLines(products: OrderableProduct[]): Map<string, Line> {
    return useMemo(() => {
        const map = new Map<string, Line>();
        products.forEach((product) =>
            product.variations.forEach((variation) =>
                map.set(variation.id, { product, variation }),
            ),
        );

        return map;
    }, [products]);
}

/**
 * The unit price of an item: the price it was ordered at if locked, otherwise today's price.
 */
function unitPrice(
    item: ItemRow,
    lines: Map<string, Line>,
    lockedPrices: Record<string, string>,
): number {
    const locked = lockedPrices[item.product_variation_id];

    if (locked !== undefined) {
        return toMinor(locked);
    }

    const line = lines.get(item.product_variation_id);

    return line ? toMinor(line.variation.price) : 0;
}

export function useItemsSubtotal(
    products: OrderableProduct[],
    items: ItemRow[],
    lockedPrices: Record<string, string> = {},
): number {
    const lines = useLines(products);

    return items.reduce(
        (sum, item) =>
            sum +
            unitPrice(item, lines, lockedPrices) * (Number(item.quantity) || 0),
        0,
    );
}

interface OrderItemsEditorProps {
    products: OrderableProduct[];
    items: ItemRow[];
    onChange: (items: ItemRow[]) => void;
    errors: Record<string, string | undefined>;
    /** Items already on an order keep the price they were ordered at. */
    lockedPrices?: Record<string, string>;
    /** Stock the order already holds, which is available to it on top of the free stock. */
    heldQuantities?: Record<string, number>;
}

export default function OrderItemsEditor({
    products,
    items,
    onChange,
    errors,
    lockedPrices = {},
    heldQuantities = {},
}: OrderItemsEditorProps) {
    const money = useMoney();
    const lines = useLines(products);

    const setItem = (index: number, changes: Partial<ItemRow>) =>
        onChange(
            items.map((item, current) =>
                current === index ? { ...item, ...changes } : item,
            ),
        );

    const chooseProduct = (index: number, productId: string) => {
        const product = products.find(
            (candidate) => candidate.id === productId,
        );

        setItem(index, {
            product_id: productId,
            product_variation_id:
                product && !product.has_variations
                    ? product.variations[0].id
                    : '',
        });
    };

    return (
        <div className="grid gap-3">
            {products.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    Add active products before taking orders.
                </p>
            )}
            {items.map((item, index) => {
                const product = products.find(
                    (candidate) => candidate.id === item.product_id,
                );
                const line = lines.get(item.product_variation_id);
                const unit = unitPrice(item, lines, lockedPrices);
                const available = line
                    ? line.variation.stock_quantity +
                      (heldQuantities[item.product_variation_id] ?? 0)
                    : 0;
                const lowStock =
                    line &&
                    product?.track_stock &&
                    Number(item.quantity) > available;
                const isLockedPrice =
                    lockedPrices[item.product_variation_id] !== undefined;

                return (
                    <div
                        key={index}
                        className="grid gap-3 rounded-lg border p-3 sm:grid-cols-12"
                    >
                        <Field
                            label="Product"
                            htmlFor={`item-${index}-product`}
                            error={
                                errors[`items.${index}.product_variation_id`]
                            }
                            className="sm:col-span-5"
                        >
                            <Combobox
                                items={products}
                                value={product ?? null}
                                onValueChange={(
                                    chosen: OrderableProduct | null,
                                ) => chooseProduct(index, chosen?.id ?? '')}
                                itemToStringLabel={(
                                    candidate: OrderableProduct,
                                ) => candidate.name}
                                isItemEqualToValue={(
                                    candidate: OrderableProduct,
                                    selected: OrderableProduct,
                                ) => candidate.id === selected.id}
                            >
                                <ComboboxInput
                                    id={`item-${index}-product`}
                                    className="w-full"
                                    placeholder="Search products"
                                    aria-invalid={Boolean(
                                        errors[
                                            `items.${index}.product_variation_id`
                                        ],
                                    )}
                                />
                                <ComboboxContent>
                                    <ComboboxEmpty>
                                        No products found.
                                    </ComboboxEmpty>
                                    <ComboboxList>
                                        {(candidate: OrderableProduct) => (
                                            <ComboboxItem
                                                key={candidate.id}
                                                value={candidate}
                                            >
                                                {candidate.name}
                                            </ComboboxItem>
                                        )}
                                    </ComboboxList>
                                </ComboboxContent>
                            </Combobox>
                        </Field>
                        {product?.has_variations ? (
                            <Field
                                label="Option"
                                htmlFor={`item-${index}-option`}
                                className="sm:col-span-3"
                            >
                                <Select
                                    value={item.product_variation_id}
                                    onValueChange={(value) =>
                                        setItem(index, {
                                            product_variation_id: value,
                                        })
                                    }
                                >
                                    <SelectTrigger
                                        id={`item-${index}-option`}
                                        className="w-full"
                                    >
                                        <SelectValue placeholder="Choose" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {product.variations.map((variation) => (
                                            <SelectItem
                                                key={variation.id}
                                                value={variation.id}
                                            >
                                                {variation.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </Field>
                        ) : (
                            <div className="hidden sm:col-span-3 sm:block" />
                        )}
                        <Field
                            label="Qty"
                            htmlFor={`item-${index}-quantity`}
                            error={errors[`items.${index}.quantity`]}
                            className="sm:col-span-2"
                        >
                            <Input
                                id={`item-${index}-quantity`}
                                type="number"
                                min={1}
                                value={item.quantity}
                                onChange={(event) =>
                                    setItem(index, {
                                        quantity: event.target.value,
                                    })
                                }
                            />
                        </Field>
                        <div className="flex items-end justify-between gap-2 sm:col-span-2">
                            <span className="pb-2 text-sm font-medium">
                                {money(
                                    (unit * (Number(item.quantity) || 0)) / 100,
                                )}
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                title="Remove item"
                                disabled={items.length === 1}
                                onClick={() =>
                                    onChange(
                                        items.filter(
                                            (_, current) => current !== index,
                                        ),
                                    )
                                }
                            >
                                <X className="size-4" />
                            </Button>
                        </div>
                        {line && (
                            <p
                                className={cn(
                                    'text-xs sm:col-span-12',
                                    lowStock
                                        ? 'text-destructive'
                                        : 'text-muted-foreground',
                                )}
                            >
                                {product?.track_stock &&
                                    `${available} available · `}
                                {money(unit / 100)} each
                                {isLockedPrice && ' (price when ordered)'}
                            </p>
                        )}
                    </div>
                );
            })}
            <InputError message={errors.items} />
            <Button
                type="button"
                variant="outline"
                className="justify-self-start"
                onClick={() => onChange([...items, emptyItemRow()])}
            >
                <Plus className="mr-2 size-4" />
                Add item
            </Button>
        </div>
    );
}

function Field({
    label,
    htmlFor,
    error,
    className,
    children,
}: {
    label: string;
    htmlFor: string;
    error?: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('grid content-start gap-2', className)}>
            <Label htmlFor={htmlFor}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}
