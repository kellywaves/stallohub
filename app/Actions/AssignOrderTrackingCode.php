<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Str;

/**
 * Gives an order the short code customers type into /track, e.g. KOFI-AMS-1042: the shop's
 * prefix, the initials of the most valuable item and the order number. The code is frozen once
 * set, so a code already sent to the customer keeps working when the items change.
 *
 * The code is guessable, so /track only ever shows a status summary for it (see OrderTrackingController).
 */
final readonly class AssignOrderTrackingCode
{
    public const int ITEM_SEGMENT_LENGTH = 3;

    /**
     * Used when an order has no items to name it after.
     */
    public const string FALLBACK_ITEM_SEGMENT = 'ORD';

    public function __construct(private GenerateBusinessOrderPrefix $generatePrefix)
    {
        //
    }

    /**
     * How customers' typing is matched to stored codes: case and spaces do not matter.
     */
    public static function normalize(string $code): string
    {
        return mb_strtoupper(preg_replace('/\s+/', '', $code) ?? '');
    }

    public function handle(Order $order): Order
    {
        if ($order->tracking_code !== null) {
            return $order;
        }

        $business = $order->business;

        if ($business->order_prefix === null) {
            $business->order_prefix = $this->generatePrefix->handle($business->name);
            $business->save();
        }

        /** @var OrderItem|null $mostValuable */
        $mostValuable = $order->items()->get()->sortByDesc(fn (OrderItem $item): float => (float) $item->total)->first();

        $order->tracking_code = implode('-', [
            $business->order_prefix,
            $mostValuable === null ? self::FALLBACK_ITEM_SEGMENT : $this->itemSegment($mostValuable->product_name),
            Str::padLeft((string) $order->order_number, 4, '0'),
        ]);
        $order->save();

        return $order;
    }

    /**
     * Turns a product name into the middle part of the code, e.g. "Nike Air Max 90" → NAM.
     * Must return 1–3 uppercase letters A–Z (the code is typed by customers, so nothing else).
     */
    public function itemSegment(string $productName): string
    {
        $letters = mb_strtoupper(preg_replace('/[^A-Za-z ]+/', '', Str::ascii($productName)) ?? '');
        $words = array_values(array_filter(explode(' ', $letters)));

        if ($words === []) {
            return self::FALLBACK_ITEM_SEGMENT;
        }

        $initials = implode('', array_map(fn (string $word): string => $word[0], array_slice($words, 0, self::ITEM_SEGMENT_LENGTH)));

        // Fewer than three words: top up from the last word, so "Ankle Socks" → ASO and "Socks" → SOC.
        return mb_substr($initials.mb_substr((string) end($words), 1), 0, self::ITEM_SEGMENT_LENGTH);
    }
}
