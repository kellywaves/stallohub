<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\IssueOneTimeCode;
use App\Actions\NormalizePhoneNumber;
use App\Enums\OneTimeCodePurpose;
use App\Exceptions\SmsDeliveryFailed;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class SendLoginCodeController extends Controller
{
    public function __invoke(Request $request, NormalizePhoneNumber $normalizePhone, IssueOneTimeCode $issueCode): RedirectResponse
    {
        $validated = $request->validate(['phone' => ['required', 'string', 'max:30']]);

        $phone = $normalizePhone->handle($validated['phone']);

        $user = User::query()->where('phone', $phone)->first();

        if ($user !== null && $user->status->canLogIn()) {
            try {
                $issueCode->handle($phone, OneTimeCodePurpose::Login, (string) $request->ip());
            } catch (ThrottleRequestsException) {
                // Swallowed so throttling cannot be used to tell registered numbers apart.
            } catch (SmsDeliveryFailed) {
                throw ValidationException::withMessages(['phone' => __("We couldn't send the code. Try again.")]);
            }
        }

        $request->session()->put('login_code.phone', $phone);

        return to_route('login-code.show')
            ->with('status', __("If this number has an account, we've sent a code to it."));
    }
}
