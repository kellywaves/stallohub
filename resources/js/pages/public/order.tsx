import { Head, Link } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import DeliveryDetails from '@/components/public-order/delivery-details';
import OrderHeader from '@/components/public-order/order-header';
import OrderPayment from '@/components/public-order/order-payment';
import OrderReceipt from '@/components/public-order/order-receipt';
import OrderStatusPanel from '@/components/public-order/order-status-panel';
import OrderSummary from '@/components/public-order/order-summary';
import OrderTimeline from '@/components/public-order/order-timeline';
import { Button } from '@/components/ui/button';
import type {
    OrderBusiness,
    PublicOrder,
    OrderReceipt as Receipt,
} from '@/components/public-order/types';
import SiteFooter from '@/components/site-footer';
import { formatMoney } from '@/lib/money';
import { supportMailto, useSupportEmail } from '@/lib/support';
import { refunds } from '@/routes';

interface Props {
    order: PublicOrder;
    business: OrderBusiness;
    receipt: Receipt | null;
}

export default function PublicOrderPage({ order, business, receipt }: Props) {
    const supportEmail = useSupportEmail();
    const money = (amount: string) => formatMoney(amount, order.currency);
    const isPaid = order.payment_status === 'paid';
    const isClosed = ['cancelled', 'expired'].includes(order.status);
    const paysOnDelivery = order.payment_method === 'Cash';

    return (
        <>
            <Head title={`Order #${order.order_number} · ${business.name}`} />

            <div className="min-h-svh bg-muted/40">
                <div className="mx-auto flex max-w-lg flex-col gap-4 px-4 py-6">
                    <OrderHeader
                        business={business}
                        orderNumber={order.order_number}
                        trackingCode={order.tracking_code}
                    />

                    <OrderStatusPanel
                        order={order}
                        isPaid={isPaid}
                        isClosed={isClosed}
                        paysOnDelivery={paysOnDelivery}
                    />

                    {!isClosed && <OrderTimeline order={order} />}

                    {receipt && (
                        <OrderReceipt token={order.token} receipt={receipt} />
                    )}

                    <OrderSummary order={order} money={money} />

                    <DeliveryDetails order={order} />

                    {!isPaid && !isClosed && (
                        <OrderPayment
                            order={order}
                            businessName={business.name}
                            paysOnDelivery={paysOnDelivery}
                            money={money}
                        />
                    )}

                    {business.whatsapp_url && (
                        <Button
                            asChild
                            className="bg-[#25D366] text-white hover:bg-[#1ebe5a]"
                        >
                            <a
                                href={business.whatsapp_url}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <MessageCircle className="mr-2 size-4" />
                                Chat with {business.name} on WhatsApp
                            </a>
                        </Button>
                    )}

                    <section className="grid gap-1 border bg-background p-4 text-sm">
                        <p className="font-medium">
                            Need help with this order?
                        </p>
                        <p className="text-muted-foreground">
                            Message {business.name} first
                            {business.whatsapp_url ? ' on WhatsApp' : ''}. For
                            payment problems, or if the shop doesn't respond,{' '}
                            <a
                                className="font-medium text-primary underline-offset-4 hover:underline"
                                href={supportMailto(
                                    supportEmail,
                                    `Help with order #${order.order_number} at ${business.name}`,
                                    `Order link: ${window.location.href}\nWhat happened:`,
                                )}
                            >
                                contact StalloHub support
                            </a>
                            . See our{' '}
                            <Link
                                href={refunds()}
                                className="font-medium text-primary underline-offset-4 hover:underline"
                            >
                                refund policy
                            </Link>
                            .
                        </p>
                    </section>

                    {business.store_url && (
                        <Link
                            href={business.store_url}
                            className="text-center text-sm font-medium text-primary underline-offset-4 hover:underline"
                        >
                            Continue shopping at {business.name}
                        </Link>
                    )}
                </div>

                <SiteFooter />
            </div>
        </>
    );
}
