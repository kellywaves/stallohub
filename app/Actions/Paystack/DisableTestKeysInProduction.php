<?php

declare(strict_types=1);

namespace App\Actions\Paystack;

use Illuminate\Support\Facades\Log;

/**
 * Production never takes Paystack test payments. A test key there is dropped as if none were set,
 * which turns off online checkout, payment requests, payout setup and the webhook together, since
 * each of them only runs when a secret key is configured.
 */
final readonly class DisableTestKeysInProduction
{
    public function handle(): void
    {
        if (! app()->isProduction()) {
            return;
        }

        $secretKey = (string) config('services.paystack.secret_key');
        $publicKey = (string) config('services.paystack.public_key');

        if (! str_starts_with($secretKey, 'sk_test_') && ! str_starts_with($publicKey, 'pk_test_')) {
            return;
        }

        config([
            'services.paystack.secret_key' => null,
            'services.paystack.public_key' => null,
        ]);

        Log::critical('Paystack test keys are set in production; online payments are disabled until live keys are configured.');
    }
}
