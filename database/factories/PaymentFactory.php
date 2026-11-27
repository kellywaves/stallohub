<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PaymentAttemptStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentProvider;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
final class PaymentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'business_id' => fn (array $attributes): string => Order::query()->findOrFail($attributes['order_id'])->business_id,
            'reference' => 'SH-'.Str::upper(Str::random(12)),
            'provider' => PaymentProvider::Moolre,
            'amount' => fn (array $attributes): string => Order::query()->findOrFail($attributes['order_id'])->total,
            'currency' => 'GHS',
            'method' => PaymentMethod::MobileMoney,
            'status' => PaymentAttemptStatus::Pending,
        ];
    }

    public function successful(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PaymentAttemptStatus::Success,
            'provider_transaction_id' => (string) fake()->unique()->numberBetween(1_000_000_000, 9_999_999_999),
            'paid_at' => now(),
        ]);
    }

    /**
     * Money that arrived but could not be applied to its order.
     */
    public function needsRefund(string $reason = 'The amount paid does not match the order total.'): static
    {
        return $this->successful()->state(fn (array $attributes): array => [
            'requires_refund' => true,
            'metadata' => ['refund_reason' => $reason],
        ]);
    }
}
