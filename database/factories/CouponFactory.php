<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use App\Models\Business;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Coupon>
 */
final class CouponFactory extends Factory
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
            'code' => Str::upper(fake()->unique()->bothify('SAVE##??')),
            'type' => CouponType::Percentage,
            'value' => '10.00',
            'status' => CouponStatus::Active,
        ];
    }

    public function fixed(string $amount): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => CouponType::Fixed,
            'value' => $amount,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => CouponStatus::Inactive,
        ]);
    }
}
