import { Form } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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
import { Label } from '@/components/ui/label';
import {
    NativeSelect,
    NativeSelectOption,
} from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { Switch } from '@/components/ui/switch';
import { cn } from '@/lib/utils';
import { store, update } from '@/routes/coupons';
import type { Coupon, Option } from './types';

/**
 * `datetime-local` works in the browser's time zone; the server stores UTC. The visible input is
 * converted to an ISO string with offset before it is sent.
 */
const toLocalInput = (iso: string | null) => {
    if (!iso) {
        return '';
    }

    const date = new Date(iso);

    return new Date(date.getTime() - date.getTimezoneOffset() * 60_000)
        .toISOString()
        .slice(0, 16);
};

const toIso = (local: string) => (local ? new Date(local).toISOString() : '');

interface Props {
    coupon?: Coupon;
    typeOptions: Option[];
    children: ReactNode;
}

export default function CouponFormDialog({
    coupon,
    typeOptions,
    children,
}: Props) {
    const [open, setOpen] = useState(false);
    const [type, setType] = useState(coupon?.type ?? 'percentage');
    const [isActive, setIsActive] = useState(coupon?.is_active ?? true);
    const [oncePerCustomer, setOncePerCustomer] = useState(
        coupon?.usage_limit_per_customer === 1,
    );
    const [startsAt, setStartsAt] = useState(
        toLocalInput(coupon?.starts_at ?? null),
    );
    const [expiresAt, setExpiresAt] = useState(
        toLocalInput(coupon?.expires_at ?? null),
    );
    const isEditing = coupon !== undefined;

    const changeOpen = (nextOpen: boolean) => {
        if (nextOpen) {
            setType(coupon?.type ?? 'percentage');
            setIsActive(coupon?.is_active ?? true);
            setOncePerCustomer(coupon?.usage_limit_per_customer === 1);
            setStartsAt(toLocalInput(coupon?.starts_at ?? null));
            setExpiresAt(toLocalInput(coupon?.expires_at ?? null));
        }

        setOpen(nextOpen);
    };

    return (
        <Dialog open={open} onOpenChange={changeOpen}>
            <DialogTrigger asChild>{children}</DialogTrigger>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>
                        {isEditing ? `Edit ${coupon.code}` : 'New coupon'}
                    </DialogTitle>
                    <DialogDescription>
                        {isEditing && coupon.active_uses > 0
                            ? 'Changes apply to new uses. Orders that already have this coupon keep their discount until their items change.'
                            : 'Customers or staff enter the code to take money off an order.'}
                    </DialogDescription>
                </DialogHeader>

                <Form
                    {...(isEditing ? update.form(coupon.id) : store.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => setOpen(false)}
                    resetOnSuccess={!isEditing}
                    disableWhileProcessing
                    className="grid gap-4 sm:grid-cols-2"
                >
                    {({ errors, processing }) => (
                        <>
                            <Field
                                label="Code"
                                htmlFor="code"
                                error={errors.code}
                                className="sm:col-span-2"
                            >
                                <Input
                                    id="code"
                                    name="code"
                                    defaultValue={coupon?.code}
                                    placeholder="WELCOME10"
                                    className="font-mono uppercase"
                                    required
                                />
                            </Field>

                            <Field
                                label="Type"
                                htmlFor="type"
                                error={errors.type}
                            >
                                <NativeSelect
                                    id="type"
                                    name="type"
                                    value={type}
                                    onChange={(event) =>
                                        setType(
                                            event.target
                                                .value as Coupon['type'],
                                        )
                                    }
                                    className="w-full"
                                >
                                    {typeOptions.map((option) => (
                                        <NativeSelectOption
                                            key={option.value}
                                            value={option.value}
                                        >
                                            {option.label}
                                        </NativeSelectOption>
                                    ))}
                                </NativeSelect>
                            </Field>

                            <Field
                                label={
                                    type === 'percentage'
                                        ? 'Percent off'
                                        : 'Amount off'
                                }
                                htmlFor="value"
                                error={errors.value}
                            >
                                <Input
                                    id="value"
                                    name="value"
                                    type="number"
                                    step="0.01"
                                    min="0.01"
                                    max={
                                        type === 'percentage' ? 100 : undefined
                                    }
                                    defaultValue={coupon?.value}
                                    required
                                />
                            </Field>

                            <Field
                                label="Minimum order"
                                htmlFor="minimum_order_amount"
                                error={errors.minimum_order_amount}
                                optional
                            >
                                <Input
                                    id="minimum_order_amount"
                                    name="minimum_order_amount"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    defaultValue={
                                        coupon?.minimum_order_amount ?? ''
                                    }
                                />
                            </Field>

                            {type === 'percentage' && (
                                <Field
                                    label="Maximum discount"
                                    htmlFor="maximum_discount"
                                    error={errors.maximum_discount}
                                    optional
                                >
                                    <Input
                                        id="maximum_discount"
                                        name="maximum_discount"
                                        type="number"
                                        step="0.01"
                                        min="0.01"
                                        defaultValue={
                                            coupon?.maximum_discount ?? ''
                                        }
                                    />
                                </Field>
                            )}

                            <Field
                                label="Total uses"
                                htmlFor="usage_limit"
                                error={errors.usage_limit}
                                optional
                            >
                                <Input
                                    id="usage_limit"
                                    name="usage_limit"
                                    type="number"
                                    min="1"
                                    placeholder="Unlimited"
                                    defaultValue={coupon?.usage_limit ?? ''}
                                />
                            </Field>

                            <div className="flex items-center gap-2 self-end pb-2">
                                <Checkbox
                                    id="once_per_customer"
                                    checked={oncePerCustomer}
                                    onCheckedChange={(checked) =>
                                        setOncePerCustomer(checked === true)
                                    }
                                />
                                <Label htmlFor="once_per_customer">
                                    Once per customer
                                </Label>
                                <input
                                    type="hidden"
                                    name="usage_limit_per_customer"
                                    value={oncePerCustomer ? '1' : ''}
                                />
                            </div>

                            <Field
                                label="Starts"
                                htmlFor="starts_at_local"
                                error={errors.starts_at}
                                optional
                            >
                                <Input
                                    id="starts_at_local"
                                    type="datetime-local"
                                    value={startsAt}
                                    onChange={(event) =>
                                        setStartsAt(event.target.value)
                                    }
                                />
                                <input
                                    type="hidden"
                                    name="starts_at"
                                    value={toIso(startsAt)}
                                />
                            </Field>

                            <Field
                                label="Expires"
                                htmlFor="expires_at_local"
                                error={errors.expires_at}
                                optional
                            >
                                <Input
                                    id="expires_at_local"
                                    type="datetime-local"
                                    value={expiresAt}
                                    onChange={(event) =>
                                        setExpiresAt(event.target.value)
                                    }
                                />
                                <input
                                    type="hidden"
                                    name="expires_at"
                                    value={toIso(expiresAt)}
                                />
                            </Field>

                            <div className="flex items-center gap-3 sm:col-span-2">
                                <Switch
                                    id="status"
                                    checked={isActive}
                                    onCheckedChange={setIsActive}
                                />
                                <Label htmlFor="status">
                                    {isActive
                                        ? 'Active: the code can be used'
                                        : 'Inactive: the code is switched off'}
                                </Label>
                                <input
                                    type="hidden"
                                    name="status"
                                    value={isActive ? 'active' : 'inactive'}
                                />
                            </div>

                            <DialogFooter className="sm:col-span-2">
                                <Button type="submit" disabled={processing}>
                                    {processing && <Spinner />}
                                    {isEditing
                                        ? 'Save changes'
                                        : 'Create coupon'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function Field({
    label,
    htmlFor,
    error,
    optional = false,
    className,
    children,
}: {
    label: string;
    htmlFor: string;
    error?: string;
    optional?: boolean;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('grid gap-2', className)}>
            <Label htmlFor={htmlFor}>
                {label}
                {optional && (
                    <span className="font-normal text-muted-foreground">
                        {' '}
                        (optional)
                    </span>
                )}
            </Label>
            {children}
            <InputError message={error} />
        </div>
    );
}
