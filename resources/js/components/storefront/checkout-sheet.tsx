import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { FormEvent, ReactElement } from 'react';
import AddressPicker, { emptyAddress } from '@/components/address-picker';
import type { AddressValue } from '@/components/address-picker';
import InputError from '@/components/input-error';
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
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { store as placeOrder } from '@/routes/storefront/orders';

type CheckoutForm = {
    name: string;
    phone: string;
    email: string;
    delivery_landmark: string;
    notes: string;
    coupon_code: string;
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
