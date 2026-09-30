import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import {
    ArrowRight,
    Ban,
    CircleCheck,
    CircleX,
    Ellipsis,
    Pencil,
    ThumbsUp,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { MobileActionBar } from '@/components/mobile/mobile-action-bar';
import ShareOrderButtons from '@/components/orders/share-order-buttons';
import type { Option } from '@/components/orders/types';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';

export type OrderActionKey =
    | 'confirm'
    | 'mark_paid'
    | 'advance'
    | 'mark_failed'
    | 'edit_items'
    | 'cancel';

/** What the server allows on this order right now (the `actions` prop of the order page). */
export type OrderActionAvailability = {
    can_confirm: boolean;
    can_mark_paid: boolean;
    can_mark_failed: boolean;
    can_cancel: boolean;
    can_edit_items: boolean;
    next_fulfillment_step: Option | null;
};

/**
 * Which action gets the big button at the bottom of the screen: the one staff most likely want
 * next. Every other available action goes in the "⋯" menu.
 *
 * Follows the order's life: a pending order is confirmed first (it is waiting on the shop); a
 * moving order is taken to its next fulfillment step, even when it is still to be paid on
 * delivery; once there is no step left, what remains is recording the payment. Destructive
 * actions (cancel, payment failed) and editing are never the big button.
 */
export function primaryOrderAction(
    actions: OrderActionAvailability,
): OrderActionKey | null {
    if (actions.can_confirm) {
        return 'confirm';
    }

    if (actions.next_fulfillment_step) {
        return 'advance';
    }

    if (actions.can_mark_paid) {
        return 'mark_paid';
    }

    return null;
}

type ActionItem = {
    key: OrderActionKey;
    label: string;
    icon: LucideIcon;
    destructive?: boolean;
} & (
    | { onSelect: () => void }
    | { href: NonNullable<InertiaLinkProps['href']> }
);

/**
 * The order's status actions for phones: the likeliest next step as a full-width button pinned
 * to the bottom, and everything else, plus sharing, in a "⋯" sheet.
 */
export default function OrderMobileActions({
    orderNumber,
    actions,
    share,
    editItemsHref,
    onConfirm,
    onMarkPaid,
    onMarkFailed,
    onAdvance,
    onCancel,
}: {
    orderNumber: number;
    actions: OrderActionAvailability;
    share: { url: string; whatsapp_url: string | null };
    editItemsHref: NonNullable<InertiaLinkProps['href']>;
    onConfirm: () => void;
    onMarkPaid: () => void;
    onMarkFailed: () => void;
    onAdvance: (step: string) => void;
    onCancel: () => void;
}) {
    const [menuOpen, setMenuOpen] = useState(false);
    const nextStep = actions.next_fulfillment_step;

    const candidates: Array<ActionItem | false | null> = [
        actions.can_confirm && {
            key: 'confirm',
            label: 'Confirm order',
            icon: ThumbsUp,
            onSelect: onConfirm,
        },
        actions.can_mark_paid && {
            key: 'mark_paid',
            label: 'Mark as paid',
            icon: CircleCheck,
            onSelect: onMarkPaid,
        },
        nextStep && {
            key: 'advance',
            label: `Mark as ${nextStep.label.toLowerCase()}`,
            icon: ArrowRight,
            onSelect: () => onAdvance(nextStep.value),
        },
        actions.can_edit_items && {
            key: 'edit_items',
            label: 'Edit items',
            icon: Pencil,
            href: editItemsHref,
        },
        actions.can_mark_failed && {
            key: 'mark_failed',
            label: 'Payment failed',
            icon: CircleX,
            onSelect: onMarkFailed,
        },
        actions.can_cancel && {
            key: 'cancel',
            label: 'Cancel order',
            icon: Ban,
            destructive: true,
            onSelect: onCancel,
        },
    ];
    const available = candidates.filter((item): item is ActionItem =>
        Boolean(item),
    );

    const primaryKey = primaryOrderAction(actions);
    const primary = available.find((item) => item.key === primaryKey);
    const secondary = available.filter((item) => item !== primary);

    return (
        <>
            <MobileActionBar>
                <Button
                    variant="outline"
                    size="icon-lg"
                    aria-label="More actions"
                    onClick={() => setMenuOpen(true)}
                >
                    <Ellipsis className="size-5" />
                </Button>
                {primary && (
                    <ActionButton item={primary} size="lg" className="flex-1" />
                )}
            </MobileActionBar>

            <Sheet open={menuOpen} onOpenChange={setMenuOpen}>
                <SheetContent
                    side="bottom"
                    className="pb-[calc(1rem+env(safe-area-inset-bottom))]"
                >
                    <SheetHeader>
                        <SheetTitle>Order #{orderNumber}</SheetTitle>
                        <SheetDescription className="sr-only">
                            Share the order or change its status.
                        </SheetDescription>
                    </SheetHeader>
                    <div className="grid gap-2 px-4">
                        <div className="grid grid-cols-2 gap-2 [&>*]:w-full">
                            <ShareOrderButtons
                                url={share.url}
                                whatsappUrl={share.whatsapp_url}
                            />
                        </div>
                        {secondary.map((item) => (
                            <ActionButton
                                key={item.key}
                                item={item}
                                variant="outline"
                                className="justify-start"
                                onDone={() => setMenuOpen(false)}
                            />
                        ))}
                    </div>
                </SheetContent>
            </Sheet>
        </>
    );
}

function ActionButton({
    item,
    onDone,
    ...buttonProps
}: {
    item: ActionItem;
    onDone?: () => void;
} & Pick<
    React.ComponentProps<typeof Button>,
    'variant' | 'size' | 'className'
>) {
    const Icon = item.icon;
    const content = (
        <>
            <Icon
                className={item.destructive ? 'text-destructive' : undefined}
            />
            {item.label}
        </>
    );

    if ('href' in item) {
        return (
            <Button asChild {...buttonProps}>
                <Link href={item.href}>{content}</Link>
            </Button>
        );
    }

    return (
        <Button
            {...buttonProps}
            onClick={() => {
                onDone?.();
                item.onSelect();
            }}
        >
            {content}
        </Button>
    );
}
