<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SenderIdStatus;
use App\Models\Business;
use App\Models\SenderIdApplication;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SenderIdApplication>
 */
final class SenderIdApplicationFactory extends Factory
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
            'sender_id' => 'Shop'.fake()->unique()->numberBetween(100, 9999999),
            'purpose' => 'Promotions and restock news for our customers',
            'status' => SenderIdStatus::Pending,
        ];
    }
}
