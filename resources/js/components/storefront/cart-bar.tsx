import { ShoppingCart } from 'lucide-react';
import type { FormatMoney } from '@/components/storefront/types';
import { Button } from '@/components/ui/button';

export default function CartBar({
    itemCount,
    subtotal,
    money,
    onOpen,
}: {
    itemCount: number;
    subtotal: number;
    money: FormatMoney;
    onOpen: () => void;
}) {
    if (itemCount === 0) {
        return null;
    }

    return (
        <div className="fixed inset-x-0 bottom-0 border-t bg-background/95 p-4 backdrop-blur">
            <div className="mx-auto max-w-3xl">
                <Button
                    size="lg"
                    className="w-full justify-between"
                    onClick={onOpen}
                >
                    <span className="flex items-center gap-2">
                        <ShoppingCart className="size-4" />
                        View cart · {itemCount}{' '}
                        {itemCount === 1 ? 'item' : 'items'}
                    </span>
                    <span>{money(subtotal)}</span>
                </Button>
            </div>
        </div>
    );
}
