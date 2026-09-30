import { Form } from '@inertiajs/react';
import type { FormatMoney, PublicOrder } from '@/components/public-order/types';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { store as startPayment } from '@/routes/public-orders/payments';

/** How the customer pays an unpaid order: online via Paystack, on delivery, or as agreed in chat. */
export default function OrderPayment({
    order,
    businessName,
    paysOnDelivery,
    money,
}: {
    order: PublicOrder;
    businessName: string;
    paysOnDelivery: boolean;
    money: FormatMoney;
}) {
    return (
        <section className="rounded-xl border bg-background p-4">
            {order.can_pay_online ? (
                <Form {...startPayment.form(order.token)}>
                    {({ processing }) => (
                        <>
                            <Button
                                type="submit"
                                className="w-full"
                                size="lg"
                                disabled={processing}
                            >
                                {processing && <Spinner />}
                                Pay {money(order.total)} with MoMo or card
                            </Button>
                            <p className="mt-2 text-center text-xs text-muted-foreground">
                                Secure payment by Paystack. Approve the prompt
                                on your phone to finish.
                            </p>
                        </>
                    )}
                </Form>
            ) : (
                <p className="text-center text-sm text-muted-foreground">
                    {paysOnDelivery
                        ? `Pay ${money(order.total)} when the rider brings your order.`
                        : `Pay ${businessName} as agreed in your chat. This page updates once they confirm your payment.`}
                </p>
            )}
        </section>
    );
}
