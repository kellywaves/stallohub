import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import AddressPicker, {
    addressFromRecord,
    emptyAddress,
    keepOpenForAddressSuggestions,
} from '@/components/address-picker';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { store, update } from '@/routes/customers';
import type { Customer } from './types';

const fields: Array<{
    name: keyof Customer;
    label: string;
    type?: string;
    optional?: boolean;
    placeholder?: string;
}> = [
    { name: 'name', label: 'Name', placeholder: 'Ama Mensah' },
    { name: 'phone', label: 'Phone', type: 'tel', placeholder: '024 123 4567' },
    { name: 'email', label: 'Email', type: 'email', optional: true },
    {
        name: 'landmark',
        label: 'Landmark',
        optional: true,
        placeholder: 'Near the Total filling station',
    },
];

interface CustomerFormDialogProps {
    customer?: Customer;
    children: ReactNode;
}

export default function CustomerFormDialog({
    customer,
    children,
}: CustomerFormDialogProps) {
    const [open, setOpen] = useState(false);
    const [location, setLocation] = useState(() => addressFromRecord(customer));
    const isEditing = customer !== undefined;
    const [receivesPromotions, setReceivesPromotions] = useState(
        customer?.receives_promotions ?? true,
    );

    const changeOpen = (isOpen: boolean) => {
        if (isOpen) {
            setLocation(addressFromRecord(customer));
        }

        setOpen(isOpen);
    };

    return (
        <Dialog open={open} onOpenChange={changeOpen}>
            <DialogTrigger asChild>{children}</DialogTrigger>
            <DialogContent
                className="max-h-[90vh] overflow-y-auto sm:max-w-2xl"
                onInteractOutside={keepOpenForAddressSuggestions}
            >
                <DialogHeader>
                    <DialogTitle>
                        {isEditing ? 'Edit customer' : 'New customer'}
                    </DialogTitle>
                    <DialogDescription>
                        Customers are recognised by phone number.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...(isEditing ? update.form(customer.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => {
                        setOpen(false);

                        if (!isEditing) {
                            setLocation(emptyAddress);
                        }
                    }}
                    resetOnSuccess={!isEditing}
                    disableWhileProcessing
                    className="grid gap-4 sm:grid-cols-2"
                >
                    {({ errors, processing }) => (
                        <>
                            {fields.map((field) => (
                                <div key={field.name} className="grid gap-2">
                                    <Label htmlFor={`customer-${field.name}`}>
                                        {field.label}
                                        {field.optional && (
                                            <span className="font-normal text-muted-foreground">
                                                {' '}
                                                (optional)
                                            </span>
                                        )}
                                    </Label>
                                    <Input
                                        id={`customer-${field.name}`}
                                        name={field.name}
                                        type={field.type ?? 'text'}
                                        required={!field.optional}
                                        placeholder={field.placeholder}
                                        defaultValue={
                                            (customer?.[field.name] as
                                                | string
                                                | null) ?? ''
                                        }
                                    />
                                    <InputError message={errors[field.name]} />
                                </div>
                            ))}

                            <AddressPicker
                                className="sm:col-span-2"
                                label="Address (optional)"
                                value={location}
                                onChange={setLocation}
                                errors={errors}
                                withHiddenInputs
                            />

                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="customer-notes">
                                    Notes{' '}
                                    <span className="font-normal text-muted-foreground">
                                        (optional)
                                    </span>
                                </Label>
                                <Textarea
                                    id="customer-notes"
                                    name="notes"
                                    rows={2}
                                    defaultValue={customer?.notes ?? ''}
                                />
                                <InputError message={errors.notes} />
                            </div>

                            {isEditing && (
                                <div className="flex items-center gap-2 sm:col-span-2">
                                    <input
                                        type="hidden"
                                        name="receives_promotions"
                                        value={receivesPromotions ? '1' : '0'}
                                    />
                                    <Switch
                                        id="customer-receives-promotions"
                                        checked={receivesPromotions}
                                        onCheckedChange={setReceivesPromotions}
                                    />
                                    <Label htmlFor="customer-receives-promotions">
                                        Gets promotional texts
                                    </Label>
                                </div>
                            )}

                            <DialogFooter className="sm:col-span-2">
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {isEditing
                                        ? 'Save changes'
                                        : 'Create customer'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
