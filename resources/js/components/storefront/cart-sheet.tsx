import CartLines from '@/components/storefront/cart-lines';
import type { CartEntry, FormatMoney } from '@/components/storefront/types';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetFooter,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';

export default function CartSheet({
    open,
    onOpenChange,
    entries,
    subtotal,
    money,
    onQuantity,
    onCheckout,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    entries: CartEntry[];
    subtotal: number;
    money: FormatMoney;
    onQuantity: (variationId: string, quantity: number) => void;
    onCheckout: () => void;
}) {
    return (
        <Sheet open={open} onOpenChange={onOpenChange}>
            <SheetContent
                side="bottom"
                className="max-h-[90svh] overflow-y-auto"
            >
                <div className="mx-auto w-full max-w-lg">
                    <SheetHeader>
                        <SheetTitle>Your cart</SheetTitle>
                        <SheetDescription>
                            Delivery is paid to the rider when your order
                            arrives.
                        </SheetDescription>
                    </SheetHeader>
                    <CartLines
                        entries={entries}
                        money={money}
                        onQuantity={onQuantity}
                    />
                    <SheetFooter>
                        <div className="flex justify-between text-base font-semibold">
                            <span>Subtotal</span>
                            <span>{money(subtotal)}</span>
                        </div>
                        <Button
                            size="lg"
                            disabled={entries.length === 0}
                            onClick={onCheckout}
                        >
                            Checkout
                        </Button>
                    </SheetFooter>
                </div>
            </SheetContent>
        </Sheet>
    );
}
