import { Form, Head } from "@inertiajs/react";
import { CheckCircle2, Clock, MapPin, ShoppingBag } from "lucide-react";
import InputError from "@/components/input-error";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { Spinner } from "@/components/ui/spinner";
import { formatMoney } from "@/lib/money";
import { update as updateDelivery } from "@/routes/public-orders/delivery";

type PublicOrder = {
    token: string;
    order_number: number;
    status: string;
    payment_status: string;
    fulfillment_status: string;
    subtotal: string;
    discount: string;
    tax: string;
    total: string;
    currency: string;
    payment_method: string;
    expires_at: string | null;
    created_at: string | null;
    customer_name: string | null;
    delivery: {
        delivery_address: string | null;
        delivery_city: string | null;
        delivery_region: string | null;
        delivery_landmark: string | null;
    };
    accepts_delivery_changes: boolean;
    items: Array<{
        id: string;
        product_name: string;
        variation_name: string | null;
        quantity: number;
        unit_price: string;
        total: string;
    }>;
};

interface Props {
    order: PublicOrder;
    business: { name: string; logo_url: string | null };
}

const progressLabels: Record<string, string> = {
    unfulfilled: "Order received",
    preparing: "Being prepared",
    ready: "Ready",
    assigned: "Rider assigned",
    picked_up: "With the rider",
    out_for_delivery: "On the way",
    delivered: "Delivered",
};

export default function PublicOrderPage({ order, business }: Props) {
    const money = (amount: string) => formatMoney(amount, order.currency);
    const isPaid = order.payment_status === "paid";
    const isClosed = ["cancelled", "expired"].includes(order.status);

    return (
        <>
            <Head title={`Order #${order.order_number} · ${business.name}`} />

            <div className="min-h-svh bg-muted/40">
                <div className="mx-auto flex max-w-lg flex-col gap-4 px-4 py-6">
                    <header className="flex items-center gap-3">
                        <div className="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border bg-background">
                            {business.logo_url ? (
                                <img
                                    src={business.logo_url}
                                    alt=""
                                    className="size-full object-cover"
                                />
                            ) : (
                                <ShoppingBag className="size-5 text-muted-foreground" />
                            )}
                        </div>
                        <div>
                            <h1 className="font-semibold">{business.name}</h1>
                            <p className="text-sm text-muted-foreground">
                                Order #{order.order_number}
                            </p>
                        </div>
                    </header>

                    <StatusPanel
                        order={order}
                        isPaid={isPaid}
                        isClosed={isClosed}
                    />

                    <section className="rounded-xl border bg-background p-4">
                        <h2 className="mb-3 font-medium">Your order</h2>
                        <ul className="divide-y text-sm">
                            {order.items.map((item) => (
                                <li
                                    key={item.id}
                                    className="flex justify-between gap-4 py-2"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {item.product_name}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {item.variation_name &&
                                                `${item.variation_name} · `}
                                            {item.quantity} ×{" "}
                                            {money(item.unit_price)}
                                        </p>
                                    </div>
                                    <span className="font-medium">
                                        {money(item.total)}
                                    </span>
                                </li>
                            ))}
                        </ul>
                        <div className="mt-2 grid gap-1 border-t pt-3 text-sm">
                            {Number(order.discount) > 0 && (
                                <div className="flex justify-between text-muted-foreground">
                                    <span>Discount</span>
                                    <span>−{money(order.discount)}</span>
                                </div>
                            )}
                            {Number(order.tax) > 0 && (
                                <div className="flex justify-between text-muted-foreground">
                                    <span>Tax</span>
                                    <span>{money(order.tax)}</span>
                                </div>
                            )}
                            <div className="flex justify-between text-base font-semibold">
                                <span>Total</span>
                                <span>{money(order.total)}</span>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Delivery is paid to the rider when your order
                                arrives.
                            </p>
                        </div>
                    </section>

                    <section className="rounded-xl border bg-background p-4">
                        <h2 className="mb-1 flex items-center gap-2 font-medium">
                            <MapPin className="size-4" />
                            Delivery details
                        </h2>
                        {order.accepts_delivery_changes ? (
                            <Form
                                {...updateDelivery.form(order.token)}
                                options={{ preserveScroll: true }}
                                disableWhileProcessing
                                className="mt-3 grid gap-3"
                            >
                                {({ errors, processing }) => (
                                    <>
                                        <p className="text-sm text-muted-foreground">
                                            Check where the rider should bring
                                            your order.
                                        </p>
                                        <DeliveryField
                                            name="delivery_address"
                                            label="Address"
                                            placeholder="House number and street"
                                            defaultValue={
                                                order.delivery.delivery_address
                                            }
                                            error={errors.delivery_address}
                                            required
                                        />
                                        <div className="grid grid-cols-2 gap-3">
                                            <DeliveryField
                                                name="delivery_city"
                                                label="City / area"
                                                placeholder="Accra"
                                                defaultValue={
                                                    order.delivery.delivery_city
                                                }
                                                error={errors.delivery_city}
                                            />
                                            <DeliveryField
                                                name="delivery_region"
                                                label="Region"
                                                defaultValue={
                                                    order.delivery
                                                        .delivery_region
                                                }
                                                error={errors.delivery_region}
                                            />
                                        </div>
                                        <DeliveryField
                                            name="delivery_landmark"
                                            label="Landmark"
                                            placeholder="Near the Shell station"
                                            defaultValue={
                                                order.delivery.delivery_landmark
                                            }
                                            error={errors.delivery_landmark}
                                        />
                                        <Button
                                            type="submit"
                                            variant="outline"
                                            disabled={processing}
                                        >
                                            {processing && <Spinner />}
                                            Save delivery details
                                        </Button>
                                    </>
                                )}
                            </Form>
                        ) : (
                            <div className="mt-2 grid gap-0.5 text-sm">
                                <p>{order.delivery.delivery_address || "—"}</p>
                                <p className="text-muted-foreground">
                                    {[
                                        order.delivery.delivery_city,
                                        order.delivery.delivery_region,
                                    ]
                                        .filter(Boolean)
                                        .join(", ")}
                                </p>
                                {order.delivery.delivery_landmark && (
                                    <p className="text-muted-foreground">
                                        Near {order.delivery.delivery_landmark}
                                    </p>
                                )}
                            </div>
                        )}
                    </section>

                    {!isPaid && !isClosed && (
                        <section className="rounded-xl border bg-background p-4">
                            <Button className="w-full" size="lg" disabled>
                                Pay {money(order.total)} with MoMo
                            </Button>
                            <p className="mt-2 text-center text-xs text-muted-foreground">
                                Online payment is coming soon. For now, pay{" "}
                                {business.name} as agreed in your chat.
                            </p>
                        </section>
                    )}
                </div>
            </div>
        </>
    );
}

function StatusPanel({
    order,
    isPaid,
    isClosed,
}: {
    order: PublicOrder;
    isPaid: boolean;
    isClosed: boolean;
}) {
    if (isClosed) {
        return (
            <div className="rounded-xl border border-destructive/30 bg-destructive/5 p-4 text-sm">
                This order was{" "}
                {order.status === "expired"
                    ? "not paid in time and has expired"
                    : "cancelled"}
                . Message the shop if you still want these items.
            </div>
        );
    }

    if (!isPaid) {
        return (
            <div className="flex gap-3 rounded-xl border bg-background p-4 text-sm">
                <Clock className="mt-0.5 size-4 shrink-0 text-amber-600" />
                <div>
                    <p className="font-medium">Waiting for payment</p>
                    {order.expires_at && (
                        <p className="text-muted-foreground">
                            Your items are held until{" "}
                            {new Date(order.expires_at).toLocaleString()}.
                        </p>
                    )}
                </div>
            </div>
        );
    }

    return (
        <div className="flex gap-3 rounded-xl border bg-background p-4 text-sm">
            <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" />
            <div>
                <p className="font-medium">
                    {order.status === "completed"
                        ? "Delivered — thank you!"
                        : "Payment received"}
                </p>
                <p className="text-muted-foreground">
                    {progressLabels[order.fulfillment_status] ??
                        order.fulfillment_status}
                </p>
            </div>
        </div>
    );
}

function DeliveryField({
    name,
    label,
    defaultValue,
    error,
    placeholder,
    required = false,
}: {
    name: string;
    label: string;
    defaultValue: string | null;
    error?: string;
    placeholder?: string;
    required?: boolean;
}) {
    return (
        <div className="grid gap-1.5">
            <Label htmlFor={name}>{label}</Label>
            <Input
                id={name}
                name={name}
                defaultValue={defaultValue ?? ""}
                placeholder={placeholder}
                required={required}
            />
            <InputError message={error} />
        </div>
    );
}
