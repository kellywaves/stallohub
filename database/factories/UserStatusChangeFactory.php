<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserStatus;
use App\Models\User;
use App\Models\UserStatusChange;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserStatusChange>
 */
final class UserStatusChangeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'changed_by' => User::factory(),
            'from_status' => UserStatus::Active,
            'to_status' => UserStatus::Suspended,
            'reason' => fake()->sentence(),
        ];
    }
}
