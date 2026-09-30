import type { Coupon } from './types';

/**
 * When a coupon can be used, e.g. "1/10/2026 – 31/10/2026" or "No end date".
 */
export function validity(
    coupon: Pick<Coupon, 'starts_at' | 'expires_at'>,
): string {
    const format = (iso: string) => new Date(iso).toLocaleDateString();

    if (coupon.starts_at && coupon.expires_at) {
        return `${format(coupon.starts_at)} – ${format(coupon.expires_at)}`;
    }

    if (coupon.expires_at) {
        return `Until ${format(coupon.expires_at)}`;
    }

    if (coupon.starts_at) {
        return `From ${format(coupon.starts_at)}`;
    }

    return 'No end date';
}
