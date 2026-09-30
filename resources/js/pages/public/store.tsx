import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';
import CartBar from '@/components/storefront/cart-bar';
import CartSheet from '@/components/storefront/cart-sheet';
import CheckoutSheet from '@/components/storefront/checkout-sheet';
import ProductCard from '@/components/storefront/product-card';
import ProductFilters from '@/components/storefront/product-filters';
import StoreHeader from '@/components/storefront/store-header';
import type {
    Business,
    Category,
    Product,
} from '@/components/storefront/types';
import { useCart } from '@/components/storefront/use-cart';
import VariationSheet from '@/components/storefront/variation-sheet';
import { formatMoney } from '@/lib/money';
import { index as shopsIndex } from '@/routes/shops';

interface Props {
    business: Business;
    categories: Category[];
    products: Product[];
}

export default function Storefront({ business, categories, products }: Props) {
    const money = (amount: string | number) =>
        formatMoney(amount, business.currency);
    const cart = useCart(business.slug, products);
    const [query, setQuery] = useState('');
    const [categoryId, setCategoryId] = useState<string | null>(null);
    const [choosing, setChoosing] = useState<Product | null>(null);
    const [cartOpen, setCartOpen] = useState(false);
    const [checkingOut, setCheckingOut] = useState(false);

    const visible = products.filter(
        (product) =>
            (categoryId === null || product.category_id === categoryId) &&
            product.name.toLowerCase().includes(query.trim().toLowerCase()),
    );

    const addProduct = (product: Product) => {
        if (product.has_variations) {
            setChoosing(product);

            return;
        }

        cart.add(product.variations[0].id);
    };

    return (
        <>
            <Head title={business.name} />

            <div className="min-h-svh bg-muted/40 pb-28">
                <div className="mx-auto flex max-w-3xl flex-col gap-5 px-4 py-6">
                    <StoreHeader business={business} />

                    <ProductFilters
                        query={query}
                        onQueryChange={setQuery}
                        categories={categories}
                        categoryId={categoryId}
                        onCategoryChange={setCategoryId}
                    />

                    {visible.length === 0 ? (
                        <p className="border bg-background p-8 text-center text-sm text-muted-foreground">
                            {products.length === 0
                                ? 'This shop has no products yet. Check back soon.'
                                : 'No products match your search.'}
                        </p>
                    ) : (
                        <ul className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            {visible.map((product) => (
                                <ProductCard
                                    key={product.id}
                                    product={product}
                                    money={money}
                                    onAdd={() => addProduct(product)}
                                />
                            ))}
                        </ul>
                    )}

                    <Link
                        href={shopsIndex.url()}
                        className="text-center text-sm font-medium text-primary underline-offset-4 hover:underline"
                    >
                        Discover more shops near you
                    </Link>
                </div>
            </div>

            <CartBar
                itemCount={cart.itemCount}
                subtotal={cart.subtotal}
                money={money}
                onOpen={() => setCartOpen(true)}
            />

            <VariationSheet
                product={choosing}
                money={money}
                onClose={() => setChoosing(null)}
                onChoose={(variation) => {
                    cart.add(variation.id);
                    setChoosing(null);
                }}
            />

            <CartSheet
                open={cartOpen}
                onOpenChange={setCartOpen}
                entries={cart.entries}
                subtotal={cart.subtotal}
                money={money}
                onQuantity={cart.setQuantity}
                onCheckout={() => {
                    setCartOpen(false);
                    setCheckingOut(true);
                }}
            />

            <CheckoutSheet
                open={checkingOut}
                onOpenChange={setCheckingOut}
                business={business}
                entries={cart.entries}
                subtotal={cart.subtotal}
                money={money}
                onPlaced={cart.clear}
            />
        </>
    );
}
