<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\RequestOrderPayment;
use App\Actions\SettleExpiredPaymentRequests;
use App\Enums\PaymentAttemptStatus;
use App\Models\Order;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('payments:settle-requests')]
#[Description('Ask Paystack about mobile money prompts whose approval window passed without a webhook')]
final class SettlePaymentRequestsCommand extends Command
{
    public function handle(SettleExpiredPaymentRequests $settleRequests): int
    {
        $orders = Order::query()->whereHas('payments', fn ($payments) => $payments
            ->where('status', PaymentAttemptStatus::Pending)
            ->whereNotNull('metadata->payment_request')
            ->where('created_at', '<=', now()->subSeconds(RequestOrderPayment::APPROVAL_WINDOW_SECONDS)));

        $settled = 0;

        $orders->each(function (Order $order) use ($settleRequests, &$settled): void {
            $settleRequests->handle($order);
            $settled++;
        });

        $this->components->info("Checked payment requests on {$settled} ".str('order')->plural($settled).'.');

        return self::SUCCESS;
    }
}
