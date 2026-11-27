<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrderPayoutStatus;
use App\Enums\PaymentProvider;
use App\Models\OrderPayout;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderPayout>
 */
final class OrderPayoutFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory(),
            'order_id' => fn (array $attributes): string => Payment::query()->findOrFail($attributes['payment_id'])->order_id,
            'business_id' => fn (array $attributes): string => Payment::query()->findOrFail($attributes['payment_id'])->business_id,
            'provider' => PaymentProvider::Moolre,
            'gross' => '100.00',
            'commission' => '0.00',
            'fee' => '0.00',
            'net' => '100.00',
            'status' => OrderPayoutStatus::Held,
        ];
    }
}
