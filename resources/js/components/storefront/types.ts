export type Variation = {
    id: string;
    name: string;
    price: string;
    in_stock: boolean;
};

export type Product = {
    id: string;
    category_id: string | null;
    name: string;
    description: string | null;
    price: string;
    compare_at_price: string | null;
    has_variations: boolean;
    cover_url: string | null;
    in_stock: boolean;
    variations: Variation[];
};

export type Business = {
    name: string;
    slug: string;
    description: string | null;
    city: string | null;
    phone: string | null;
    currency: string;
    logo_url: string | null;
    cover_url: string | null;
    accepts_online_payments: boolean;
};

export type Category = { id: string; name: string };

export type CartLine = { variationId: string; quantity: number };

export type CartEntry = CartLine & { product: Product; variation: Variation };

export type FormatMoney = (amount: string | number) => string;

export const MAX_QUANTITY = 99;
