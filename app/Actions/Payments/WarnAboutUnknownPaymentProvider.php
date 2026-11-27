<?php

declare(strict_types=1);

namespace App\Actions\Payments;

use App\Enums\PaymentProvider;
use Illuminate\Support\Facades\Log;

/**
 * A mistyped PAYMENT_PROVIDER would quietly switch online payments off; say so loudly instead.
 */
final readonly class WarnAboutUnknownPaymentProvider
{
    public function handle(): void
    {
        $provider = config('services.payments.provider');

        if ($provider === null || PaymentProvider::tryFrom((string) $provider) !== null) {
            return;
        }

        Log::critical('PAYMENT_PROVIDER is not a known payment provider; online payments are off.', ['value' => $provider]);
    }
}
