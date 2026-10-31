<?php

declare(strict_types=1);

namespace App\Enums;

enum BusinessStatus: string
{
    /**
     * Onboarded by a super-admin and waiting for the invited owner to accept.
     */
    case Pending = 'pending';
    case Active = 'active';
    case Suspended = 'suspended';

    /**
     * Live store taken offline because its monthly fee is overdue; recording a payment brings it back.
     */
    case Paused = 'paused';
    case Inactive = 'inactive';

    /**
     * A merchant is still filling in their own application.
     */
    case Draft = 'draft';
    case UnderReview = 'under_review';
    case ChangesRequested = 'changes_requested';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Active => 'Active',
            self::Suspended => 'Suspended',
            self::Paused => 'Paused (fee overdue)',
            self::Inactive => 'Inactive',
            self::Draft => 'Draft',
            self::UnderReview => 'Under review',
            self::ChangesRequested => 'Changes requested',
            self::Rejected => 'Rejected',
        };
    }

    /**
     * A self-onboarding application that has not been approved or rejected yet.
     */
    public function isOpenApplication(): bool
    {
        return in_array($this, [self::Draft, self::UnderReview, self::ChangesRequested], true);
    }

    /**
     * The merchant can still change their application (it is not with the reviewer).
     */
    public function isEditableApplication(): bool
    {
        return in_array($this, [self::Draft, self::ChangesRequested], true);
    }
}
