export type Shop = {
    slug: string;
    name: string;
    type: string | null;
    type_label: string | null;
    description: string | null;
    city: string | null;
    latitude: number;
    longitude: number;
    logo_url: string | null;
    cover_url: string | null;
    store_url: string;
};

export type MapBounds = {
    west: number;
    south: number;
    east: number;
    north: number;
};

export function isWithinBounds(shop: Shop, bounds: MapBounds): boolean {
    return (
        shop.latitude >= bounds.south &&
        shop.latitude <= bounds.north &&
        shop.longitude >= bounds.west &&
        shop.longitude <= bounds.east
    );
}

export type ShopTypeOption = { value: string; label: string };
