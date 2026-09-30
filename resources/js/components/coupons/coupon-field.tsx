import { Form } from '@inertiajs/react';
import { TicketPercent, X } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { RouteFormDefinition } from '@/wayfinder';

interface Props {
    appliedCode: string | null;
    discount: string;
    applyAction: RouteFormDefinition<'post'>;
    removeAction: RouteFormDefinition<'post'>;
    canChange: boolean;
}

/**
 * Enter a coupon code, or see (and remove) the one on the order. Used by staff on the order page
 * and by customers on their order link.
 */
export default function CouponField({
    appliedCode,
    discount,
    applyAction,
    removeAction,
    canChange,
}: Props) {
    if (appliedCode) {
        return (
            <Form
                {...removeAction}
                options={{ preserveScroll: true }}
                className="grid gap-1"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="flex items-center justify-between gap-2 rounded-md border border-dashed px-3 py-2 text-sm">
                            <span className="flex items-center gap-2">
                                <TicketPercent className="size-4 text-muted-foreground" />
                                <span className="font-mono font-medium">
                                    {appliedCode}
                                </span>
                                <span className="text-muted-foreground">
                                    −{discount}
                                </span>
                            </span>
                            {canChange && (
                                <Button
                                    type="submit"
                                    variant="ghost"
                                    size="icon-xs"
                                    title="Remove coupon"
                                    disabled={processing}
                                >
                                    {processing ? (
                                        <Spinner />
                                    ) : (
                                        <X className="size-4" />
                                    )}
                                </Button>
                            )}
                        </div>
                        <InputError message={errors.coupon_code} />
                    </>
                )}
            </Form>
        );
    }

    if (!canChange) {
        return null;
    }

    return (
        <Form
            {...applyAction}
            options={{ preserveScroll: true }}
            resetOnSuccess
            className="grid gap-1"
        >
            {({ errors, processing }) => (
                <>
                    <div className="flex gap-2">
                        <Input
                            name="coupon_code"
                            placeholder="Coupon code"
                            aria-label="Coupon code"
                            className="font-mono uppercase"
                            autoComplete="off"
                            maxLength={50}
                            required
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={processing}
                        >
                            {processing && <Spinner />}
                            Apply
                        </Button>
                    </div>
                    <InputError message={errors.coupon_code} />
                </>
            )}
        </Form>
    );
}
