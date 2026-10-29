<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\ClaimPhoneOwnership;
use App\Actions\ConsumeOneTimeCode;
use App\Enums\OneTimeCodePurpose;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;

final class LoginCodeController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $phone = $request->session()->get('login_code.phone');

        if (! is_string($phone)) {
            return to_route('login');
        }

        return Inertia::render('auth/login-code', [
            'phone' => $this->mask($phone),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(Request $request, ConsumeOneTimeCode $consumeCode, ClaimPhoneOwnership $claimOwnership): RedirectResponse
    {
        $phone = $request->session()->get('login_code.phone');

        if (! is_string($phone)) {
            return to_route('login');
        }

        $validated = $request->validate([
            'code' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $user = User::query()->where('phone', $phone)->first();

        // Consume even when no user matches, so unknown numbers behave like wrong codes.
        $isValid = $consumeCode->handle($phone, OneTimeCodePurpose::Login, $validated['code']);

        if (! $isValid || $user === null || ! $user->status->canLogIn()) {
            throw ValidationException::withMessages(['code' => __('That code is incorrect or has expired.')]);
        }

        if ($user->phone_verified_at === null) {
            $claimOwnership->handle($user);
        }

        $remember = $request->boolean('remember');

        $request->session()->forget('login_code.phone');

        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put([
                'login.id' => $user->getKey(),
                'login.remember' => $remember,
            ]);

            TwoFactorAuthenticationChallenged::dispatch($user);

            return to_route('two-factor.login');
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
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
