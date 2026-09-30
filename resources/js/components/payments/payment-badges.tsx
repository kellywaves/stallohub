import { Badge } from '@/components/ui/badge';
import type { PaymentListItem } from './types';

/**
 * The attempt's own status, plus where its refund is when one is owed or under way.
 */
export function PaymentBadges({
    payment,
}: {
    payment: Pick<
        PaymentListItem,
        | 'status'
        | 'status_label'
        | 'refund_outstanding'
        | 'refund_status'
        | 'refund_status_label'
    >;
}) {
    return (
        <div className="flex flex-wrap gap-1">
            <Badge
                variant={
                    payment.status === 'success'
                        ? 'secondary'
                        : payment.status === 'failed'
                          ? 'destructive'
                          : 'outline'
                }
            >
                {payment.status_label}
            </Badge>
            {payment.refund_status_label ? (
                <Badge
                    variant={
                        payment.refund_status === 'processed'
                            ? 'secondary'
                            : payment.refund_status === 'failed' ||
                                payment.refund_status === 'needs-attention'
                              ? 'destructive'
                              : 'outline'
                    }
                >
                    {payment.refund_status_label}
                </Badge>
            ) : (
                payment.refund_outstanding && (
                    <Badge variant="destructive">Refund needed</Badge>
                )
            )}
        </div>
    );
}
