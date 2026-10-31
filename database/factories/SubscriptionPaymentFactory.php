<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SubscriptionPaymentMethod;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPayment>
 */
final class SubscriptionPaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $from = now()->startOfDay()->toImmutable();

        return [
            'business_id' => Business::factory(),
            'amount' => '100.00',
            'currency' => 'GHS',
            'months' => 1,
            'covers_from' => $from,
            'covers_until' => $from->addMonthNoOverflow(),
            'method' => SubscriptionPaymentMethod::MobileMoney,
            'reference' => fake()->numerify('##########'),
            'paid_on' => $from,
        ];
    }
}
