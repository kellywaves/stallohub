export type Option = {
    value: string;
    label: string;
};

export type CustomerSummary = {
    id: string;
    name: string;
    phone: string;
    address?: string | null;
    city?: string | null;
    region?: string | null;
    country?: string | null;
    latitude?: number | string | null;
    longitude?: number | string | null;
    mapbox_id?: string | null;
    landmark?: string | null;
};

export type OrderListItem = {
    id: string;
    order_number: number;
    tracking_code: string | null;
    total: string;
    created_at: string;
    customer: { id: string; name: string; phone: string } | null;
    status: string;
    payment_status: string;
    fulfillment_status: string;
    payment_method: string;
    items_count: number;
};

export type OrderableProduct = {
    id: string;
    name: string;
    has_variations: boolean;
    track_stock: boolean;
    cover_url: string | null;
    variations: Array<{
        id: string;
        name: string;
        price: string;
        stock_quantity: number;
    }>;
};

export type PaymentMethodOption = Option;
