<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\DeliveryStatus;
use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BroadcastRecipient>
 */
final class BroadcastRecipientFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'broadcast_id' => Broadcast::factory(),
            'name' => fake()->name(),
            'phone' => '+23324'.fake()->unique()->numerify('#######'),
            'message' => 'Sale today',
            'segments' => 1,
            'status' => DeliveryStatus::Pending,
        ];
    }
}
