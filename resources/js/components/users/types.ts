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
    roles: UserRole[];
    business_roles?: BusinessRole[];
}
