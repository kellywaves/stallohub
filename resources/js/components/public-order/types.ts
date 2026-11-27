export type PublicOrder = {
    token: string;
    order_number: number;
    tracking_code: string | null;
    status: string;
    payment_status: string;
    fulfillment_status: string;
    subtotal: string;
    discount: string;
    coupon_discount: string;
    coupon_code: string | null;
    accepts_coupons: boolean;
    tax: string;
    total: string;
    currency: string;
    payment_method: string;
    expires_at: string | null;
    created_at: string | null;
    customer_name: string | null;
    delivery: {
        delivery_address: string | null;
        delivery_city: string | null;
        delivery_region: string | null;
        delivery_country: string | null;
        delivery_latitude: number | string | null;
        delivery_longitude: number | string | null;
        delivery_mapbox_id: string | null;
        delivery_landmark: string | null;
    };
    accepts_delivery_changes: boolean;
    can_pay_online: boolean;
    items: Array<{
        id: string;
        product_name: string;
        variation_name: string | null;
        quantity: number;
        unit_price: string;
        total: string;
    }>;
};

export type OrderBusiness = {
    name: string;
    logo_url: string | null;
    store_url: string | null;
    whatsapp_url: string | null;
};

export type FormatMoney = (amount: string) => string;

/** Whether the customer can confirm a delivered online-paid order arrived, or report that it did not. */
export type OrderReceipt = {
    can_confirm: boolean;
    can_report: boolean;
    state: 'waiting' | 'confirmed' | 'reported' | 'closed';
    report_until: string | null;
    /** The code from the delivery text message, present only when the page was opened from that link. */
    code: string | null;
};
