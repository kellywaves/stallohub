import type {
    FormatMoney,
    Product,
    Variation,
} from '@/components/storefront/types';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';

export default function VariationSheet({
    product,
    money,
    onClose,
    onChoose,
}: {
    product: Product | null;
    money: FormatMoney;
    onClose: () => void;
    onChoose: (variation: Variation) => void;
}) {
    return (
        <Sheet
            open={product !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <SheetContent
                side="bottom"
                className="max-h-[80svh] overflow-y-auto"
            >
                {product && (
                    <div className="mx-auto w-full max-w-lg">
                        <SheetHeader>
                            <SheetTitle>{product.name}</SheetTitle>
                            <SheetDescription>
                                {product.description ?? 'Choose an option.'}
                            </SheetDescription>
                        </SheetHeader>
                        <ul className="grid gap-2 px-4 pb-6">
                            {product.variations.map((variation) => (
                                <li key={variation.id}>
                                    <button
                                        type="button"
                                        disabled={!variation.in_stock}
                                        onClick={() => onChoose(variation)}
                                        className="flex w-full items-center justify-between rounded-lg border p-3 text-left text-sm hover:bg-muted disabled:opacity-50"
                                    >
                                        <span className="font-medium">
                                            {variation.name}
                                        </span>
                                        <span>
                                            {variation.in_stock
                                                ? money(variation.price)
                                                : 'Sold out'}
                                        </span>
                                    </button>
                                </li>
                            ))}
                        </ul>
                    </div>
                )}
            </SheetContent>
        </Sheet>
    );
}
