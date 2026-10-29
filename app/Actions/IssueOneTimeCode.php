<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OneTimeCodePurpose;
use App\Exceptions\SmsDeliveryFailed;
use App\Models\OneTimeCode;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

final readonly class IssueOneTimeCode
{
    public const int EXPIRES_IN_MINUTES = 5;

    public function __construct(private SendSms $sendSms)
    {
        //
    }

    /**
     * Replace the code for this phone and purpose with a fresh one and text it to the phone.
     *
     * Throttle hits are recorded only once the message has been sent.
     *
     * @throws ThrottleRequestsException
     * @throws SmsDeliveryFailed
     */
    public function handle(string $phone, OneTimeCodePurpose $purpose, string $ip): void
    {
        try {
            Cache::lock("otp-issue:{$phone}", 15)->block(5, function () use ($phone, $purpose, $ip): void {
                $limits = [
                    "otp-phone-minute:{$phone}" => [1, 60],
                    "otp-phone-hour:{$phone}" => [5, 3600],
                    "otp-ip:{$ip}" => [10, 3600],
                ];

                foreach ($limits as $key => [$maxAttempts]) {
                    if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                        throw new ThrottleRequestsException(headers: ['Retry-After' => RateLimiter::availableIn($key)]);
                    }
                }

                $code = mb_str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

                $record = OneTimeCode::query()->updateOrCreate(
                    ['phone' => $phone, 'purpose' => $purpose->value],
                    [
                        'code_hash' => Hash::make($code),
                        'attempts' => 0,
                        'expires_at' => now()->addMinutes(self::EXPIRES_IN_MINUTES),
                    ],
                );

                try {
                    $this->sendSms->handle($phone, sprintf(
                        "Your StalloHub %s code is %s. It expires in %d minutes. Don't share it.",
                        $purpose->label(),
                        $code,
                        self::EXPIRES_IN_MINUTES,
                    ));
                } catch (SmsDeliveryFailed $exception) {
                    $record->delete();

                    throw $exception;
                }

                foreach ($limits as $key => [, $decaySeconds]) {
                    RateLimiter::hit($key, $decaySeconds);
                }
            });
        } catch (LockTimeoutException) {
            throw new ThrottleRequestsException(headers: ['Retry-After' => 5]);
        }
    }
}
