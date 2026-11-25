<?php

declare(strict_types=1);

namespace App\Enums;

enum UserStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';
    case Banned = 'banned';
    case Deactivated = 'deactivated';
    case Inactive = 'inactive';

    public function canLogIn(): bool
    {
        return ! in_array($this, [self::Suspended, self::Banned, self::Deactivated, self::Inactive], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Active => 'Active',
            self::Suspended => 'Suspended',
            self::Banned => 'Banned',
            self::Deactivated => 'Deactivated',
            self::Inactive => 'Inactive',
        };
    }

    /**
     * Whether an account in this status may be moved to the given status.
     */
    public function canTransitionTo(self $to): bool
    {
        return in_array($to, match ($this) {
            self::Pending => [self::Active, self::Suspended, self::Banned, self::Deactivated],
            self::Active => [self::Suspended, self::Banned, self::Deactivated],
            self::Suspended => [self::Active, self::Banned, self::Deactivated],
            self::Deactivated, self::Inactive => [self::Active, self::Banned],
            self::Banned => [self::Active],
        }, true);
    }
}
