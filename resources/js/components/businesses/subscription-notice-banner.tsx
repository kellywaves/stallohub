import { Link } from '@inertiajs/react';
import { CircleAlert } from 'lucide-react';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import {
    supportMailto,
    useSubscriptionTerms,
    useSupportEmail,
} from '@/lib/support';
import { terms } from '@/routes';
import type { SubscriptionNotice } from '@/types/dashboard';

/** "2026-11-30" → "30 Nov", read as a calendar date so no time zone shifts it a day. */
function formatDay(date: string): string {
    return new Date(`${date}T00:00:00`).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
    });
}

/**
 * Shown on the business dashboard once the monthly fee is overdue, so the pause is never a
 * surprise, and while the store is paused.
 */
export default function SubscriptionNoticeBanner({
    notice,
}: {
    notice: SubscriptionNotice;
}) {
    const supportEmail = useSupportEmail();
    const fee = useSubscriptionTerms();

    return (
        <Alert variant={notice.is_paused ? 'destructive' : 'default'}>
            <CircleAlert />
            <AlertTitle>
                {notice.is_paused
                    ? 'Your store is paused'
                    : `Your monthly fee was due on ${formatDay(notice.due_on)}`}
            </AlertTitle>
            <AlertDescription>
                <p>
                    {notice.is_paused
                        ? "Customers can't see your store or place orders until the fee is paid. Your products, orders and settings are saved."
                        : `Your store will be paused on ${notice.pauses_on ? formatDay(notice.pauses_on) : 'soon'} unless it is paid.`}{' '}
                    Pay {fee.currency} {fee.fee} by mobile money to{' '}
                    <strong>{fee.pay_to_number}</strong> ({fee.pay_to_name}),
                    with your shop name as the reference. You'll get an SMS
                    receipt from StalloHub. We never ask for your PIN.{' '}
                    <a
                        href={supportMailto(
                            supportEmail,
                            'Monthly fee',
                            'Business name:\nQuestion:',
                        )}
                        className="underline underline-offset-2"
                    >
                        Contact us
                    </a>{' '}
                    ·{' '}
                    <Link
                        href={terms()}
                        className="underline underline-offset-2"
                    >
                        Terms
                    </Link>
                </p>
            </AlertDescription>
        </Alert>
    );
}
