<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\Order;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;

/**
 * Customers have no account, so order updates are texted straight to the phone number on the order.
 */
final readonly class TextOrderCustomer
{
    public function handle(Order $order, Notification $notification): void
    {
        $phone = $order->customer?->phone;

        if (blank($phone)) {
            return;
        }

        Notifier::route('sms', $phone)->notify($notification);
    }
}
