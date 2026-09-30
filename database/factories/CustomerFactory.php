<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Business;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
final class CustomerFactory extends Factory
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
            'name' => fake()->name(),
            'phone' => '+23324'.fake()->unique()->numerify('#######'),
            'email' => fake()->optional()->safeEmail(),
            'address' => fake()->streetAddress(),
            'city' => fake()->randomElement(['Accra', 'Kumasi', 'Tamale', 'Takoradi', 'Cape Coast']),
            'region' => fake()->randomElement(['Greater Accra', 'Ashanti', 'Northern', 'Western', 'Central']),
            'country' => 'GH',
            'latitude' => fake()->latitude(4.7, 11.2),
            'longitude' => fake()->longitude(-3.3, 1.2),
            'mapbox_id' => fake()->uuid(),
            'landmark' => fake()->optional()->sentence(3),
            'notes' => null,
        ];
    }
}
