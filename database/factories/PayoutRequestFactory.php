<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PayoutMethod;
use App\Enums\PayoutRequestStatus;
use App\Models\Business;
use App\Models\PayoutRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PayoutRequest>
 */
final class PayoutRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory(),
            'amount' => '50.00',
            'currency' => 'GHS',
            'status' => PayoutRequestStatus::Pending,
            'payout_method' => PayoutMethod::MobileMoney,
            'provider_name' => 'MTN MoMo',
            'account_number' => '0241234567',
            'account_name' => fake()->name(),
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => PayoutRequestStatus::Pending]);
    }

    public function paid(): static
    {
        return $this->state(fn (): array => [
            'status' => PayoutRequestStatus::Paid,
            'processed_by' => User::factory(),
            'processed_at' => now(),
            'reference' => fake()->numerify('##########'),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (): array => [
            'status' => PayoutRequestStatus::Rejected,
            'processed_by' => User::factory(),
            'processed_at' => now(),
            'note' => 'Account name does not match.',
        ]);
    }
}
