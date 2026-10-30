<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\ConsumeOneTimeCode;
use App\Actions\IssueOneTimeCode;
use App\Actions\NormalizePhoneNumber;
use App\Concerns\ProfileValidationRules;
use App\Enums\OneTimeCodePurpose;
use App\Exceptions\SmsDeliveryFailed;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/**
 * Moves an account to a new phone number. The number only changes once the code sent to
 * it is entered, which proves the person holds the new number.
 */
final class PhoneChangeController extends Controller
{
    use ProfileValidationRules;

    private const string SESSION_KEY = 'phone_change.phone';

    /**
     * Remember the requested number and text a verification code to it.
     */
    public function store(Request $request, NormalizePhoneNumber $normalizePhone, IssueOneTimeCode $issueCode): RedirectResponse
    {
        $user = $this->user($request);
        $input = $request->input('phone');
        $phone = is_string($input) && mb_trim($input) !== '' ? $normalizePhone->handle($input) : null;

        Validator::make(['phone' => $phone], [
            'phone' => [...$this->phoneRules($user->id), 'not_in:'.$user->phone],
        ], [
            'phone.regex' => __('Enter a valid phone number.'),
            'phone.unique' => __('This phone number is already registered.'),
            'phone.not_in' => __('This is already your phone number.'),
        ])->validate();

        try {
            $issueCode->handle($phone, OneTimeCodePurpose::Verify, (string) $request->ip());
        } catch (ThrottleRequestsException) {
            throw ValidationException::withMessages(['phone' => __('Please wait before requesting another code.')]);
        } catch (SmsDeliveryFailed) {
            throw ValidationException::withMessages(['phone' => __("We couldn't send the code. Try again.")]);
        }

        $request->session()->put(self::SESSION_KEY, $phone);

        return back();
    }

    /**
     * Switch to the pending number once its code is confirmed.
     */
    public function update(Request $request, ConsumeOneTimeCode $consumeCode): RedirectResponse
    {
        $user = $this->user($request);
        $validated = $request->validate(['code' => ['required', 'string']]);
        $phone = $request->session()->get(self::SESSION_KEY);

        if (! is_string($phone)) {
            throw ValidationException::withMessages(['code' => __('Request a new code first.')]);
        }

        Validator::make(['phone' => $phone], ['phone' => $this->phoneRules($user->id)], [
            'phone.unique' => __('This phone number is already registered.'),
        ])->validate();

        if (! $consumeCode->handle($phone, OneTimeCodePurpose::Verify, $validated['code'])) {
            throw ValidationException::withMessages(['code' => __('That code is incorrect or has expired.')]);
        }

        $user->forceFill(['phone' => $phone, 'phone_verified_at' => now()])->save();
        $request->session()->forget(self::SESSION_KEY);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Phone number updated.')]);

        return back();
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
    }
}
