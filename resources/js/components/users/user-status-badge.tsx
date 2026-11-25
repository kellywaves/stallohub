import type { ComponentProps } from 'react';
import { Badge } from '@/components/ui/badge';
import type { StatusOption, UserStatusValue } from './types';

const variants: Record<
    UserStatusValue,
    ComponentProps<typeof Badge>['variant']
> = {
    pending: 'outline',
    active: 'default',
    suspended: 'outline',
    banned: 'destructive',
    deactivated: 'outline',
    inactive: 'outline',
};

interface UserStatusBadgeProps {
    status: UserStatusValue;
    statuses: StatusOption[];
}

export default function UserStatusBadge({
    status,
    statuses,
}: UserStatusBadgeProps) {
    const label =
        statuses.find((option) => option.value === status)?.label ?? status;

    return <Badge variant={variants[status]}>{label}</Badge>;
}
