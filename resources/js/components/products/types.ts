export type Option = {
    value: string;
    label: string;
};

export type ProductListItem = {
    id: string;
    name: string;
    slug: string;
    price: string;
    compare_at_price: string | null;
    status: boolean;
    track_stock: boolean;
    has_variations: boolean;
    category: string;
    cover_url: string | null;
    stock_total: number;
    variations_count: number;
};

export type ProductVariation = {
    id: string;
    name: string;
    sku: string | null;
    price: string | null;
    cost_price: string | null;
    stock_quantity: number;
    status: boolean;
    has_history: boolean;
};

export type ProductImage = {
    id: string;
    url: string;
};

export type ProductDetails = {
    id: string;
    category_id: string;
    name: string;
    slug: string;
    description: string | null;
    price: string;
    compare_at_price: string | null;
    cost_price: string | null;
    has_variations: boolean;
    track_stock: boolean;
    status: boolean;
    variations: ProductVariation[];
    images: ProductImage[];
};

export type StockHistoryEntry = {
    id: string;
    type: string;
    quantity: number;
    variation: string;
    notes: string | null;
    by: string | null;
    created_at: string;
};
