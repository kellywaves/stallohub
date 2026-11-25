export interface UserRole {
    id: string;
    name: string;
    guard_name: string;
    created_at: string;
    updated_at: string;
}

export interface BusinessRole {
    role: string;
    business: string;
}

export type UserStatusValue =
    | 'pending'
    | 'active'
    | 'suspended'
    | 'banned'
    | 'deactivated'
    | 'inactive';

export interface StatusOption {
    value: UserStatusValue;
    label: string;
}

export interface StatusChange {
    to_status: UserStatusValue;
    reason: string | null;
    changed_by: string | null;
    created_at: string;
}

export interface User {
    id: string;
    name: string;
    email: string | null;
    phone: string;
    avatar: string | null;
    email_verified_at: string | null;
    phone_verified_at: string | null;
    created_at: string;
    updated_at: string;
    status: UserStatusValue;
    roles: UserRole[];
    business_roles?: BusinessRole[];
    can_be_impersonated?: boolean;
    can: {
        update: boolean;
        delete: boolean;
        changeStatusTo: UserStatusValue[];
    };
    latest_status_change: StatusChange | null;
}
