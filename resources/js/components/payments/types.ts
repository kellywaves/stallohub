export type Option = {
    value: string;
    label: string;
};

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: Array<{ url: string | null; label: string; active: boolean }>;
}

export type PaymentListItem = {
    id: string;
    reference: string;
    amount: string;
    currency: string;
    status: string;
    status_label: string;
    method: string | null;
    requires_refund: boolean;
    refund_status: string | null;
    refund_status_label: string | null;
    refund_outstanding: boolean;
    paid_at: string | null;
    created_at: string;
    order: {
        id: string;
        order_number: number;
        customer: { id: string; name: string; phone: string } | null;
    } | null;
    business?: { id: string; name: string; slug: string };
};

export type PaymentEvent = {
    id: string;
    event: string;
    label: string;
    status: string | null;
    gateway_response: string | null;
    processed: boolean;
    created_at: string;
    payload: Record<string, unknown> | null;
};

export type PaymentDetail = PaymentListItem & {
    provider: string;
    provider_transaction_id: string | null;
    order_total: string | null;
    charge: {
        channel: string | null;
        card: string | null;
        provider: string | null;
        fees: string | null;
        gateway_response: string | null;
        ip_address: string | null;
    };
    refund: {
        reason: string | null;
        requested_by: string | null;
        requested_at: string | null;
        refunded_at: string | null;
        can_refund: boolean;
    };
    metadata: Record<string, unknown> | null;
    timeline: PaymentEvent[];
};
