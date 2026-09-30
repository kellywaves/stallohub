export interface Category {
    id: string;
    name: string;
    slug: string;
    description: string | null;
    status: boolean;
    sort_order: number;
    created_at: string;
    image_url: string | null;
    thumb_url: string | null;
}
