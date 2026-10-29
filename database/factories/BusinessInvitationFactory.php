<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Business;
use App\Models\BusinessInvitation;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BusinessInvitation>
 */
final class BusinessInvitationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'business_id' => Business::factory()->pending(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '+23324'.fake()->numerify('#######'),
            'role' => Role::BUSINESS_OWNER,
            'token' => BusinessInvitation::hashToken(Str::random(64)),
            'expires_at' => now()->addDays(BusinessInvitation::EXPIRES_IN_DAYS),
        ];
    }

    /**
     * Store the hash of a known plain token so tests can visit the invitation link.
     */
    public function withPlainToken(string $plainToken): static
    {
        return $this->state(fn (array $attributes): array => [
            'token' => BusinessInvitation::hashToken($plainToken),
        ]);
    }

    public function withoutEmail(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email' => null,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'expires_at' => now()->subDay(),
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'accepted_at' => now(),
        ]);
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'revoked_at' => now(),
        ]);
    }
}
