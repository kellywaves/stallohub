<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\BroadcastStatus;
use App\Models\Broadcast;
use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Broadcast>
 */
final class BroadcastFactory extends Factory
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
            'body' => 'Sale today',
            'audience' => ['type' => 'customers'],
            'status' => BroadcastStatus::Scheduled,
            'scheduled_at' => now(),
        ];
    }
}
