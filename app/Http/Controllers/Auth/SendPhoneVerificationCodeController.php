<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\IssueOneTimeCode;
use App\Enums\OneTimeCodePurpose;
use App\Exceptions\SmsDeliveryFailed;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class SendPhoneVerificationCodeController extends Controller
{
    public function __invoke(Request $request, IssueOneTimeCode $issueCode): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->phone_verified_at !== null) {
            return to_route('dashboard');
        }

        try {
            $issueCode->handle($user->phone, OneTimeCodePurpose::Verify, (string) $request->ip());
        } catch (ThrottleRequestsException) {
            throw ValidationException::withMessages(['code' => __('Please wait before requesting another code.')]);
        } catch (SmsDeliveryFailed) {
            throw ValidationException::withMessages(['code' => __("We couldn't send the code. Try again.")]);
        }

        return back();
    }
}
