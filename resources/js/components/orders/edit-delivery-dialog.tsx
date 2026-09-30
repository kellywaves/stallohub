import { Form } from "@inertiajs/react";
import { Pencil } from "lucide-react";
import { useState } from "react";
import AddressPicker, {
    addressFromRecord,
    keepOpenForAddressSuggestions,
} from "@/components/address-picker";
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
import { Spinner } from "@/components/ui/spinner";
import { Textarea } from "@/components/ui/textarea";
import { update } from "@/routes/orders";

type Delivery = {
    delivery_address: string | null;
    delivery_city: string | null;
    delivery_region: string | null;
    delivery_country: string | null;
    delivery_latitude: number | string | null;
    delivery_longitude: number | string | null;
    delivery_mapbox_id: string | null;
    delivery_landmark: string | null;
    notes: string | null;
};

export default function EditDeliveryDialog({
    orderId,
    delivery,
}: {
    orderId: string;
    delivery: Delivery;
}) {
    const [open, setOpen] = useState(false);
    const [location, setLocation] = useState(() =>
        addressFromRecord(delivery, "delivery_"),
    );

    const changeOpen = (isOpen: boolean) => {
        if (isOpen) {
            setLocation(addressFromRecord(delivery, "delivery_"));
        }

        setOpen(isOpen);
    };

    return (
        <Dialog open={open} onOpenChange={changeOpen}>
            <DialogTrigger asChild>
                <Button
                    variant="ghost"
                    size="icon-xs"
                    title="Edit delivery details"
                >
                    <Pencil className="size-4" />
                </Button>
            </DialogTrigger>
            <DialogContent
                className="max-h-[90vh] overflow-y-auto sm:max-w-2xl"
                onInteractOutside={keepOpenForAddressSuggestions}
            >
                <DialogHeader>
                    <DialogTitle>Delivery details</DialogTitle>
                    <DialogDescription>
                        Items and prices can't change once an order is placed.
                    </DialogDescription>
                </DialogHeader>
                <Form
                    {...update.form(orderId)}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    disableWhileProcessing
                    className="grid gap-4 sm:grid-cols-2"
                >
                    {({ errors, processing }) => (
                        <>
                            <AddressPicker
                                className="sm:col-span-2"
                                value={location}
                                onChange={setLocation}
                                errors={errors}
                                prefix="delivery_"
                                withHiddenInputs
                            />
                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="edit-delivery_landmark">
                                    Landmark
                                </Label>
                                <Input
                                    id="edit-delivery_landmark"
                                    name="delivery_landmark"
                                    defaultValue={
                                        delivery.delivery_landmark ?? ""
                                    }
                                />
                                <InputError
                                    message={errors.delivery_landmark}
                                />
                            </div>
                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="edit-notes">Notes</Label>
                                <Textarea
                                    id="edit-notes"
                                    name="notes"
                                    rows={2}
                                    defaultValue={delivery.notes ?? ""}
                                />
                                <InputError message={errors.notes} />
                            </div>
                            <DialogFooter className="sm:col-span-2">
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
