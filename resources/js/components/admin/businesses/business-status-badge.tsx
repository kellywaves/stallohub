import { Badge } from '@/components/ui/badge';
import type { BusinessStatus } from './types';

const labels: Record<BusinessStatus, string> = {
    pending: 'Pending',
    active: 'Active',
    suspended: 'Suspended',
    paused: 'Paused (fee overdue)',
    inactive: 'Inactive',
    draft: 'Draft',
    under_review: 'Under review',
    changes_requested: 'Changes requested',
    rejected: 'Rejected',
};

export default function BusinessStatusBadge({
    status,
}: {
    status: BusinessStatus;
}) {
    if (status === 'active') {
        return <Badge variant="secondary">{labels[status]}</Badge>;
    }

    if (status === 'under_review') {
        return <Badge>{labels[status]}</Badge>;
    }

    if (
        status === 'suspended' ||
        status === 'paused' ||
        status === 'rejected'
    ) {
        return <Badge variant="destructive">{labels[status]}</Badge>;
    }

    return <Badge variant="outline">{labels[status]}</Badge>;
}
