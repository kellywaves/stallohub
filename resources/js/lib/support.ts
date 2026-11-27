import { usePage } from '@inertiajs/react';

/** StalloHub's support address, shared with every page from config('app.support_email'). */
export function useSupportEmail(): string {
    const { support } = usePage<{ support?: { email?: string } }>().props;

    return support?.email ?? 'stallohub@proton.me';
}

/** A mailto: link with the subject (and optional body) filled in, so support knows what it is about. */
export function supportMailto(
    email: string,
    subject: string,
    body?: string,
): string {
    const query = new URLSearchParams({ subject, ...(body ? { body } : {}) });

    return `mailto:${email}?${query.toString().replace(/\+/g, '%20')}`;
}

export type SubscriptionTerms = {
    fee: string;
    currency: string;
    grace_days: number;
    pay_to_number: string;
    pay_to_name: string;
};

/** The monthly fee and where to pay it, shared with every page as subscriptionTerms. */
export function useSubscriptionTerms(): SubscriptionTerms {
    const { subscriptionTerms } = usePage<{
        subscriptionTerms?: SubscriptionTerms;
    }>().props;

    return (
        subscriptionTerms ?? {
            fee: '50',
            currency: 'GHS',
            grace_days: 14,
            pay_to_number: '0592348450',
            pay_to_name: 'Osei Junior Kyeremeh',
        }
    );
}

/** The provider that processes online payments ("Moolre" or "Paystack"), shared with every page; null while online payments are off. */
export function usePaymentProvider(): string | null {
    const { paymentProvider } = usePage<{ paymentProvider?: string | null }>()
        .props;

    return paymentProvider ?? null;
}
