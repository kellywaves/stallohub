<?php

declare(strict_types=1);

namespace App\Actions\Paystack;

use App\Enums\PayoutMethod;
use App\Exceptions\PaystackException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * The MoMo networks or banks a Ghanaian business can be paid out to, as Paystack lists them.
 */
final readonly class ListPaystackBanks
{
    /**
     * @return list<array{code: string, name: string}>
     *
     * @throws PaystackException
     */
    public function handle(PayoutMethod $method, string $currency = 'GHS'): array
    {
        return Cache::remember("paystack:banks:{$currency}:{$method->value}", now()->addDay(), function () use ($method, $currency): array {
            $response = Http::paystack()->get('/bank', [
                'currency' => $currency,
                'type' => $method->paystackType(),
            ]);

            if (! $response->successful() || $response->json('status') !== true) {
                throw PaystackException::fromResponse($response, __('Could not load the list of banks from Paystack.'));
            }

            return collect((array) $response->json('data'))
                ->filter(fn (mixed $bank): bool => is_array($bank) && ($bank['active'] ?? true))
                ->map(fn (array $bank): array => ['code' => (string) $bank['code'], 'name' => (string) $bank['name']])
                ->sortBy('name')
                ->values()
                ->all();
        });
    }
}
