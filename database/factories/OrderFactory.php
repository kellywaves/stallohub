<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\FulfillmentStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Creates order rows directly, without reserving stock. Use the CreateOrder action when
 * a test needs the stock side effects.
 *
 * @extends Factory<Order>
 */
final class OrderFactory extends Factory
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
            'customer_id' => fn (array $attributes): string => Customer::factory()->create(['business_id' => $attributes['business_id']])->id,
            'order_number' => fn (array $attributes): int => max(
                Order::FIRST_ORDER_NUMBER - 1,
                (int) Order::query()->where('business_id', $attributes['business_id'])->max('order_number'),
            ) + 1,
            'public_token' => Str::random(40),
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Pending,
            'fulfillment_status' => FulfillmentStatus::Unfulfilled,
            'subtotal' => '100.00',
            'discount' => '0.00',
            'tax' => '0.00',
            'total' => '100.00',
            'payment_method' => PaymentMethod::Cash,
            'expires_at' => now()->addHours(Order::UNTOUCHED_HOLD_HOURS),
            'source' => OrderSource::Business,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => OrderStatus::Confirmed,
            'payment_status' => PaymentStatus::Paid,
            'paid_at' => now(),
            'expires_at' => null,
        ]);
    }
}
