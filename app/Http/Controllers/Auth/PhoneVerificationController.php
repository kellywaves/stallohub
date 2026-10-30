<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\ConsumeOneTimeCode;
use App\Enums\OneTimeCodePurpose;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class PhoneVerificationController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $this->user($request);

        if ($user->phone_verified_at !== null) {
            return to_route('dashboard');
        }

        return Inertia::render('auth/verify-phone', [
            'phone' => $this->mask($user->phone),
        ]);
    }

    public function store(Request $request, ConsumeOneTimeCode $consumeCode): RedirectResponse
    {
        $user = $this->user($request);

        $validated = $request->validate(['code' => ['required', 'string']]);

        if (! $consumeCode->handle($user->phone, OneTimeCodePurpose::Verify, $validated['code'])) {
            throw ValidationException::withMessages(['code' => __('That code is incorrect or has expired.')]);
        }

        $user->forceFill(['phone_verified_at' => now()])->save();

        return redirect()->intended(route('onboarding.show', absolute: false));
    }

    private function user(Request $request): User
    {
        /** @var User */
        return $request->user();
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
