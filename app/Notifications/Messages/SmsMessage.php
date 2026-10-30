<?php

declare(strict_types=1);

namespace App\Notifications\Messages;

final readonly class SmsMessage
{
    public function __construct(public string $content)
    {
        //
    }
}
