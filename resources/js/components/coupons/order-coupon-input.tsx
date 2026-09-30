import { useHttp } from '@inertiajs/react';
import { TicketPercent, X } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import type { CouponRules } from './coupon-discount';

interface Props {
    /** The endpoint that checks the code and answers with the coupon's rules. */
    checkUrl: string;
    applied: CouponRules | null;
    onChange: (rules: CouponRules | null) => void;
    /** Who the order is for, so once-per-customer coupons are checked against them. */
    customer: { id: string | null; phone: string | null };
    /** The discount at the current subtotal, already formatted. */
    discount: string;
    /** Set when the current items no longer reach the coupon's minimum order. */
    warning?: string | null;
    /** An error from saving the order (the server checks the coupon again). */
    error?: string;
}

/**
 * Applies a coupon while an order is still being put together: the code is checked straight away
 * and the discount shows in the summary, without saving anything.
 */
export default function OrderCouponInput({
    checkUrl,
    applied,
    onChange,
    customer,
    discount,
    warning,
    error,
}: Props) {
    const http = useHttp<
        { coupon_code: string; customer_id: string; customer_phone: string },
        CouponRules
    >({ coupon_code: '', customer_id: '', customer_phone: '' });

    const apply = () => {
        http.transform((data) => ({
            ...data,
            customer_id: customer.id ?? '',
            customer_phone: customer.phone ?? '',
        }));

        http.post(checkUrl, {
            onSuccess: (rules) => {
                onChange(rules);
                http.reset();
            },
        });
    };

    if (applied) {
        return (
            <div className="grid gap-1">
                <div className="flex items-center justify-between gap-2 rounded-md border border-dashed px-3 py-2">
                    <span className="flex min-w-0 items-center gap-2">
                        <TicketPercent className="size-4 shrink-0 text-muted-foreground" />
                        <span className="font-mono font-medium">
                            {applied.code}
                        </span>
                        <span className="truncate text-xs text-muted-foreground">
                            {applied.summary}
                        </span>
                    </span>
                    <span className="flex items-center gap-1">
                        <span>−{discount}</span>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon-xs"
                            title="Remove coupon"
                            onClick={() => onChange(null)}
                        >
                            <X className="size-4" />
                        </Button>
                    </span>
                </div>
                {warning && (
                    <p className="text-xs text-destructive">{warning}</p>
                )}
                <InputError message={error} />
            </div>
        );
    }

    return (
        <div className="grid gap-1">
            <div className="flex gap-2">
                <Input
                    aria-label="Coupon code"
                    placeholder="Coupon code"
                    autoComplete="off"
                    maxLength={50}
                    className="h-8 font-mono uppercase"
                    value={http.data.coupon_code}
                    onChange={(event) =>
                        http.setData('coupon_code', event.target.value)
                    }
                    onKeyDown={(event) => {
                        // Enter applies the coupon instead of submitting the whole order.
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            apply();
                        }
                    }}
                />
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    disabled={
                        http.processing || http.data.coupon_code.trim() === ''
                    }
                    onClick={apply}
                >
                    {http.processing && <Spinner />}
                    Apply
                </Button>
            </div>
            <InputError message={http.errors.coupon_code ?? error} />
        </div>
    );
}
