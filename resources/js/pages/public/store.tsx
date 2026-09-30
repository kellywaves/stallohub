import { Head, useForm } from '@inertiajs/react';
import {
    ImageOff,
    Minus,
    Plus,
    Search,
    ShoppingBag,
    ShoppingCart,
    Trash2,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import type { FormEvent, ReactElement, ReactNode } from 'react';
import AddressPicker, { emptyAddress } from '@/components/address-picker';
import type { AddressValue } from '@/components/address-picker';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import { index as shopsIndex } from '@/routes/shops';
import { store as placeOrder } from '@/routes/storefront/orders';

type Variation = {
    id: string;
    name: string;
    price: string;
    in_stock: boolean;
};

type Product = {
    id: string;
    category_id: string | null;
    name: string;
    description: string | null;
    price: string;
    compare_at_price: string | null;
    has_variations: boolean;
    cover_url: string | null;
    in_stock: boolean;
    variations: Variation[];
};

type Business = {
    name: string;
    slug: string;
    description: string | null;
    city: string | null;
    phone: string | null;
    currency: string;
    logo_url: string | null;
    cover_url: string | null;
    accepts_online_payments: boolean;
};

interface Props {
    business: Business;
    categories: Array<{ id: string; name: string }>;
    products: Product[];
}

type CartLine = { variationId: string; quantity: number };

type CartEntry = CartLine & { product: Product; variation: Variation };

const MAX_QUANTITY = 99;

/**
 * The cart lives in the shopper's browser only, per store, so a refresh or a detour to
 * Instagram doesn't empty it. Storage can be unavailable (private mode), so it is best effort.
 */
function useCart(slug: string) {
    const key = `stallohub:cart:${slug}`;
    const [lines, setLines] = useState<CartLine[]>(() => {
        try {
            const saved = window.localStorage.getItem(key);

            return saved ? (JSON.parse(saved) as CartLine[]) : [];
        } catch {
            return [];
        }
    });

    useEffect(() => {
        try {
            window.localStorage.setItem(key, JSON.stringify(lines));
        } catch {
            // Storage is optional.
        }
    }, [key, lines]);

    const setQuantity = (variationId: string, quantity: number) =>
        setLines((current) => {
            const clamped = Math.min(Math.max(quantity, 0), MAX_QUANTITY);
            const others = current.filter(
                (line) => line.variationId !== variationId,
            );

            if (clamped === 0) {
                return others;
            }

            const index = current.findIndex(
                (line) => line.variationId === variationId,
            );
            const next = { variationId, quantity: clamped };

            return index === -1
                ? [...current, next]
                : current.map((line, i) => (i === index ? next : line));
        });

    const add = (variationId: string) =>
        setQuantity(
            variationId,
            (lines.find((line) => line.variationId === variationId)?.quantity ??
                0) + 1,
        );

    return { lines, setQuantity, add, clear: () => setLines([]) };
}

export default function Storefront({ business, categories, products }: Props) {
    const money = (amount: string | number) =>
        formatMoney(amount, business.currency);
    const cart = useCart(business.slug);
    const [query, setQuery] = useState('');
    const [categoryId, setCategoryId] = useState<string | null>(null);
    const [choosing, setChoosing] = useState<Product | null>(null);
    const [cartOpen, setCartOpen] = useState(false);
    const [checkingOut, setCheckingOut] = useState(false);

    const variationIndex = useMemo(() => {
        const index = new Map<
            string,
            { product: Product; variation: Variation }
        >();

        products.forEach((product) =>
            product.variations.forEach((variation) =>
                index.set(variation.id, { product, variation }),
            ),
        );

        return index;
    }, [products]);

    // Lines for options no longer on sale drop out of the cart.
    const entries: CartEntry[] = cart.lines.flatMap((line) => {
        const found = variationIndex.get(line.variationId);

        return found ? [{ ...line, ...found }] : [];
    });

    const itemCount = entries.reduce((sum, line) => sum + line.quantity, 0);
    const subtotal = entries.reduce(
        (sum, line) => sum + Number(line.variation.price) * line.quantity,
        0,
    );

    const visible = products.filter(
        (product) =>
            (categoryId === null || product.category_id === categoryId) &&
            product.name.toLowerCase().includes(query.trim().toLowerCase()),
    );

    const addProduct = (product: Product) => {
        if (product.has_variations) {
            setChoosing(product);

            return;
        }

        cart.add(product.variations[0].id);
    };

    return (
        <>
            <Head title={business.name} />

            <div className="min-h-svh bg-muted/40 pb-28">
                <div className="mx-auto flex max-w-3xl flex-col gap-5 px-4 py-6">
                    {business.cover_url && (
                        <img
                            src={business.cover_url}
                            alt=""
                            className="-mb-12 aspect-[3/1] w-full rounded-xl border object-cover"
                        />
                    )}

                    <header
                        className={cn(
                            'flex items-center gap-3',
                            business.cover_url && 'items-end px-3',
                        )}
                    >
                        <div
                            className={cn(
                                'flex shrink-0 items-center justify-center overflow-hidden rounded-xl border bg-background',
                                business.cover_url
                                    ? 'size-20 border-4 border-background shadow-sm'
                                    : 'size-14',
                            )}
                        >
                            {business.logo_url ? (
                                <img
                                    src={business.logo_url}
                                    alt=""
                                    className="size-full object-cover"
                                />
                            ) : (
                                <ShoppingBag className="size-6 text-muted-foreground" />
                            )}
                        </div>
                        <div className="min-w-0">
                            <h1 className="truncate text-lg font-semibold">
                                {business.name}
                            </h1>
                            {(business.description || business.city) && (
                                <p className="line-clamp-2 text-sm text-muted-foreground">
                                    {business.description ?? business.city}
                                </p>
                            )}
                        </div>
                    </header>

                    <div className="grid gap-3">
                        <div className="relative">
                            <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                            <Input
                                value={query}
                                onChange={(event) =>
                                    setQuery(event.target.value)
                                }
                                placeholder="Search products"
                                className="bg-background pl-9"
                                aria-label="Search products"
                            />
                        </div>
                        {categories.length > 0 && (
                            <div className="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1">
                                <CategoryChip
                                    active={categoryId === null}
                                    onClick={() => setCategoryId(null)}
                                >
                                    All
                                </CategoryChip>
                                {categories.map((category) => (
                                    <CategoryChip
                                        key={category.id}
                                        active={categoryId === category.id}
                                        onClick={() =>
                                            setCategoryId(category.id)
                                        }
                                    >
                                        {category.name}
                                    </CategoryChip>
                                ))}
                            </div>
                        )}
                    </div>

                    {visible.length === 0 ? (
                        <p className="rounded-xl border bg-background p-8 text-center text-sm text-muted-foreground">
                            {products.length === 0
                                ? 'This shop has no products yet. Check back soon.'
                                : 'No products match your search.'}
                        </p>
                    ) : (
                        <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            {visible.map((product) => (
                                <ProductCard
                                    key={product.id}
                                    product={product}
                                    money={money}
                                    onAdd={() => addProduct(product)}
                                />
                            ))}
                        </ul>
                    )}

                    <a
                        href={shopsIndex.url()}
                        className="text-center text-sm font-medium text-primary underline-offset-4 hover:underline"
                    >
                        Discover more shops near you
                    </a>
                </div>
            </div>

            {itemCount > 0 && (
                <div className="fixed inset-x-0 bottom-0 border-t bg-background/95 p-4 backdrop-blur">
                    <div className="mx-auto max-w-3xl">
                        <Button
                            size="lg"
                            className="w-full justify-between"
                            onClick={() => setCartOpen(true)}
                        >
                            <span className="flex items-center gap-2">
                                <ShoppingCart className="size-4" />
                                View cart · {itemCount}{' '}
                                {itemCount === 1 ? 'item' : 'items'}
                            </span>
                            <span>{money(subtotal)}</span>
                        </Button>
                    </div>
                </div>
            )}

            <VariationSheet
                product={choosing}
                money={money}
                onClose={() => setChoosing(null)}
                onChoose={(variation) => {
                    cart.add(variation.id);
                    setChoosing(null);
                }}
            />

            <Sheet open={cartOpen} onOpenChange={setCartOpen}>
                <SheetContent
                    side="bottom"
                    className="max-h-[90svh] overflow-y-auto"
                >
                    <div className="mx-auto w-full max-w-lg">
                        <SheetHeader>
                            <SheetTitle>Your cart</SheetTitle>
                            <SheetDescription>
                                Delivery is paid to the rider when your order
                                arrives.
                            </SheetDescription>
                        </SheetHeader>
                        <CartLines
                            entries={entries}
                            money={money}
                            onQuantity={cart.setQuantity}
                        />
                        <SheetFooter>
                            <div className="flex justify-between text-base font-semibold">
                                <span>Subtotal</span>
                                <span>{money(subtotal)}</span>
                            </div>
                            <Button
                                size="lg"
                                disabled={entries.length === 0}
                                onClick={() => {
                                    setCartOpen(false);
                                    setCheckingOut(true);
                                }}
                            >
                                Checkout
                            </Button>
                        </SheetFooter>
                    </div>
                </SheetContent>
            </Sheet>

            <Checkout
                open={checkingOut}
                onOpenChange={setCheckingOut}
                business={business}
                entries={entries}
                subtotal={subtotal}
                money={money}
                onPlaced={cart.clear}
            />
        </>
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

function ProductCard({
    product,
    money,
    onAdd,
}: {
    product: Product;
    money: (amount: string) => string;
    onAdd: () => void;
}) {
    const prices = product.variations.map((variation) =>
        Number(variation.price),
    );
    const from = Math.min(...prices);
    const hasRange = new Set(prices).size > 1;

    return (
        <li className="flex flex-col overflow-hidden rounded-xl border bg-background">
            <div className="flex aspect-square items-center justify-center bg-muted">
                {product.cover_url ? (
                    <img
                        src={product.cover_url}
                        alt=""
                        loading="lazy"
                        className="size-full object-cover"
                    />
                ) : (
                    <ImageOff className="size-6 text-muted-foreground" />
                )}
            </div>
            <div className="flex flex-1 flex-col gap-2 p-3">
                <div className="flex-1">
                    <p className="line-clamp-2 text-sm font-medium">
                        {product.name}
                    </p>
                    <p className="text-sm">
                        {hasRange && (
                            <span className="text-muted-foreground">From </span>
                        )}
                        <span className="font-semibold">
                            {money(String(from))}
                        </span>
                        {!hasRange &&
                            product.compare_at_price &&
                            Number(product.compare_at_price) > from && (
                                <span className="ml-1.5 text-xs text-muted-foreground line-through">
                                    {money(product.compare_at_price)}
                                </span>
                            )}
                    </p>
                </div>
                <Button
                    size="sm"
                    variant={product.in_stock ? 'default' : 'outline'}
                    disabled={!product.in_stock}
                    onClick={onAdd}
                >
                    {product.in_stock
                        ? product.has_variations
                            ? 'Choose'
                            : 'Add to cart'
                        : 'Sold out'}
                </Button>
            </div>
        </li>
    );
}

function VariationSheet({
    product,
    money,
    onClose,
    onChoose,
}: {
    product: Product | null;
    money: (amount: string) => string;
    onClose: () => void;
    onChoose: (variation: Variation) => void;
}) {
    return (
        <Sheet
            open={product !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <SheetContent
                side="bottom"
                className="max-h-[80svh] overflow-y-auto"
            >
                {product && (
                    <div className="mx-auto w-full max-w-lg">
                        <SheetHeader>
                            <SheetTitle>{product.name}</SheetTitle>
                            <SheetDescription>
                                {product.description ?? 'Choose an option.'}
                            </SheetDescription>
                        </SheetHeader>
                        <ul className="grid gap-2 px-4 pb-6">
                            {product.variations.map((variation) => (
                                <li key={variation.id}>
                                    <button
                                        type="button"
                                        disabled={!variation.in_stock}
                                        onClick={() => onChoose(variation)}
                                        className="flex w-full items-center justify-between rounded-lg border p-3 text-left text-sm hover:bg-muted disabled:opacity-50"
                                    >
                                        <span className="font-medium">
                                            {variation.name}
                                        </span>
                                        <span>
                                            {variation.in_stock
                                                ? money(variation.price)
                                                : 'Sold out'}
                                        </span>
                                    </button>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </SheetContent>
        </Sheet>
    );
}

function CartLines({
    entries,
    money,
    onQuantity,
    errors = {},
}: {
    entries: CartEntry[];
    money: (amount: string | number) => string;
    onQuantity?: (variationId: string, quantity: number) => void;
    errors?: Partial<Record<string, string>>;
}) {
    if (entries.length === 0) {
        return (
            <p className="px-4 py-6 text-center text-sm text-muted-foreground">
                Your cart is empty.
            </p>
        );
    }

    return (
        <ul className="divide-y px-4">
            {entries.map((line, index) => {
                const error =
                    errors[`items.${index}.quantity`] ??
                    errors[`items.${index}.product_variation_id`];

                return (
                    <li key={line.variationId} className="grid gap-1 py-3">
                        <div className="flex items-center justify-between gap-3">
                            <div className="min-w-0 text-sm">
                                <p className="truncate font-medium">
                                    {line.product.name}
                                </p>
                                <p className="text-muted-foreground">
                                    {line.product.has_variations &&
                                        `${line.variation.name} · `}
                                    {money(line.variation.price)}
                                </p>
                            </div>
                            {onQuantity ? (
                                <div className="flex items-center gap-1">
                                    <Button
                                        size="icon"
                                        variant="outline"
                                        className="size-8"
                                        aria-label={
                                            line.quantity === 1
                                                ? 'Remove'
                                                : 'Decrease quantity'
                                        }
                                        onClick={() =>
                                            onQuantity(
                                                line.variationId,
                                                line.quantity - 1,
                                            )
                                        }
                                    >
                                        {line.quantity === 1 ? (
                                            <Trash2 className="size-3.5" />
                                        ) : (
                                            <Minus className="size-3.5" />
                                        )}
                                    </Button>
                                    <span className="w-8 text-center text-sm tabular-nums">
                                        {line.quantity}
                                    </span>
                                    <Button
                                        size="icon"
                                        variant="outline"
                                        className="size-8"
                                        aria-label="Increase quantity"
                                        disabled={line.quantity >= MAX_QUANTITY}
                                        onClick={() =>
                                            onQuantity(
                                                line.variationId,
                                                line.quantity + 1,
                                            )
                                        }
                                    >
                                        <Plus className="size-3.5" />
                                    </Button>
                                </div>
                            ) : (
                                <span className="text-sm">
                                    {line.quantity} ×{' '}
                                    {money(
                                        Number(line.variation.price) *
                                            line.quantity,
                                    )}
                                </span>
                            )}
                        </div>
                        <InputError message={error} />
                    </li>
                );
            })}
        </ul>
    );
}

type CheckoutForm = {
    name: string;
    phone: string;
    email: string;
    delivery_landmark: string;
    notes: string;
    coupon_code: string;
    payment_option: 'online' | 'on_delivery';
};

function Checkout({
    open,
    onOpenChange,
    business,
    entries,
    subtotal,
    money,
    onPlaced,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    business: Business;
    entries: CartEntry[];
    subtotal: number;
    money: (amount: string | number) => string;
    onPlaced: () => void;
}) {
    const [location, setLocation] = useState<AddressValue>(emptyAddress);
    const form = useForm<CheckoutForm>({
        name: '',
        phone: '',
        email: '',
        delivery_landmark: '',
        notes: '',
        coupon_code: '',
        payment_option: business.accepts_online_payments
            ? 'online'
            : 'on_delivery',
    });
    const errors = form.errors as Partial<Record<string, string>>;

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.transform((data) => ({
            ...data,
            items: entries.map((line) => ({
                product_variation_id: line.variationId,
                quantity: line.quantity,
            })),
            delivery_address: location.address,
            delivery_city: location.city,
            delivery_region: location.region,
            delivery_country: location.country,
            delivery_latitude: location.latitude,
            delivery_longitude: location.longitude,
            delivery_mapbox_id: location.mapbox_id,
        }));

        let failed = false;

        // Paying online leaves for Paystack without a success callback, so the cart is
        // emptied whenever the order went through.
        form.submit(placeOrder(business.slug), {
            preserveScroll: true,
            onError: () => {
                failed = true;
            },
            onFinish: () => {
                if (!failed) {
                    onPlaced();
                }
            },
        });
    };

    const payOnline = form.data.payment_option === 'online';

    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="bottom"
                className="max-h-[95svh] overflow-y-auto"
            >
                <form onSubmit={submit} className="mx-auto w-full max-w-lg">
                    <SheetHeader>
                        <SheetTitle>Checkout</SheetTitle>
                        <SheetDescription>
                            {business.name} will contact you on this number
                            about your order.
                        </SheetDescription>
                    </SheetHeader>

                    <div className="grid gap-5 px-4">
                        <fieldset className="grid gap-3">
                            <legend className="mb-2 text-sm font-medium">
                                Your details
                            </legend>
                            <Field label="Full name" error={errors.name}>
                                <Input
                                    id="name"
                                    autoComplete="name"
                                    required
                                    value={form.data.name}
                                    onChange={(event) =>
                                        form.setData('name', event.target.value)
                                    }
                                />
                            </Field>
                            <Field
                                label="Phone (WhatsApp)"
                                error={errors.phone}
                            >
                                <Input
                                    id="phone"
                                    type="tel"
                                    autoComplete="tel"
                                    required
                                    placeholder="024 123 4567"
                                    value={form.data.phone}
                                    onChange={(event) =>
                                        form.setData(
                                            'phone',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Email (optional)"
                                error={errors.email}
                            >
                                <Input
                                    id="email"
                                    type="email"
                                    autoComplete="email"
                                    value={form.data.email}
                                    onChange={(event) =>
                                        form.setData(
                                            'email',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </fieldset>

                        <fieldset className="grid gap-3">
                            <legend className="mb-2 text-sm font-medium">
                                Delivery
                            </legend>
                            <AddressPicker
                                value={location}
                                onChange={setLocation}
                                errors={errors}
                                prefix="delivery_"
                            />
                            <Field
                                label="Landmark (optional)"
                                error={errors.delivery_landmark}
                            >
                                <Input
                                    id="delivery_landmark"
                                    placeholder="Near the Shell station"
                                    value={form.data.delivery_landmark}
                                    onChange={(event) =>
                                        form.setData(
                                            'delivery_landmark',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <Field
                                label="Note for the shop (optional)"
                                error={errors.notes}
                            >
                                <Textarea
                                    id="notes"
                                    rows={2}
                                    maxLength={500}
                                    value={form.data.notes}
                                    onChange={(event) =>
                                        form.setData(
                                            'notes',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                        </fieldset>

                        <fieldset className="grid gap-2">
                            <legend className="mb-2 text-sm font-medium">
                                Payment
                            </legend>
                            {business.accepts_online_payments && (
                                <PaymentChoice
                                    checked={payOnline}
                                    onSelect={() =>
                                        form.setData('payment_option', 'online')
                                    }
                                    title="Mobile money or card"
                                    description="Pay now securely with Paystack."
                                />
                            )}
                            <PaymentChoice
                                checked={!payOnline}
                                onSelect={() =>
                                    form.setData(
                                        'payment_option',
                                        'on_delivery',
                                    )
                                }
                                title="Pay on delivery"
                                description="Pay when the rider brings your order."
                            />
                            <InputError message={errors.payment_option} />
                        </fieldset>

                        <section className="grid gap-2 rounded-lg border p-3">
                            <h3 className="text-sm font-medium">Summary</h3>
                            <CartLines
                                entries={entries}
                                money={money}
                                errors={errors}
                            />
                            <Field
                                label="Coupon code (optional)"
                                error={errors.coupon_code}
                            >
                                <Input
                                    id="coupon_code"
                                    autoCapitalize="characters"
                                    value={form.data.coupon_code}
                                    onChange={(event) =>
                                        form.setData(
                                            'coupon_code',
                                            event.target.value,
                                        )
                                    }
                                />
                            </Field>
                            <div className="flex justify-between border-t pt-2 font-semibold">
                                <span>Subtotal</span>
                                <span>{money(subtotal)}</span>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Coupon discounts are taken off when the order is
                                placed. Delivery is paid to the rider.
                            </p>
                            <InputError message={errors.items} />
                        </section>
                    </div>

                    <SheetFooter>
                        <Button
                            type="submit"
                            size="lg"
                            disabled={form.processing || entries.length === 0}
                        >
                            {form.processing && <Spinner />}
                            {payOnline
                                ? `Place order & pay ${money(subtotal)}`
                                : 'Place order'}
                        </Button>
                    </SheetFooter>
                </form>
            </SheetContent>
        </Sheet>
    );
}

function Field({
    label,
    error,
    children,
}: {
    label: string;
    error?: string;
    children: ReactElement<{ id?: string }>;
}) {
    return (
        <div className="grid gap-1.5">
            <Label htmlFor={children.props.id}>{label}</Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

function PaymentChoice({
    checked,
    onSelect,
    title,
    description,
}: {
    checked: boolean;
    onSelect: () => void;
    title: string;
    description: string;
}) {
    return (
        <label
            className={cn(
                'flex cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm',
                checked && 'border-primary bg-primary/5',
            )}
        >
            <input
                type="radio"
                name="payment_option"
                className="mt-0.5 accent-primary"
                checked={checked}
                onChange={onSelect}
            />
            <span>
                <span className="block font-medium">{title}</span>
                <span className="text-muted-foreground">{description}</span>
            </span>
        </label>
    );
}
