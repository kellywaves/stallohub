<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SmsCreditReason;
use App\Models\Business;
use App\Models\SmsCreditTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsCreditTransaction>
 */
final class SmsCreditTransactionFactory extends Factory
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
            'credits' => 100,
            'balance_after' => 100,
            'reason' => SmsCreditReason::TopUp,
        ];
    }
}
