<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentProvider;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opens a new online payment attempt for the order's current total, whether the customer pays
 * through a Moolre payment link or approves a mobile money prompt. Only the newest attempt counts:
 * earlier unfinished ones are left behind.
 */
final readonly class OpenOnlinePayment
{
    public function __construct(private LockOrder $lockOrder)
    {
        //
    }

    /**
     * @param  array<string, mixed>  $metadata  Stored on the payment, e.g. who requested it and how.
     *
     * @throws InvalidOrderTransition when the order cannot be paid (closed, already paid, or online payments are off).
     */
    public function handle(Order $order, PaymentProvider $provider, array $metadata = []): Payment
    {
        return DB::transaction(function () use ($order, $provider, $metadata): Payment {
            $this->lockOrder->handle($order);

            if ($order->status->isFinal() || $order->isPaid()) {
                throw new InvalidOrderTransition(__('This order can no longer be paid online.'));
            }

            if (! $order->business->acceptsOnlinePayments()) {
                throw new InvalidOrderTransition(__('Online payment is not available right now. Pay as agreed with the shop.'));
            }

            $order->payments()->where('status', PaymentAttemptStatus::Pending)->update(['status' => PaymentAttemptStatus::Abandoned]);

            return $order->payments()->create([
                'business_id' => $order->business_id,
                'reference' => 'SH-'.$order->order_number.'-'.Str::upper(Str::random(10)),
                'provider' => $provider,
                'amount' => $order->total,
                'currency' => $order->business->currency ?? 'GHS',
                'status' => PaymentAttemptStatus::Pending,
                'metadata' => $metadata === [] ? null : $metadata,
            ])->setRelation('order', $order);
        });
    }

    /**
     * Moolre requires an email for a payment link; customers often only have a phone number.
     */
    public function customerEmail(Order $order): string
    {
        $email = $order->customer?->email;

        if (filled($email)) {
            return $email;
        }

        $local = preg_replace('/\D+/', '', (string) $order->customer?->phone) ?: 'order-'.$order->order_number;

        return $local.'@'.config('services.moolre.customer_email_domain');
    }
}
