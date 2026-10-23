import { ShoppingCart } from 'lucide-react';
import { useState } from 'react';
import ProductCard from '@/components/storefront/product-card';
import StoreHeader from '@/components/storefront/store-header';
import type { Business, Product } from '@/components/storefront/types';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';

/**
 * Sample images live in public/images/store-preview. Replace a file there (or point a path
 * at a new one) to change what the landing page shows.
 */
const images = {
    cover: 'https://img.magnific.com/free-photo/amazed-young-woman-shopaholic-holding-colorful-shopping-bags-look-amused-shop-buying-thi_1258-119761.jpg?semt=ais_hybrid&w=740&q=80',
    // cover: '/images/store-preview/cover.svg',
    logo: 'https://img.magnific.com/free-vector/hand-drawn-shop-local-logo-design_23-2149575766.jpg?semt=ais_hybrid&w=740&q=80',
    kenteShirt: 'https://m.media-amazon.com/images/I/B1pppR4gVKL._CLa%7C2140%2C2000%7C81vHZJz6VPL.png%7C0%2C0%2C2140%2C2000%2B0.0%2C0.0%2C2140.0%2C2000.0_AC_UY1000_.png',
    batikDress: 'https://thumbs.dreamstime.com/b/close-up-traditional-javanese-batik-cloths-sale-travel-photography-fashion-store-semarang-central-java-indonesia-452402678.jpg',
    toteBag: 'https://threesixtyfivecollective.com/cdn/shop/files/b681d3d418a27877ba962a499d7a8348c3255473a43cbd980d5852592ea62c04.webp?v=1779542158&width=1154',
};

const sampleBusiness: Business = {
    name: 'Kofi Threads',
    slug: 'kofi-threads',
    description: 'Handmade kente and everyday wear, delivered across Accra.',
    city: 'Accra',
    phone: null,
    currency: 'GHS',
    logo_url: images.logo,
    cover_url: images.cover,
    accepts_online_payments: true,
};

function sampleProduct(
    id: string,
    name: string,
    price: string,
    coverUrl: string,
    compareAtPrice: string | null = null,
): Product {
    return {
        id,
        category_id: null,
        name,
        description: null,
        price,
        compare_at_price: compareAtPrice,
        has_variations: false,
        cover_url: coverUrl,
        in_stock: true,
        variations: [{ id, name: 'Default', price, in_stock: true }],
    };
}

const sampleProducts: Product[] = [
    sampleProduct('kente-shirt', 'Kente shirt', '150', images.kenteShirt),
    sampleProduct(
        'batik-dress',
        'Batik dress',
        '220',
        images.batikDress,
        '260',
    ),
    sampleProduct('tote-bag', 'Woven tote bag', '95', images.toteBag),
];

/**
 * A miniature, working copy of a public store for the landing page. It reuses the real
 * storefront components so it always looks like the shops customers will actually see.
 */
export default function StorePreview() {
    const money = (amount: string | number) =>
        formatMoney(amount, sampleBusiness.currency);
    const [cart, setCart] = useState<string[]>(['kente-shirt', 'tote-bag']);
    const subtotal = cart.reduce(
        (total, id) =>
            total +
            Number(sampleProducts.find((product) => product.id === id)?.price),
        0,
    );

    return (
        <div
            className="grid gap-3 border bg-muted/40 p-3 shadow-sm sm:p-4"
            aria-label="Example store"
        >
            <StoreHeader business={sampleBusiness} />

            <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                {sampleProducts.map((product, index) => (
                    <ProductCard
                        key={product.id}
                        product={product}
                        money={money}
                        onAdd={() => setCart((items) => [...items, product.id])}
                        // Keep the hero compact on phones: show two products there.
                        className={index === 2 ? 'max-sm:hidden' : undefined}
                    />
                ))}
            </ul>

            <Button
                size="lg"
                className="w-full justify-between"
                onClick={() => setCart([])}
            >
                <span className="flex items-center gap-2">
                    <ShoppingCart className="size-4" />
                    View cart · {cart.length}{' '}
                    {cart.length === 1 ? 'item' : 'items'}
                </span>
                <span>{money(subtotal)}</span>
            </Button>
        </div>
    );
}
