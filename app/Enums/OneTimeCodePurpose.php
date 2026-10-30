<?php

declare(strict_types=1);

namespace App\Enums;

enum OneTimeCodePurpose: string
{
    case Login = 'login';
    case Verify = 'verify';
    case Reset = 'reset';

    /**
     * The word used for this purpose in the code message.
     */
    public function label(): string
    {
        return match ($this) {
            self::Login => 'login',
            self::Verify => 'verification',
            self::Reset => 'password reset',
        };
    }
}
