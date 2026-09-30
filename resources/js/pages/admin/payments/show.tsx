import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { PaymentBadges } from '@/components/payments/payment-badges';
import PaymentDetail from '@/components/payments/payment-detail';
import type { PaymentDetail as Payment } from '@/components/payments/types';
import { formatMoney } from '@/lib/money';
import { show as adminBusinessesShow } from '@/routes/admin/businesses';
import { index as adminPaymentsIndex } from '@/routes/admin/payments';

export default function AdminShowPayment({
    payment,
}: {
    payment: Payment & { business: { id: string; name: string; slug: string } };
}) {
    return (
        <>
            <Head title={`Payment ${payment.reference}`} />

            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-4">
                <div className="flex flex-wrap items-start gap-3">
                    <Heading
                        title={formatMoney(payment.amount, payment.currency)}
                        description={
                            payment.order
                                ? `Order #${payment.order.order_number}`
                                : undefined
                        }
                    />
                    <PaymentBadges payment={payment} />
                </div>

                <p className="-mt-4 text-sm text-muted-foreground">
                    Business:{' '}
                    <Link
                        href={adminBusinessesShow(payment.business.slug)}
                        className="text-foreground underline underline-offset-4"
                    >
                        {payment.business.name}
                    </Link>
                </p>

                <PaymentDetail payment={payment} showRawData />
            </div>
        </>
    );
}

AdminShowPayment.layout = {
    breadcrumbs: [{ title: 'All payments', href: adminPaymentsIndex() }],
};
