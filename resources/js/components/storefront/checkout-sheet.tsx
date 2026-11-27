import { useForm } from '@inertiajs/react';
import { Lock } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactElement } from 'react';
import AddressPicker, { emptyAddress } from '@/components/address-picker';
import type { AddressValue } from '@/components/address-picker';
import {
    couponDiscountMinor,
    meetsCouponMinimum,
} from '@/components/coupons/coupon-discount';
import type { CouponRules } from '@/components/coupons/coupon-discount';
import OrderCouponInput from '@/components/coupons/order-coupon-input';
import InputError from '@/components/input-error';
import { toMinor } from '@/components/orders/order-items-editor';
import CartLines from '@/components/storefront/cart-lines';
import type {
    Business,
    CartEntry,
    FormatMoney,
} from '@/components/storefront/types';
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
import { privacy, refunds, terms } from '@/routes';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { couponCheck } from '@/routes/storefront';
import { store as placeOrder } from '@/routes/storefront/orders';
import { usePaymentProvider } from '@/lib/support';

type CheckoutForm = {
    name: string;
    phone: string;
    email: string;
    delivery_landmark: string;
    notes: string;
    payment_option: 'online' | 'on_delivery';
};

export default function CheckoutSheet({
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
    money: FormatMoney;
    onPlaced: () => void;
}) {
    const paymentProvider = usePaymentProvider();
    const [location, setLocation] = useState<AddressValue>(emptyAddress);
    const form = useForm<CheckoutForm>({
        name: '',
        phone: '',
        email: '',
        delivery_landmark: '',
        notes: '',
        payment_option: business.accepts_online_payments
            ? 'online'
            : 'on_delivery',
    });
    const errors = form.errors as Partial<Record<string, string>>;
    const [coupon, setCoupon] = useState<CouponRules | null>(null);

    // Summed in pesewas, like the server, so the preview matches the placed order.
    const subtotalMinor = entries.reduce(
        (sum, line) => sum + toMinor(line.variation.price) * line.quantity,
        0,
    );
    const couponApplies =
        coupon !== null && meetsCouponMinimum(coupon, subtotalMinor);
    const couponDiscount = couponApplies
        ? couponDiscountMinor(coupon, subtotalMinor, 0)
        : 0;
    const total = (subtotalMinor - couponDiscount) / 100;

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.transform((data) => ({
            ...data,
            coupon_code: couponApplies ? coupon.code : '',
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

        // Paying online leaves for the provider's checkout without a success callback, so the cart is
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
                                    description="Pay now securely with MoMo or card."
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

                        <section className="grid gap-2 border p-3">
                            <h3 className="text-sm font-medium">Summary</h3>
                            <CartLines
                                entries={entries}
                                money={money}
                                errors={errors}
                            />
                            <div className="flex justify-between border-t pt-2 text-sm">
                                <span>Subtotal</span>
                                <span>{money(subtotal)}</span>
                            </div>
                            <OrderCouponInput
                                checkUrl={couponCheck.url(business.slug)}
                                applied={coupon}
                                onChange={setCoupon}
                                customer={{ id: null, phone: form.data.phone }}
                                discount={money(couponDiscount / 100)}
                                warning={
                                    coupon && !couponApplies
                                        ? `Needs an order of at least ${money(coupon.minimum_order_amount ?? 0)}. Add items or remove the coupon.`
                                        : null
                                }
                                error={errors.coupon_code}
                            />
                            <div className="flex justify-between border-t pt-2 font-semibold">
                                <span>Total</span>
                                <span>{money(total)}</span>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Delivery is paid to the rider.
                            </p>
                            <InputError message={errors.items} />
                        </section>
                    </div>

                    <SheetFooter>
                        <p className="text-center text-xs text-muted-foreground [&_a]:underline [&_a]:underline-offset-2">
                            {payOnline && (
                                <span className="mb-1 flex items-center justify-center gap-1">
                                    <Lock className="size-3" />
                                    Payment is processed securely by{' '}
                                    {paymentProvider ?? 'our payment provider'}.
                                </span>
                            )}
                            By placing this order, you agree to the{' '}
                            <a
                                href={terms.url()}
                                target="_blank"
                                rel="noopener"
                            >
                                Terms
                            </a>
                            ,{' '}
                            <a
                                href={privacy.url()}
                                target="_blank"
                                rel="noopener"
                            >
                                Privacy policy
                            </a>{' '}
                            and{' '}
                            <a
                                href={refunds.url()}
                                target="_blank"
                                rel="noopener"
                            >
                                Refund policy
                            </a>
                            .
                        </p>
                        <Button
                            type="submit"
                            size="lg"
                            disabled={form.processing || entries.length === 0}
                        >
                            {form.processing && <Spinner />}
                            {payOnline
                                ? `Place order & pay ${money(total)}`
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
                'flex cursor-pointer items-start gap-3 border p-3 text-sm',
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
