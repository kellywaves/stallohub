export interface Customer {
    id: string;
    name: string;
    phone: string;
    email: string | null;
    address: string | null;
    city: string | null;
    region: string | null;
    landmark: string | null;
    notes: string | null;
    created_at: string;
    orders_count?: number;
}
