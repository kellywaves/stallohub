import { Head, router, useForm } from "@inertiajs/react";
import { Plus, Search, UserRound, X } from "lucide-react";
import { useEffect, useMemo, useState } from "react";
import type { FormEvent, ReactNode } from "react";
import Heading from "@/components/heading";
import InputError from "@/components/input-error";
import type {
    CustomerSummary,
    OrderableProduct,
    PaymentMethodOption,
} from "@/components/orders/types";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
    NativeSelect,
    NativeSelectOption,
} from "@/components/ui/native-select";
import { Spinner } from "@/components/ui/spinner";
import { Switch } from "@/components/ui/switch";
import { Textarea } from "@/components/ui/textarea";
import { useMoney } from "@/lib/money";
import { cn } from "@/lib/utils";
import {
    create as ordersCreate,
    index as ordersIndex,
    store as ordersStore,
} from "@/routes/orders";

type ItemRow = {
    product_id: string;
    product_variation_id: string;
    quantity: string;
};

type OrderForm = {
    customer_id: string;
    customer: { name: string; phone: string; email: string };
    items: ItemRow[];
    delivery_address: string;
    delivery_city: string;
    delivery_region: string;
    delivery_landmark: string;
    notes: string;
    discount: string;
    tax: string;
    payment_method: string;
    already_paid: boolean;
};

interface Props {
    products: OrderableProduct[];
    paymentMethods: PaymentMethodOption[];
    selectedCustomer: CustomerSummary | null;
    customerResults?: CustomerSummary[];
}

/**
 * Money is summed in pesewas so the preview matches the server's total exactly.
 */
const toMinor = (amount: string): number =>
    Math.round((Number(amount) || 0) * 100);

export default function CreateOrder({
    products,
    paymentMethods,
    selectedCustomer,
    customerResults = [],
}: Props) {
    const money = useMoney();
    const [customer, setCustomer] = useState<CustomerSummary | null>(
        selectedCustomer,
    );
    const [isNewCustomer, setIsNewCustomer] = useState(false);
    const [search, setSearch] = useState("");

    const form = useForm<OrderForm>({
        customer_id: selectedCustomer?.id ?? "",
        customer: { name: "", phone: "", email: "" },
        items: [{ product_id: "", product_variation_id: "", quantity: "1" }],
        delivery_address: selectedCustomer?.address ?? "",
        delivery_city: selectedCustomer?.city ?? "",
        delivery_region: selectedCustomer?.region ?? "",
        delivery_landmark: selectedCustomer?.landmark ?? "",
        notes: "",
        discount: "",
        tax: "",
        payment_method: paymentMethods[0]?.value ?? "",
        already_paid: false,
    });

    useEffect(() => {
        if (customer || isNewCustomer) {
            return;
        }

        const timer = setTimeout(() => {
            router.reload({
                only: ["customerResults"],
                data: { customer_search: search },
                preserveUrl: true,
            });
        }, 250);

        return () => clearTimeout(timer);
    }, [search, customer, isNewCustomer]);

    const variationsById = useMemo(() => {
        const map = new Map<
            string,
            {
                product: OrderableProduct;
                variation: OrderableProduct["variations"][number];
            }
        >();
        products.forEach((product) =>
            product.variations.forEach((variation) =>
                map.set(variation.id, { product, variation }),
            ),
        );

        return map;
    }, [products]);

    const subtotal = form.data.items.reduce((sum, item) => {
        const line = variationsById.get(item.product_variation_id);

        return (
            sum +
            (line
                ? toMinor(line.variation.price) * (Number(item.quantity) || 0)
                : 0)
        );
    }, 0);
    const total =
        subtotal + toMinor(form.data.tax) - toMinor(form.data.discount);

    const chooseCustomer = (chosen: CustomerSummary) => {
        setCustomer(chosen);
        form.setData({
            ...form.data,
            customer_id: chosen.id,
            delivery_address: chosen.address ?? "",
            delivery_city: chosen.city ?? "",
            delivery_region: chosen.region ?? "",
            delivery_landmark: chosen.landmark ?? "",
        });
    };

    const clearCustomer = () => {
        setCustomer(null);
        setIsNewCustomer(false);
        form.setData("customer_id", "");
    };

    const setItem = (index: number, changes: Partial<ItemRow>) => {
        form.setData(
            "items",
            form.data.items.map((item, current) =>
                current === index ? { ...item, ...changes } : item,
            ),
        );
    };

    const chooseProduct = (index: number, productId: string) => {
        const product = products.find(
            (candidate) => candidate.id === productId,
        );

        setItem(index, {
            product_id: productId,
            product_variation_id:
                product && !product.has_variations
                    ? product.variations[0].id
                    : "",
        });
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        form.transform((data) => ({
            ...data,
            customer_id: isNewCustomer ? "" : data.customer_id,
            customer: isNewCustomer ? data.customer : undefined,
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
                    <Button type="submit" disabled={form.processing}>
                        {form.processing && <Spinner />}
                        Create order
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
                                            error={error("customer.name")}
                                        >
                                            <Input
                                                id="customer_name"
                                                value={form.data.customer.name}
                                                onChange={(event) =>
                                                    form.setData("customer", {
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
                                            error={error("customer.phone")}
                                        >
                                            <Input
                                                id="customer_phone"
                                                type="tel"
                                                placeholder="024 123 4567"
                                                value={form.data.customer.phone}
                                                onChange={(event) =>
                                                    form.setData("customer", {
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
                                            error={error("customer.email")}
                                            optional
                                        >
                                            <Input
                                                id="customer_email"
                                                type="email"
                                                value={form.data.customer.email}
                                                onChange={(event) =>
                                                    form.setData("customer", {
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
                                                form.setData("customer", {
                                                    ...form.data.customer,
                                                    phone: /\d{3,}/.test(search)
                                                        ? search
                                                        : "",
                                                });
                                            }}
                                        >
                                            <Plus className="mr-2 size-4" />
                                            New customer
                                        </Button>
                                        <InputError
                                            message={
                                                error("customer_id") ??
                                                error("customer")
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
                            <CardContent className="grid gap-3">
                                {products.length === 0 && (
                                    <p className="text-sm text-muted-foreground">
                                        Add active products before taking
                                        orders.
                                    </p>
                                )}
                                {form.data.items.map((item, index) => {
                                    const product = products.find(
                                        (candidate) =>
                                            candidate.id === item.product_id,
                                    );
                                    const line = variationsById.get(
                                        item.product_variation_id,
                                    );
                                    const lineTotal = line
                                        ? toMinor(line.variation.price) *
                                          (Number(item.quantity) || 0)
                                        : 0;
                                    const lowStock =
                                        line &&
                                        product?.track_stock &&
                                        Number(item.quantity) >
                                            line.variation.stock_quantity;

                                    return (
                                        <div
                                            key={index}
                                            className="grid gap-3 rounded-lg border p-3 sm:grid-cols-12"
                                        >
                                            <Field
                                                label="Product"
                                                htmlFor={`item-${index}-product`}
                                                error={error(
                                                    `items.${index}.product_variation_id`,
                                                )}
                                                className="sm:col-span-5"
                                            >
                                                <NativeSelect
                                                    id={`item-${index}-product`}
                                                    className="w-full"
                                                    value={item.product_id}
                                                    onChange={(event) =>
                                                        chooseProduct(
                                                            index,
                                                            event.target.value,
                                                        )
                                                    }
                                                >
                                                    <NativeSelectOption value="">
                                                        Choose a product
                                                    </NativeSelectOption>
                                                    {products.map(
                                                        (candidate) => (
                                                            <NativeSelectOption
                                                                key={
                                                                    candidate.id
                                                                }
                                                                value={
                                                                    candidate.id
                                                                }
                                                            >
                                                                {candidate.name}
                                                            </NativeSelectOption>
                                                        ),
                                                    )}
                                                </NativeSelect>
                                            </Field>
                                            {product?.has_variations ? (
                                                <Field
                                                    label="Option"
                                                    htmlFor={`item-${index}-option`}
                                                    className="sm:col-span-3"
                                                >
                                                    <NativeSelect
                                                        id={`item-${index}-option`}
                                                        className="w-full"
                                                        value={
                                                            item.product_variation_id
                                                        }
                                                        onChange={(event) =>
                                                            setItem(index, {
                                                                product_variation_id:
                                                                    event.target
                                                                        .value,
                                                            })
                                                        }
                                                    >
                                                        <NativeSelectOption value="">
                                                            Choose
                                                        </NativeSelectOption>
                                                        {product.variations.map(
                                                            (variation) => (
                                                                <NativeSelectOption
                                                                    key={
                                                                        variation.id
                                                                    }
                                                                    value={
                                                                        variation.id
                                                                    }
                                                                >
                                                                    {
                                                                        variation.name
                                                                    }
                                                                </NativeSelectOption>
                                                            ),
                                                        )}
                                                    </NativeSelect>
                                                </Field>
                                            ) : (
                                                <div className="hidden sm:col-span-3 sm:block" />
                                            )}
                                            <Field
                                                label="Qty"
                                                htmlFor={`item-${index}-quantity`}
                                                error={error(
                                                    `items.${index}.quantity`,
                                                )}
                                                className="sm:col-span-2"
                                            >
                                                <Input
                                                    id={`item-${index}-quantity`}
                                                    type="number"
                                                    min={1}
                                                    value={item.quantity}
                                                    onChange={(event) =>
                                                        setItem(index, {
                                                            quantity:
                                                                event.target
                                                                    .value,
                                                        })
                                                    }
                                                />
                                            </Field>
                                            <div className="flex items-end justify-between gap-2 sm:col-span-2">
                                                <span className="pb-2 text-sm font-medium">
                                                    {money(lineTotal / 100)}
                                                </span>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    title="Remove item"
                                                    disabled={
                                                        form.data.items
                                                            .length === 1
                                                    }
                                                    onClick={() =>
                                                        form.setData(
                                                            "items",
                                                            form.data.items.filter(
                                                                (_, current) =>
                                                                    current !==
                                                                    index,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <X className="size-4" />
                                                </Button>
                                            </div>
                                            {line && product?.track_stock && (
                                                <p
                                                    className={cn(
                                                        "text-xs sm:col-span-12",
                                                        lowStock
                                                            ? "text-destructive"
                                                            : "text-muted-foreground",
                                                    )}
                                                >
                                                    {
                                                        line.variation
                                                            .stock_quantity
                                                    }{" "}
                                                    available at{" "}
                                                    {money(
                                                        line.variation.price,
                                                    )}{" "}
                                                    each
                                                </p>
                                            )}
                                        </div>
                                    );
                                })}
                                <InputError message={error("items")} />
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="justify-self-start"
                                    onClick={() =>
                                        form.setData("items", [
                                            ...form.data.items,
                                            {
                                                product_id: "",
                                                product_variation_id: "",
                                                quantity: "1",
                                            },
                                        ])
                                    }
                                >
                                    <Plus className="mr-2 size-4" />
                                    Add item
                                </Button>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Delivery</CardTitle>
                                <CardDescription>
                                    Where the rider should take the order. The
                                    customer pays the rider for delivery
                                    directly; it is not part of this order.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-4 sm:grid-cols-2">
                                {(
                                    [
                                        ["delivery_address", "Address"],
                                        ["delivery_city", "City"],
                                        ["delivery_region", "Region"],
                                        ["delivery_landmark", "Landmark"],
                                    ] as const
                                ).map(([key, label]) => (
                                    <Field
                                        key={key}
                                        label={label}
                                        htmlFor={key}
                                        error={error(key)}
                                        optional
                                    >
                                        <Input
                                            id={key}
                                            value={form.data[key]}
                                            onChange={(event) =>
                                                form.setData(
                                                    key,
                                                    event.target.value,
                                                )
                                            }
                                        />
                                    </Field>
                                ))}
                                <Field
                                    label="Notes"
                                    htmlFor="notes"
                                    error={error("notes")}
                                    optional
                                    className="sm:col-span-2"
                                >
                                    <Textarea
                                        id="notes"
                                        rows={2}
                                        value={form.data.notes}
                                        onChange={(event) =>
                                            form.setData(
                                                "notes",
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
                                <Field
                                    label="Method"
                                    htmlFor="payment_method"
                                    error={error("payment_method")}
                                >
                                    <NativeSelect
                                        id="payment_method"
                                        className="w-full"
                                        value={form.data.payment_method}
                                        onChange={(event) =>
                                            form.setData(
                                                "payment_method",
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {paymentMethods.map((method) => (
                                            <NativeSelectOption
                                                key={method.value}
                                                value={method.value}
                                            >
                                                {method.label}
                                            </NativeSelectOption>
                                        ))}
                                    </NativeSelect>
                                </Field>
                                <p className="text-xs text-muted-foreground">
                                    The order is prepared once it is paid. If it
                                    is not paid within 24 hours, it is cancelled
                                    automatically and its stock released.
                                </p>
                                <div className="flex items-center gap-2">
                                    <Switch
                                        id="already_paid"
                                        checked={form.data.already_paid}
                                        onCheckedChange={(checked) =>
                                            form.setData(
                                                "already_paid",
                                                checked,
                                            )
                                        }
                                    />
                                    <Label htmlFor="already_paid">
                                        Customer has already paid
                                    </Label>
                                </div>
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
                                        ["discount", "Discount"],
                                        ["tax", "Tax"],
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
                                <div className="flex justify-between border-t pt-3 text-base font-semibold">
                                    <span>Total</span>
                                    <span>{money(total / 100)}</span>
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </form>
        </>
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
        <div className={cn("grid content-start gap-2", className)}>
            <Label htmlFor={htmlFor}>
                {label}
                {optional && (
                    <span className="font-normal text-muted-foreground">
                        {" "}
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
        { title: "Orders", href: ordersIndex() },
        { title: "New", href: ordersCreate() },
    ],
};
