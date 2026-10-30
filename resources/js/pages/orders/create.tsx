import { Head, Link, router, useForm } from '@inertiajs/react';
import { Plus, Search, UserRound, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import {
    couponDiscountMinor,
    meetsCouponMinimum,
} from '@/components/coupons/coupon-discount';
import type { CouponRules } from '@/components/coupons/coupon-discount';
import OrderCouponInput from '@/components/coupons/order-coupon-input';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { MobileActionBar } from '@/components/mobile/mobile-action-bar';
import OrderItemsEditor, {
    emptyItemRow,
    toMinor,
    useItemsSubtotal,
} from '@/components/orders/order-items-editor';
import type { ItemRow } from '@/components/orders/order-items-editor';
import type {
    CustomerSummary,
    OrderableProduct,
    PaymentMethodOption,
} from '@/components/orders/types';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useMoney } from '@/lib/money';
import { cn } from '@/lib/utils';
import {
    couponCheck,
    create as ordersCreate,
    index as ordersIndex,
    store as ordersStore,
} from '@/routes/orders';
import { edit as editPayouts } from '@/routes/payouts';

type OrderForm = {
    customer_id: string;
    customer: { name: string; phone: string; email: string };
    items: ItemRow[];
    notes: string;
    discount: string;
    coupon_code: string;
    tax: string;
    payment_method: string;
    already_paid: boolean;
};

/**
 * How the money reaches the business. Maps onto payment_method + already_paid:
 * online → "online" and unpaid; paid → a channel and paid now; direct → a channel, paid later.
 */
type Collection = 'online' | 'paid' | 'direct';

interface Props {
    products: OrderableProduct[];
    paymentMethods: PaymentMethodOption[];
    onlinePayments: { available: boolean; can_set_up: boolean };
    selectedCustomer: CustomerSummary | null;
    customerResults?: CustomerSummary[];
}

export default function CreateOrder({
    products,
    paymentMethods,
    onlinePayments,
    selectedCustomer,
    customerResults = [],
}: Props) {
    const money = useMoney();
    const [customer, setCustomer] = useState<CustomerSummary | null>(
        selectedCustomer,
    );
    const [isNewCustomer, setIsNewCustomer] = useState(false);
    const [search, setSearch] = useState('');
    const [collection, setCollection] = useState<Collection>(
        onlinePayments.available ? 'online' : 'direct',
    );
    const [channel, setChannel] = useState(
        paymentMethods.find((method) => method.value === 'mobile_money')
            ?.value ??
            paymentMethods[0]?.value ??
            '',
    );

    const chooseCollection = (next: Collection, nextChannel = channel) => {
        setCollection(next);
        setChannel(nextChannel);
        form.setData((data) => ({
            ...data,
            payment_method: next === 'online' ? 'online' : nextChannel,
            already_paid: next === 'paid',
        }));
    };

    const form = useForm<OrderForm>({
        customer_id: selectedCustomer?.id ?? '',
        customer: { name: '', phone: '', email: '' },
        items: [emptyItemRow()],
        notes: '',
        discount: '',
        coupon_code: '',
        tax: '',
        payment_method: onlinePayments.available
            ? 'online'
            : (paymentMethods[0]?.value ?? ''),
        already_paid: false,
    });

    useEffect(() => {
        if (customer || isNewCustomer) {
            return;
        }

        const timer = setTimeout(() => {
            router.reload({
                only: ['customerResults'],
                data: { customer_search: search },
                preserveUrl: true,
            });
        }, 250);

        return () => clearTimeout(timer);
    }, [search, customer, isNewCustomer]);

    const [coupon, setCoupon] = useState<CouponRules | null>(null);

    const subtotal = useItemsSubtotal(products, form.data.items);
    const manualDiscount = toMinor(form.data.discount);
    const couponApplies =
        coupon !== null && meetsCouponMinimum(coupon, subtotal);
    const couponDiscount = couponApplies
        ? couponDiscountMinor(coupon, subtotal, manualDiscount)
        : 0;
    const total =
        subtotal + toMinor(form.data.tax) - manualDiscount - couponDiscount;

    const chooseCustomer = (chosen: CustomerSummary) => {
        setCustomer(chosen);
        form.setData('customer_id', chosen.id);
    };

    const clearCustomer = () => {
        setCustomer(null);
        setIsNewCustomer(false);
        form.setData('customer_id', '');
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.transform((data) => ({
            ...data,
            customer_id: isNewCustomer ? '' : data.customer_id,
            customer: isNewCustomer ? data.customer : undefined,
            coupon_code: coupon?.code ?? '',
            items: data.items.map(({ product_variation_id, quantity }) => ({
                product_variation_id,
                quantity,
            })),
        }));

        form.post(ordersStore.url());
    };

    const error = (key: string) => form.errors[key as keyof typeof form.errors];

    return (
        <>
            <Head title="New order" />

            <form
                onSubmit={submit}
                className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4"
            >
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="New order"
                        description="Take an order for a customer."
                    />
                    <Button
                        type="submit"
                        disabled={form.processing}
                        className="hidden md:inline-flex"
                    >
                        {form.processing && <Spinner />}
                        {collection === 'online'
                            ? 'Create order & get payment link'
                            : 'Create order'}
                    </Button>
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="grid content-start gap-6 lg:col-span-2">
                        <Card>
                            <CardHeader>
                                <CardTitle>Customer</CardTitle>
                                <CardDescription>
                                    Search by phone number or name, or add
                                    someone new.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-3">
                                {customer ? (
                                    <div className="flex items-center justify-between rounded-lg border p-3">
                                        <div className="flex items-center gap-3 text-sm">
                                            <UserRound className="size-4 text-muted-foreground" />
                                            <div>
                                                <p className="font-medium">
                                                    {customer.name}
                                                </p>
                                                <p className="text-muted-foreground">
                                                    {customer.phone}
                                                </p>
                                            </div>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            title="Change customer"
                                            onClick={clearCustomer}
                                        >
                                            <X className="size-4" />
                                        </Button>
                                    </div>
                                ) : isNewCustomer ? (
                                    <div className="grid gap-4 sm:grid-cols-3">
                                        <Field
                                            label="Name"
                                            htmlFor="customer_name"
                                            error={error('customer.name')}
                                        >
                                            <Input
                                                id="customer_name"
                                                value={form.data.customer.name}
                                                onChange={(event) =>
                                                    form.setData('customer', {
                                                        ...form.data.customer,
                                                        name: event.target
                                                            .value,
                                                    })
                                                }
                                                required
                                            />
                                        </Field>
                                        <Field
                                            label="Phone"
                                            htmlFor="customer_phone"
                                            error={error('customer.phone')}
                                        >
                                            <Input
                                                id="customer_phone"
                                                type="tel"
                                                placeholder="024 123 4567"
                                                value={form.data.customer.phone}
                                                onChange={(event) =>
                                                    form.setData('customer', {
                                                        ...form.data.customer,
                                                        phone: event.target
                                                            .value,
                                                    })
                                                }
                                                required
                                            />
                                        </Field>
                                        <Field
                                            label="Email"
                                            htmlFor="customer_email"
                                            error={error('customer.email')}
                                            optional
                                        >
                                            <Input
                                                id="customer_email"
                                                type="email"
                                                value={form.data.customer.email}
                                                onChange={(event) =>
                                                    form.setData('customer', {
                                                        ...form.data.customer,
                                                        email: event.target
                                                            .value,
                                                    })
                                                }
                                            />
                                        </Field>
                                        <Button
                                            type="button"
                                            variant="link"
                                            className="justify-self-start px-0"
                                            onClick={clearCustomer}
                                        >
                                            Search existing customers instead
                                        </Button>
                                    </div>
                                ) : (
                                    <>
                                        <div className="relative">
                                            <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                            <Input
                                                aria-label="Search customers"
                                                className="pl-9"
                                                placeholder="024 123 4567 or Ama"
                                                value={search}
                                                onChange={(event) =>
                                                    setSearch(
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        {customerResults.length > 0 && (
                                            <ul className="divide-y rounded-lg border">
                                                {customerResults.map(
                                                    (result) => (
                                                        <li key={result.id}>
                                                            <button
                                                                type="button"
                                                                className="flex w-full items-center justify-between p-3 text-left text-sm hover:bg-muted/50"
                                                                onClick={() =>
                                                                    chooseCustomer(
                                                                        result,
                                                                    )
                                                                }
                                                            >
                                                                <span className="font-medium">
                                                                    {
                                                                        result.name
                                                                    }
                                                                </span>
                                                                <span className="text-muted-foreground">
                                                                    {
                                                                        result.phone
                                                                    }
                                                                </span>
                                                            </button>
                                                        </li>
                                                    ),
                                                )}
                                            </ul>
                                        )}
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="justify-self-start"
                                            onClick={() => {
                                                setIsNewCustomer(true);
                                                form.setData('customer', {
                                                    ...form.data.customer,
                                                    phone: /\d{3,}/.test(search)
                                                        ? search
                                                        : '',
                                                });
                                            }}
                                        >
                                            <Plus className="mr-2 size-4" />
                                            New customer
                                        </Button>
                                        <InputError
                                            message={
                                                error('customer_id') ??
                                                error('customer')
                                            }
                                        />
                                    </>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Items</CardTitle>
                                <CardDescription>
                                    Stock is held for this order as soon as it's
                                    created.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <OrderItemsEditor
                                    products={products}
                                    items={form.data.items}
                                    onChange={(items) =>
                                        form.setData('items', items)
                                    }
                                    errors={form.errors}
                                />
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Notes</CardTitle>
                                <CardDescription>
                                    The customer confirms their delivery
                                    location from the order link you send them.
                                    Repeat customers start with their last
                                    address.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <Field
                                    label="Internal notes"
                                    htmlFor="notes"
                                    error={error('notes')}
                                    optional
                                >
                                    <Textarea
                                        id="notes"
                                        rows={2}
                                        value={form.data.notes}
                                        onChange={(event) =>
                                            form.setData(
                                                'notes',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                            </CardContent>
                        </Card>
                    </div>

                    <div className="grid content-start gap-6">
                        <Card>
                            <CardHeader>
                                <CardTitle>Payment</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-4">
                                <RadioGroup
                                    value={collection}
                                    onValueChange={(value) =>
                                        chooseCollection(value as Collection)
                                    }
                                    aria-label="How the customer pays"
                                >
                                    {onlinePayments.available ? (
                                        <CollectionOption
                                            value="online"
                                            title="Customer pays online"
                                            description="Send them the order link. They pay by mobile money, card or bank with Paystack, and the order is marked paid automatically."
                                        />
                                    ) : (
                                        <CollectionOption
                                            value="direct"
                                            title="Customer will pay the shop"
                                            description="Mark the order paid from its page once the money arrives."
                                        />
                                    )}
                                    <CollectionOption
                                        value="paid"
                                        title="Already paid"
                                        description="You received the money directly. The order is confirmed now."
                                    />
                                </RadioGroup>

                                {collection !== 'online' && (
                                    <Field
                                        label={
                                            collection === 'paid'
                                                ? 'Paid by'
                                                : 'Will pay by'
                                        }
                                        htmlFor="payment_method"
                                        error={error('payment_method')}
                                    >
                                        <Select
                                            value={channel}
                                            onValueChange={(value) =>
                                                chooseCollection(
                                                    collection,
                                                    value,
                                                )
                                            }
                                        >
                                            <SelectTrigger
                                                id="payment_method"
                                                className="w-full"
                                                aria-invalid={Boolean(
                                                    error('payment_method'),
                                                )}
                                            >
                                                <SelectValue placeholder="Choose a payment method" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {paymentMethods.map(
                                                    (method) => (
                                                        <SelectItem
                                                            key={method.value}
                                                            value={method.value}
                                                        >
                                                            {method.label}
                                                        </SelectItem>
                                                    ),
                                                )}
                                            </SelectContent>
                                        </Select>
                                    </Field>
                                )}

                                {collection === 'online' && (
                                    <InputError
                                        message={error('payment_method')}
                                    />
                                )}

                                {!onlinePayments.available && (
                                    <p className="rounded-md border border-dashed p-3 text-xs text-muted-foreground">
                                        Online payments are off because no
                                        payout account is set up.{' '}
                                        {onlinePayments.can_set_up ? (
                                            <Link
                                                href={editPayouts()}
                                                className="font-medium text-foreground underline underline-offset-4"
                                            >
                                                Set up payouts
                                            </Link>
                                        ) : (
                                            'Ask the business owner to set up payouts.'
                                        )}
                                    </p>
                                )}

                                {collection !== 'paid' && (
                                    <p className="text-xs text-muted-foreground">
                                        The order is prepared once it is paid.
                                        If it is not paid within 24 hours, it is
                                        cancelled automatically and its stock
                                        released.
                                    </p>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Summary</CardTitle>
                            </CardHeader>
                            <CardContent className="grid gap-3 text-sm">
                                <Row label="Subtotal">
                                    {money(subtotal / 100)}
                                </Row>
                                {(
                                    [
                                        ['discount', 'Discount'],
                                        ['tax', 'Tax'],
                                    ] as const
                                ).map(([key, label]) => (
                                    <div key={key} className="grid gap-1">
                                        <div className="flex items-center justify-between gap-4">
                                            <Label
                                                htmlFor={key}
                                                className="font-normal text-muted-foreground"
                                            >
                                                {label}
                                            </Label>
                                            <Input
                                                id={key}
                                                type="number"
                                                min={0}
                                                step="0.01"
                                                placeholder="0.00"
                                                className="h-8 w-28 text-right"
                                                value={form.data[key]}
                                                onChange={(event) =>
                                                    form.setData(
                                                        key,
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <InputError message={error(key)} />
                                    </div>
                                ))}
                                <OrderCouponInput
                                    checkUrl={couponCheck.url()}
                                    applied={coupon}
                                    onChange={setCoupon}
                                    customer={{
                                        id: isNewCustomer
                                            ? null
                                            : (customer?.id ?? null),
                                        phone: isNewCustomer
                                            ? form.data.customer.phone
                                            : null,
                                    }}
                                    discount={money(couponDiscount / 100)}
                                    warning={
                                        coupon && !couponApplies
                                            ? `Needs an order of at least ${money(coupon.minimum_order_amount)}. Add items or remove the coupon.`
                                            : null
                                    }
                                    error={error('coupon_code')}
                                />
                                <div className="flex justify-between border-t pt-3 text-base font-semibold">
                                    <span>Total</span>
                                    <span>{money(total / 100)}</span>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </div>

                <MobileActionBar className="justify-between">
                    <div className="grid">
                        <span className="text-xs text-muted-foreground">
                            Total
                        </span>
                        <span className="font-semibold tabular-nums">
                            {money(total / 100)}
                        </span>
                    </div>
                    <Button type="submit" size="lg" disabled={form.processing}>
                        {form.processing && <Spinner />}
                        {collection === 'online'
                            ? 'Create & get link'
                            : 'Create order'}
                    </Button>
                </MobileActionBar>
            </form>
        </>
    );
}

function CollectionOption({
    value,
    title,
    description,
}: {
    value: Collection;
    title: string;
    description: string;
}) {
    return (
        <Label
            htmlFor={`collection-${value}`}
            className="flex cursor-pointer items-start gap-3 rounded-lg border p-3 font-normal has-data-checked:border-foreground has-data-checked:bg-muted/40"
        >
            <RadioGroupItem
                id={`collection-${value}`}
                value={value}
                className="mt-0.5"
            />
            <span className="grid gap-1">
                <span className="font-medium">{title}</span>
                <span className="text-xs text-muted-foreground">
                    {description}
                </span>
            </span>
        </Label>
    );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex justify-between">
            <span className="text-muted-foreground">{label}</span>
            <span>{children}</span>
        </div>
    );
}

function Field({
    label,
    htmlFor,
    error,
    optional = false,
    className,
    children,
}: {
    label: string;
    htmlFor: string;
    error?: string;
    optional?: boolean;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('grid content-start gap-2', className)}>
            <Label htmlFor={htmlFor}>
                {label}
                {optional && (
                    <span className="font-normal text-muted-foreground">
                        {' '}
                        (optional)
                    </span>
                )}
            </Label>
            {children}
            <InputError message={error} />
        </div>
    );
}

CreateOrder.layout = {
    breadcrumbs: [
        { title: 'Orders', href: ordersIndex() },
        { title: 'New', href: ordersCreate() },
    ],
};
