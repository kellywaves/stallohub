export interface Customer {
    id: string;
    name: string;
    phone: string;
    email: string | null;
    address: string | null;
    city: string | null;
    region: string | null;
    country: string | null;
    latitude: number | string | null;
    longitude: number | string | null;
    mapbox_id: string | null;
    landmark: string | null;
    notes: string | null;
    created_at: string;
    orders_count?: number;
    receives_promotions?: boolean;
}
