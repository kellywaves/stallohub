<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Actions\IssueOneTimeCode;
use App\Enums\OneTimeCodePurpose;
use App\Exceptions\SmsDeliveryFailed;
use App\Models\User;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

/**
 * Texts the new user a verification code and sends them to enter it. If the text cannot be sent
 * the registration still stands: the verify page offers a resend.
 */
final readonly class RegisterResponse implements RegisterResponseContract
{
    public function __construct(private IssueOneTimeCode $issueCode)
    {
        //
    }

    /**
     * @param  \Illuminate\Http\Request  $request
     */
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            try {
                $this->issueCode->handle($user->phone, OneTimeCodePurpose::Verify, (string) $request->ip());
            } catch (ThrottleRequestsException|SmsDeliveryFailed) {
                //
            }
        }

        return $request->wantsJson()
            ? new JsonResponse('', 201)
            : to_route('phone-verification.show');
    }
}
