import { Head, Link } from '@inertiajs/react';
import { MessageCircle } from 'lucide-react';
import DeliveryDetails from '@/components/public-order/delivery-details';
import OrderHeader from '@/components/public-order/order-header';
import OrderPayment from '@/components/public-order/order-payment';
import OrderStatusPanel from '@/components/public-order/order-status-panel';
import OrderSummary from '@/components/public-order/order-summary';
import OrderTimeline from '@/components/public-order/order-timeline';
import { Button } from '@/components/ui/button';
import type {
    OrderBusiness,
    PublicOrder,
} from '@/components/public-order/types';
import { formatMoney } from '@/lib/money';

interface Props {
    order: PublicOrder;
    business: OrderBusiness;
}

export default function PublicOrderPage({ order, business }: Props) {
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

                    {business.store_url && (
                        <Link
                            href={business.store_url}
                            className="text-center text-sm font-medium text-primary underline-offset-4 hover:underline"
                        >
                            Continue shopping at {business.name}
                        </Link>
                    )}
                </div>
            </div>
        </>
    );
}
