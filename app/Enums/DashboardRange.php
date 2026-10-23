<?php

declare(strict_types=1);

namespace App\Enums;

use Carbon\CarbonImmutable;

/**
 * The reporting window the dashboard is showing. Each range is compared with the window of the
 * same length right before it, so "today so far" is compared with "yesterday up to this time".
 */
enum DashboardRange: string
{
    case Today = 'today';
    case SevenDays = '7d';
    case ThirtyDays = '30d';
    case NinetyDays = '90d';

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $range): array => [
            'value' => $range->value,
            'label' => $range->label(),
        ], self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::Today => 'Today',
            self::SevenDays => 'Last 7 days',
            self::ThirtyDays => 'Last 30 days',
            self::NinetyDays => 'Last 90 days',
        };
    }

    public function start(): CarbonImmutable
    {
        $today = CarbonImmutable::now()->startOfDay();

        return match ($this) {
            self::Today => $today,
            self::SevenDays => $today->subDays(6),
            self::ThirtyDays => $today->subDays(29),
            self::NinetyDays => $today->subDays(89),
        };
    }

    public function end(): CarbonImmutable
    {
        return CarbonImmutable::now();
    }

    public function previousStart(): CarbonImmutable
    {
        return $this->start()->subSeconds((int) $this->start()->diffInSeconds($this->end()));
    }

    public function previousEnd(): CarbonImmutable
    {
        return $this->start();
    }

    /**
     * Today is charted by hour, every longer range by day.
     */
    public function isHourly(): bool
    {
        return $this === self::Today;
    }
}
