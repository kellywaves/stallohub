export type BusinessStatus =
    | 'pending'
    | 'active'
    | 'suspended'
    | 'paused'
    | 'inactive'
    | 'draft'
    | 'under_review'
    | 'changes_requested'
    | 'rejected';

export type Option = {
    value: string;
    label: string;
};

export type BusinessListItem = {
    id: string;
    name: string;
    slug: string;
    email: string | null;
    city: string | null;
    status: BusinessStatus;
    members_count: number;
    owner: {
        id: string;
        name: string;
        email: string | null;
        phone: string;
        can_be_impersonated: boolean;
    } | null;
    created_at: string;
    invitations: Array<{
        id: string;
        email: string | null;
        phone: string;
        expires_at: string;
    }>;
};

export type BusinessDetails = {
    id: string;
    name: string;
    slug: string;
    type: string | null;
    email: string | null;
    phone: string | null;
    address: string | null;
    city: string | null;
    region: string | null;
    country: string | null;
    currency: string | null;
    status: BusinessStatus;
    status_label: string;
    is_pending: boolean;
    logo_url: string | null;
    cover_url: string | null;
    description: string | null;
    store_url: string;
    created_at: string;
    members: Array<{
        id: string;
        name: string;
        email: string | null;
        phone: string;
    }>;
};

export type BusinessInvitation = {
    id: string;
    name: string | null;
    email: string | null;
    phone: string;
    role: string;
    expires_at: string;
    accepted_at: string | null;
    revoked_at: string | null;
    created_at: string;
    is_pending: boolean;
    inviter: string | null;
};

export type InvitationSummary = {
    business: string;
    role: string;
    phone: string;
    email: string | null;
    name: string | null;
    expires_at: string;
};

export type BusinessSubscription = {
    paid_until: string | null;
    grace_ends_on: string | null;
    is_overdue: boolean;
    is_paused: boolean;
    monthly_fee: string | null;
    currency: string;
    methods: Option[];
    payments: Array<{
        id: string;
        receipt_number: string;
        amount: string;
        currency: string;
        months: number;
        covers_from: string | null;
        covers_until: string | null;
        method: string;
        reference: string | null;
        note: string | null;
        paid_on: string;
        recorder: string | null;
    }>;
};

export type BusinessSmsCredits = {
    balance: number;
    credit_price: string;
    transactions: Array<{
        id: string;
        credits: number;
        balance_after: number;
        reason: string;
        amount_paid: string | null;
        reference: string | null;
        note: string | null;
        created_at: string | null;
        creator: string | null;
    }>;
};
