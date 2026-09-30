import { Form } from '@inertiajs/react';
import type { ReactNode } from 'react';
import DeleteConfirmationDialog from '@/components/delete-confirmation-dialog';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { destroy } from '@/routes/coupons';
import type { Coupon } from './types';

/**
 * A coupon that orders are still using asks for its code to be typed first; an unused one
 * deletes with a single confirmation.
 */
export default function DeleteCouponDialog({
    coupon,
    children,
}: {
    coupon: Pick<Coupon, 'id' | 'code' | 'active_uses'>;
    children: ReactNode;
}) {
    const inUse = coupon.active_uses > 0;

    return (
        <DeleteConfirmationDialog
            trigger={children}
            title={`Delete ${coupon.code}?`}
            description={
                inUse
                    ? `${coupon.code} is on ${coupon.active_uses} ${coupon.active_uses === 1 ? 'order' : 'orders'}. They keep their discount, but nobody can use the code again.`
                    : `${coupon.code} will stop working. It hasn't been used yet.`
            }
            requiredText={inUse ? coupon.code : undefined}
        >
            {(disabled, onClose) => (
                <Form
                    {...destroy.form(coupon.id)}
                    options={{ preserveScroll: true, preserveState: true }}
                    onSuccess={onClose}
                    className="contents"
                >
                    {({ processing, errors }) => (
                        <>
                            {errors.coupon && (
                                <p className="w-full text-sm text-destructive sm:order-first">
                                    {errors.coupon}
                                </p>
                            )}
                            <Button
                                type="button"
                                variant="outline"
                                onClick={onClose}
                            >
                                Cancel
                            </Button>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={processing || disabled}
                            >
                                {processing && <Spinner className="mr-2" />}
                                Delete coupon
                            </Button>
                        </>
                    )}
                </Form>
            )}
        </DeleteConfirmationDialog>
    );
}
