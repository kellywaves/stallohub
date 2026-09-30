export type Option = {
    value: string;
    label: string;
};

export type Coupon = {
    id: string;
    code: string;
    type: 'percentage' | 'fixed';
    value: string;
    minimum_order_amount: string | null;
    maximum_discount: string | null;
    usage_limit: number | null;
    usage_limit_per_customer: number | null;
    starts_at: string | null;
    expires_at: string | null;
    status: 'active' | 'inactive';
    is_active: boolean;
    summary: string;
    active_uses: number;
    availability: { value: string; label: string };
    created_at: string;
};
