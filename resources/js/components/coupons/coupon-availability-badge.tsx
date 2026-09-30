import { Badge } from '@/components/ui/badge';
import type { Coupon } from './types';

export function CouponAvailabilityBadge({
    availability,
}: {
    availability: Coupon['availability'];
}) {
    const variant =
        availability.value === 'active'
            ? 'secondary'
            : availability.value === 'expired' ||
                availability.value === 'used_up'
              ? 'destructive'
              : 'outline';

    return <Badge variant={variant}>{availability.label}</Badge>;
}
