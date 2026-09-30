import { Head, setLayoutProps, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import OrderItemsEditor, {
    toMinor,
    useItemsSubtotal,
} from '@/components/orders/order-items-editor';
import type { ItemRow } from '@/components/orders/order-items-editor';
import type { OrderableProduct } from '@/components/orders/types';
import { MobileActionBar } from '@/components/mobile/mobile-action-bar';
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
import { Spinner } from '@/components/ui/spinner';
import { useMoney } from '@/lib/money';
import { index as ordersIndex, show as ordersShow } from '@/routes/orders';
import {
    edit as editItems,
    update as updateItems,
} from '@/routes/orders/items';

type ExistingItem = {
    product_id: string;
    product_variation_id: string;
    product_name: string;
    variation_name: string | null;
    quantity: number;
    unit_price: string;
};

interface Props {
    order: {
        id: string;
        order_number: number;
        discount: string;
        tax: string;
        coupon: { code: string; summary: string } | null;
        customer: { name: string; phone: string } | null;
        items: ExistingItem[];
    };
    products: OrderableProduct[];
}

type EditItemsForm = {
    items: ItemRow[];
    discount: string;
    tax: string;
};

export default function EditOrderItems({ order, products }: Props) {
    const money = useMoney();

    setLayoutProps({
        breadcrumbs: [
            { title: 'Orders', href: ordersIndex() },
            { title: `#${order.order_number}`, href: ordersShow(order.id) },
            { title: 'Edit items', href: editItems(order.id) },
        ],
    });

    const lockedPrices = Object.fromEntries(
        order.items.map((item) => [item.product_variation_id, item.unit_price]),
    );
    const heldQuantities = Object.fromEntries(
        order.items.map((item) => [item.product_variation_id, item.quantity]),
    );

    const form = useForm<EditItemsForm>({
        items: order.items.map((item) => ({
            product_id: item.product_id,
            product_variation_id: item.product_variation_id,
            quantity: String(item.quantity),
        })),
        discount: Number(order.discount) > 0 ? order.discount : '',
        tax: Number(order.tax) > 0 ? order.tax : '',
    });

    const subtotal = useItemsSubtotal(products, form.data.items, lockedPrices);
    const total =
        subtotal + toMinor(form.data.tax) - toMinor(form.data.discount);

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.transform((data) => ({
            ...data,
            items: data.items.map(({ product_variation_id, quantity }) => ({
                product_variation_id,
                quantity,
            })),
        }));

        form.put(updateItems.url(order.id));
    };

    return (
        <>
            <Head title={`Edit order #${order.order_number}`} />

            <form
                onSubmit={submit}
                className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4"
            >
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={`Edit order #${order.order_number}`}
                        description={
                            order.customer
                                ? `${order.customer.name} · ${order.customer.phone}`
                                : undefined
                        }
                    />
                    <Button
                        type="submit"
                        disabled={form.processing}
                        className="hidden md:inline-flex"
                    >
                        {form.processing && <Spinner />}
                        Save changes
                    </Button>
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Items</CardTitle>
                            <CardDescription>
                                Items already on the order keep the price they
                                were ordered at. Stock held for this order is
                                adjusted when you save.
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
                                lockedPrices={lockedPrices}
                                heldQuantities={heldQuantities}
                            />
                        </CardContent>
                    </Card>

                    <Card className="content-start">
                        <CardHeader>
                            <CardTitle>Summary</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3 text-sm">
                            <div className="flex justify-between">
                                <span className="text-muted-foreground">
                                    Subtotal
                                </span>
                                <span>{money(subtotal / 100)}</span>
                            </div>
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
                                    <InputError message={form.errors[key]} />
                                </div>
                            ))}
                            {order.coupon && (
                                <div className="grid gap-1">
                                    <div className="flex justify-between">
                                        <span className="text-muted-foreground">
                                            Coupon {order.coupon.code}
                                        </span>
                                        <span>{order.coupon.summary}</span>
                                    </div>
                                    <InputError
                                        message={
                                            (
                                                form.errors as Record<
                                                    string,
                                                    string
                                                >
                                            ).coupon_code
                                        }
                                    />
                                </div>
                            )}
                            <div className="flex justify-between border-t pt-3 text-base font-semibold">
                                <span>
                                    Total
                                    {order.coupon && (
                                        <span className="block text-xs font-normal text-muted-foreground">
                                            before coupon
                                        </span>
                                    )}
                                </span>
                                <span>{money(total / 100)}</span>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                If the total changes, send the customer the
                                order link again.
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <MobileActionBar className="justify-between">
                    <div className="grid">
                        <span className="text-xs text-muted-foreground">
                            {order.coupon ? 'Total before coupon' : 'Total'}
                        </span>
                        <span className="font-semibold tabular-nums">
                            {money(total / 100)}
                        </span>
                    </div>
                    <Button type="submit" size="lg" disabled={form.processing}>
                        {form.processing && <Spinner />}
                        Save changes
                    </Button>
                </MobileActionBar>
            </form>
        </>
    );
}
