<?php

declare(strict_types=1);

namespace App\Actions\Moolre;

use Illuminate\Support\Facades\Log;

/**
 * Production never takes sandbox payments. A sandbox host there switches online payments off,
 * so checkout, payment requests and payout setup behave as if Moolre were not configured.
 */
final readonly class DisableSandboxInProduction
{
    public function handle(): void
    {
        if (! app()->isProduction() || ! str_contains((string) config('services.moolre.base_url'), 'sandbox')) {
            return;
        }

        config(['services.moolre.enabled' => false]);

        Log::critical('Moolre is pointed at the sandbox in production; online payments are disabled until the live host is configured.');
    }
}
