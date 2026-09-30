import { Head, setLayoutProps } from '@inertiajs/react';
import Heading from '@/components/heading';
import { PaymentBadges } from '@/components/payments/payment-badges';
import PaymentDetail from '@/components/payments/payment-detail';
import type { PaymentDetail as Payment } from '@/components/payments/types';
import { useCan } from '@/lib/can';
import { formatMoney } from '@/lib/money';
import { show as ordersShow } from '@/routes/orders';
import {
    index as paymentsIndex,
    show as paymentsShow,
} from '@/routes/payments';

export default function ShowPayment({ payment }: { payment: Payment }) {
    const can = useCan();

    setLayoutProps({
        breadcrumbs: [
            { title: 'Payments', href: paymentsIndex() },
            {
                title: payment.order
                    ? `Order #${payment.order.order_number}`
                    : payment.reference,
                href: paymentsShow(payment.id),
            },
        ],
    });

    return (
        <>
            <Head title={`Payment ${payment.reference}`} />

            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
                <div className="flex flex-wrap items-start gap-3">
                    <Heading
                        title={formatMoney(payment.amount, payment.currency)}
                        description={
                            payment.order
                                ? `Payment for order #${payment.order.order_number}`
                                : 'Payment'
                        }
                    />
                    <PaymentBadges payment={payment} />
                </div>

                <PaymentDetail
                    payment={payment}
                    orderHref={
                        payment.order && can('orders:view')
                            ? ordersShow.url(payment.order.id)
                            : undefined
                    }
                />
            </div>
        </>
    );
}
