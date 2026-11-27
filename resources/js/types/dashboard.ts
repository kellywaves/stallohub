export type RangeOption = {
    value: string;
    label: string;
};

export type DeltaMetric<T = string> = {
    total: T;
    delta: number | null;
};

export type PlatformOverviewData = {
    businesses: {
        total: number;
        active: number;
        pending: number;
        under_review: number;
        suspended: number;
    };
    users: {
        total: number;
        new: number;
        new_delta: number | null;
    };
    revenue: DeltaMetric<string>;
    orders: DeltaMetric<number>;
};

export type PlatformOnboardingItem = {
    id: string;
    name: string;
    slug: string;
    type: string | null;
    status: string;
    status_label: string;
    submitted_at: string | null;
    creator: {
        id: number;
        name: string;
        email: string | null;
        phone: string;
    } | null;
};

export type PlatformPaymentHealthData = {
    total_attempts: number;
    successful_attempts: number;
    failed_attempts: number;
    abandoned_attempts: number;
    success_rate: number;
    failed_transactions_count: number;
    outstanding_refunds_count: number;
    outstanding_refunds_amount: string;
};

export type RevenueTrendPoint = {
    date: string;
    label: string;
    revenue: number;
    orders: number;
};

export type PlatformTopBusinessItem = {
    id: string;
    name: string;
    slug: string;
    revenue: string;
    orders_count: number;
};

export type BusinessRevenueSummaryData = {
    revenue: DeltaMetric<string>;
    paid_orders: DeltaMetric<number>;
    average_order_value: DeltaMetric<string>;
};

export type OrderPipelineData = {
    status: Record<string, number>;
    payment_status: Record<string, number>;
    fulfillment_status: Record<string, number>;
    active_orders_count: number;
};

export type ActionQueueOrder = {
    id: string;
    order_number: number;
    tracking_code: string | null;
    status: string;
    status_label: string;
    payment_status: string;
    payment_status_label: string;
    fulfillment_status: string;
    fulfillment_status_label: string;
    total: string | null;
    created_at: string | null;
    expires_at: string | null;
    customer: {
        id: string;
        name: string;
        phone: string | null;
    } | null;
};

export type ActionQueueData = {
    to_confirm: ActionQueueOrder[];
    to_fulfill: ActionQueueOrder[];
    expiring_soon: ActionQueueOrder[];
};

export type RecentOrderItem = {
    id: string;
    order_number: number;
    tracking_code: string | null;
    status: string;
    status_label: string;
    payment_status: string;
    payment_status_label: string;
    fulfillment_status: string;
    fulfillment_status_label: string;
    payment_method: string;
    items_count: number;
    total: string | null;
    created_at: string | null;
    customer: {
        id: string;
        name: string;
        phone: string | null;
    } | null;
};

export type LowStockItem = {
    id: string;
    product_id: string;
    product_name: string;
    variation_name: string;
    sku: string | null;
    stock_quantity: number;
    price: string | null;
};

export type TopProductItem = {
    product_id: string;
    product_name: string;
    variation_name: string | null;
    units_sold: number;
    revenue: string | null;
};

export type CouponPerformanceData = {
    redemptions_count: number;
    total_discount: string;
    top_coupons: Array<{
        code: string;
        count: number;
        discount: string;
    }>;
};

export type CustomerMixData = {
    new_customers: number;
    returning_customers: number;
    total_active_customers: number;
    repeat_rate: number;
};

export type TeamActivityItem = {
    user_id: number | null;
    name: string;
    email: string | null;
    orders_count: number;
    paid_orders_count: number;
    revenue: string | null;
};

export type PayoutSummaryData = {
    online_payments_volume: string;
    commission: string;
    held_amount: string;
    disputed_amount: string;
    paid_amount: string;
    failed_count: number;
    successful_payments_count: number;
    outstanding_refunds_count: number;
    outstanding_refunds_amount: string;
    payout_account: string | null;
    payout_bank: string | null;
    payout_method: string | null;
    has_payout_configured: boolean;
};

export type DashboardPageProps = {
    variant: 'platform' | 'business' | 'no_business';
    range: string;
    rangeOptions: RangeOption[];
    currency?: string;
    canViewPayments?: boolean;
    canViewPayouts?: boolean;
    storeUrl?: string | null;
    subscriptionNotice?: SubscriptionNotice | null;

    // Platform
    overview?: PlatformOverviewData;
    onboardingQueue?: PlatformOnboardingItem[];
    paymentHealth?: PlatformPaymentHealthData;
    topBusinesses?: PlatformTopBusinessItem[];

    // Business
    revenueSummary?: BusinessRevenueSummaryData | null;
    pipeline?: OrderPipelineData | null;
    actionQueue?: ActionQueueData | null;
    recentOrders?: RecentOrderItem[] | null;
    lowStock?: LowStockItem[] | null;
    topProducts?: TopProductItem[] | null;
    couponPerformance?: CouponPerformanceData | null;
    customerMix?: CustomerMixData | null;
    teamActivity?: TeamActivityItem[] | null;
    payoutSummary?: PayoutSummaryData | null;

    // Deferred timeseries
    revenueTrend?: RevenueTrendPoint[];
};

export type SubscriptionNotice = {
    is_paused: boolean;
    due_on: string;
    pauses_on: string | null;
};
