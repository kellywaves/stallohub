import { Form } from '@inertiajs/react';
import { MapPin } from 'lucide-react';
import { useState } from 'react';
import AddressPicker, { addressFromRecord } from '@/components/address-picker';
import InputError from '@/components/input-error';
import type { PublicOrder } from '@/components/public-order/types';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { update as updateDelivery } from '@/routes/public-orders/delivery';

/**
 * Lets the customer correct where the rider goes while the shop still accepts changes;
 * after that it shows the address read-only.
 */
export default function DeliveryDetails({ order }: { order: PublicOrder }) {
    const [location, setLocation] = useState(() =>
        addressFromRecord(order.delivery, 'delivery_'),
    );

    return (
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
                                Check where the rider should bring your order.
                            </p>
                            <AddressPicker
                                value={location}
                                onChange={setLocation}
                                errors={errors}
                                prefix="delivery_"
                                withHiddenInputs
                            />
                            <DeliveryField
                                name="delivery_landmark"
                                label="Landmark"
                                placeholder="Near the Shell station"
                                defaultValue={order.delivery.delivery_landmark}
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
                    <p>{order.delivery.delivery_address || '—'}</p>
                    <p className="text-muted-foreground">
                        {[
                            order.delivery.delivery_city,
                            order.delivery.delivery_region,
                        ]
                            .filter(Boolean)
                            .join(', ')}
                    </p>
                    {order.delivery.delivery_landmark && (
                        <p className="text-muted-foreground">
                            Near {order.delivery.delivery_landmark}
                        </p>
                    )}
                </div>
            )}
        </section>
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
                defaultValue={defaultValue ?? ''}
                placeholder={placeholder}
                required={required}
            />
            <InputError message={error} />
        </div>
    );
}
