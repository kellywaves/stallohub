<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Number;
use NumberFormatter;

/**
 * The merchant keeps chatting on their own WhatsApp: this builds a wa.me link that opens a chat
 * with the customer, prefilled with the order summary and the link to confirm and pay.
 */
final readonly class BuildOrderWhatsAppLink
{
    public function handle(Order $order): ?string
    {
        $phone = $order->customer?->phone;

        if ($phone === null) {
            return null;
        }

        return 'https://wa.me/'.preg_replace('/\D+/', '', $phone).'?text='.rawurlencode($this->message($order));
    }

    public function message(Order $order): string
    {
        $currency = $order->business->currency ?? 'GHS';
        $greeting = $order->customer?->name ? "Hi {$order->customer->name}," : 'Hi,';

        $lines = $order->items
            ->map(fn (OrderItem $item): string => sprintf(
                '• %d × %s%s — %s',
                $item->quantity,
                $item->product_name,
                $item->variation_name ? " ({$item->variation_name})" : '',
                $this->money($item->total, $currency),
            ))
            ->implode("\n");

        return implode("\n", array_filter([
            $greeting,
            '',
            "Here is your order #{$order->order_number} from {$order->business->name}:",
            $lines,
            (float) $order->discount > 0 ? 'Discount: −'.$this->money($order->discount, $currency) : null,
            (float) $order->coupon_discount > 0 ? "Coupon {$order->coupon?->code}: −".$this->money($order->coupon_discount, $currency) : null,
            "*Total: {$this->money($order->total, $currency)}*",
            '',
            'Confirm your delivery details and pay here:',
            route('public-orders.show', $order->public_token),
            $order->tracking_code ? '' : null,
            $order->tracking_code ? 'Track it any time at '.route('order-tracking.show')." with code *{$order->tracking_code}*" : null,
        ], fn (?string $line): bool => $line !== null));
    }

    private function money(string $amount, string $currency): string
    {
        if (class_exists(NumberFormatter::class)) {
            return (string) Number::currency((float) $amount, in: $currency, locale: 'en_GH');
        }

        return "{$currency} {$amount}";
    }
}
