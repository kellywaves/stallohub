<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\BusinessStatus;
use App\Models\Business;

final readonly class PlatformOnboardingQueue
{
    /**
     * @return list<array{
     *     id: string,
     *     name: string,
     *     slug: string,
     *     type: string|null,
     *     status: string,
     *     status_label: string,
     *     submitted_at: string|null,
     *     creator: array{id: string, name: string, email: string|null, phone: string}|null
     * }>
     */
    public function handle(): array
    {
        return Business::query()
            ->whereIn('status', [BusinessStatus::UnderReview, BusinessStatus::ChangesRequested])
            ->with('creator:id,name,email,phone')
            ->orderBy('submitted_at')
            ->limit(8)
            ->get()
            ->map(fn (Business $business): array => [
                'id' => $business->id,
                'name' => $business->name,
                'slug' => $business->slug,
                'type' => $business->type?->label(),
                'status' => $business->status->value,
                'status_label' => $business->status->label(),
                'submitted_at' => $business->submitted_at?->toIso8601String(),
                'creator' => $business->creator === null ? null : [
                    'id' => $business->creator->id,
                    'name' => $business->creator->name,
                    'email' => $business->creator->email,
                    'phone' => $business->creator->phone,
                ],
            ])
            ->values()
            ->all();
    }
}
