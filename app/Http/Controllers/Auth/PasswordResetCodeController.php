<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\ClaimPhoneOwnership;
use App\Actions\ConsumeOneTimeCode;
use App\Concerns\PasswordValidationRules;
use App\Enums\OneTimeCodePurpose;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class PasswordResetCodeController extends Controller
{
    use PasswordValidationRules;

    public function show(Request $request): Response|RedirectResponse
    {
        $phone = $request->session()->get('password_reset.phone');

        if (! is_string($phone)) {
            return to_route('password.request');
        }

        return Inertia::render('auth/reset-password', [
            'phone' => $this->mask($phone),
            'status' => $request->session()->get('status'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function update(Request $request, ConsumeOneTimeCode $consumeCode, ClaimPhoneOwnership $claimOwnership): RedirectResponse
    {
        $phone = $request->session()->get('password_reset.phone');

        if (! is_string($phone)) {
            return to_route('password.request');
        }

        $validated = $request->validate([
            'code' => ['required', 'string'],
            'password' => $this->passwordRules(),
        ]);

        $user = User::query()->where('phone', $phone)->first();

        // Consume even when no user matches, so unknown numbers behave like wrong codes.
        $isValid = $consumeCode->handle($phone, OneTimeCodePurpose::Reset, $validated['code']);

        if (! $isValid || $user === null || ! $user->status->canLogIn()) {
            throw ValidationException::withMessages(['code' => __('That code is incorrect or has expired.')]);
        }

        DB::transaction(function () use ($user, $validated, $claimOwnership): void {
            if ($user->phone_verified_at === null) {
                $claimOwnership->handle($user);
            }

            $user->forceFill([
                'password' => $validated['password'],
                'remember_token' => Str::random(60),
            ])->save();

            DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
        });

        $request->session()->forget('password_reset.phone');

        return to_route('login')->with('status', __('Your password has been reset. You can now log in.'));
    }

    /**
     * Show only the country code, the network prefix and the last four digits, e.g. +233 24 ••• 1111.
     */
    private function mask(string $phone): string
    {
        if (preg_match('/^\+233(\d{2})\d+(\d{4})$/', $phone, $matches) !== 1) {
            return $phone;
        }

        return "+233 {$matches[1]} ••• {$matches[2]}";
    }
}
