<?php

declare(strict_types=1);

namespace App\Actions;

use App\Concerns\CalculatesMoney;
use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentProvider;
use App\Enums\PayoutRequestStatus;
use App\Models\Business;

/**
 * What the business can still ask StalloHub to pay out: its successful online payments, less the
 * platform commission and every payout already requested or paid. Money flagged for refund is
 * owed back to the customer, so it never counts. Worked in pesewas to avoid rounding drift.
 */
final readonly class BusinessPayoutBalance
{
    use CalculatesMoney;

    /**
     * @return array{gross: string, commission: string, requested: string, available: string, commission_percent: float}
     */
    public function handle(Business $business): array
    {
        $percent = (float) config('services.payouts.commission_percent');

        $grossMinor = $business->payments()
            ->whereIn('provider', PaymentProvider::cases())
            ->where('status', PaymentAttemptStatus::Success)
            ->where('requires_refund', false)
            // Payments held as order payouts are paid out per order, never by request: counting them here would pay twice.
            ->whereDoesntHave('orderPayout')
            ->pluck('amount')
            ->sum(fn (string $amount): int => self::toMinor($amount));

        $requestedMinor = $business->payoutRequests()
            ->whereIn('status', PayoutRequestStatus::countedAgainstBalance())
            ->pluck('amount')
            ->sum(fn (string $amount): int => self::toMinor($amount));

        $commissionMinor = (int) round($grossMinor * $percent / 100);

        return [
            'gross' => self::fromMinor($grossMinor),
            'commission' => self::fromMinor($commissionMinor),
            'requested' => self::fromMinor($requestedMinor),
            'available' => self::fromMinor(max(0, $grossMinor - $commissionMinor - $requestedMinor)),
            'commission_percent' => $percent,
        ];
    }
}
