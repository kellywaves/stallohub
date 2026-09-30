import { Form } from "@inertiajs/react";
import { PackagePlus } from "lucide-react";
import { useState } from "react";
import InputError from "@/components/input-error";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
    NativeSelect,
    NativeSelectOption,
} from "@/components/ui/native-select";
import { Spinner } from "@/components/ui/spinner";
import { Textarea } from "@/components/ui/textarea";
import { store as storeStock } from "@/routes/products/stock";
import type { Option, ProductVariation } from "./types";

interface StockAdjustmentDialogProps {
    productId: string;
    variations: ProductVariation[];
    stockTypes: Option[];
}

export default function StockAdjustmentDialog({
    productId,
    variations,
    stockTypes,
}: StockAdjustmentDialogProps) {
    const [open, setOpen] = useState(false);
    const [type, setType] = useState(stockTypes[0]?.value ?? "purchase");

    return (
        <Dialog open={open} onOpenChange={setOpen}>
            <DialogTrigger asChild>
                <Button
                    type="button"
                    variant="outline"
                    className="justify-self-start"
                >
                    <PackagePlus className="mr-2 size-4" />
                    Record stock movement
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Record stock movement</DialogTitle>
                    <DialogDescription>
                        Every change is kept in the stock history.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...storeStock.form(productId)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    resetOnSuccess
                    disableWhileProcessing
                    className="grid gap-4"
                >
                    {({ errors, processing }) => (
                        <>
                            {variations.length > 1 ? (
                                <div className="grid gap-2">
                                    <Label htmlFor="stock_variation">
                                        Option
                                    </Label>
                                    <NativeSelect
                                        id="stock_variation"
                                        name="product_variation_id"
                                        className="w-full"
                                    >
                                        {variations.map((variation) => (
                                            <NativeSelectOption
                                                key={variation.id}
                                                value={variation.id}
                                            >
                                                {variation.name} (
                                                {variation.stock_quantity} in
                                                stock)
                                            </NativeSelectOption>
                                        ))}
                                    </NativeSelect>
                                    <InputError
                                        message={errors.product_variation_id}
                                    />
                                </div>
                            ) : (
                                <input
                                    type="hidden"
                                    name="product_variation_id"
                                    value={variations[0]?.id}
                                />
                            )}

                            <div className="grid grid-cols-2 gap-4">
                                <div className="grid gap-2">
                                    <Label htmlFor="stock_type">Type</Label>
                                    <NativeSelect
                                        id="stock_type"
                                        name="type"
                                        className="w-full"
                                        value={type}
                                        onChange={(event) =>
                                            setType(event.target.value)
                                        }
                                    >
                                        {stockTypes.map((option) => (
                                            <NativeSelectOption
                                                key={option.value}
                                                value={option.value}
                                            >
                                                {option.label}
                                            </NativeSelectOption>
                                        ))}
                                    </NativeSelect>
                                    <InputError message={errors.type} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="stock_quantity">
                                        Quantity
                                    </Label>
                                    <Input
                                        id="stock_quantity"
                                        name="quantity"
                                        type="number"
                                        min={1}
                                        required
                                    />
                                    <InputError message={errors.quantity} />
                                </div>
                            </div>

                            {type === "adjustment" && (
                                <div className="grid gap-2">
                                    <Label htmlFor="stock_direction">
                                        Direction
                                    </Label>
                                    <NativeSelect
                                        id="stock_direction"
                                        name="direction"
                                        className="w-full"
                                    >
                                        <NativeSelectOption value="add">
                                            Add to stock (found, recount up)
                                        </NativeSelectOption>
                                        <NativeSelectOption value="remove">
                                            Remove from stock (damaged, lost)
                                        </NativeSelectOption>
                                    </NativeSelect>
                                    <InputError message={errors.direction} />
                                </div>
                            )}

                            <div className="grid gap-2">
                                <Label htmlFor="stock_notes">
                                    Notes
                                    {type !== "adjustment" && (
                                        <span className="font-normal text-muted-foreground">
                                            {" "}
                                            (optional)
                                        </span>
                                    )}
                                </Label>
                                <Textarea
                                    id="stock_notes"
                                    name="notes"
                                    rows={2}
                                />
                                <InputError message={errors.notes} />
                            </div>

                            <DialogFooter>
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    Save
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
