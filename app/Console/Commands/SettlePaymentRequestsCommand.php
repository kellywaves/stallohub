<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\RequestOrderPayment;
use App\Actions\SettleExpiredPaymentRequests;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentProvider;
use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:settle-requests')]
#[Description('Ask Moolre about online payments no webhook has settled (MoMo prompts and payment links)')]
final class SettlePaymentRequestsCommand extends Command
{
    public function handle(SettleExpiredPaymentRequests $settleRequests): int
    {
        $orders = Order::query()->whereHas('payments', fn ($payments) => $payments
            ->where('status', PaymentAttemptStatus::Pending)
            ->where(fn ($due) => $due
                ->where(fn ($requests) => $requests
                    ->whereNotNull('metadata->payment_request')
                    ->where('created_at', '<=', now()->subSeconds(RequestOrderPayment::APPROVAL_WINDOW_SECONDS)))
                ->orWhere(fn ($links) => $links
                    ->where('provider', PaymentProvider::Moolre)
                    ->whereNull('metadata->payment_request')
                    ->where('created_at', '<=', now()->subMinutes(SettleExpiredPaymentRequests::LINK_CHECK_AFTER_MINUTES)))));

        $settled = 0;

        $orders->each(function (Order $order) use ($settleRequests, &$settled): void {
            $settleRequests->handle($order);
            $settled++;
        });

        $this->components->info("Checked online payments on {$settled} ".str('order')->plural($settled).'.');

        return self::SUCCESS;
    }
}
