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
