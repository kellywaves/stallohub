# Phone-First Authentication Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Make the phone number the primary identity in StalloHub. Support phone + password and passwordless SMS-code login via Arkesel, require phone verification before business setup, and let invitations, admin-created users and notifications work without email.

**Architecture:** Fortify stays for password login, 2FA and passkeys (`username` becomes `phone`). A small one-time-code subsystem (`one_time_codes` table + `IssueOneTimeCode` / `ConsumeOneTimeCode` actions) serves login, verification and reset. A `SendSms` action talks to Arkesel and backs a custom `sms` notification channel. Email verification is replaced by an `EnsurePhoneIsVerified` middleware aliased `phone.verified`.

**Tech Stack:** Laravel 13 / PHP 8.5, Fortify, Inertia v3 + React, Wayfinder, Pest, Arkesel SMS API v2.

**Spec:** `docs/superpowers/specs/2026-10-29-phone-auth-design.md`

## Global Constraints

- Every phone value goes through `App\Actions\NormalizePhoneNumber::handle()` before validation, lookup or storage (output format `+233241234567`).
- One-time codes: 6 numeric digits, valid **5 minutes**, stored **hashed**, max **5** wrong attempts, single use. A new request replaces the previous code for the same `(phone, purpose)`.
- Code send throttles: per phone **1 per 60 s** and **5 per hour**; per IP **10 per hour**.
- Invite SMS throttle (separate): per invitation **1 per 60 s** and **5 per day**.
- Code-request responses are identical for known and unknown numbers. Nothing is sent for unknown numbers (except `verify`, which only targets the logged-in user).
- SMS text format: `Your StalloHub {purpose} code is {code}. It expires in 5 minutes. Don't share it.` where purpose is `login`, `verification` or `password reset`.
- No real SMS in tests (`Http::fake()`). When `services.arkesel.key` is empty, `SendSms` writes the message to the log instead of calling the API.
- No production users: edit the original migrations in place, then `php artisan migrate:fresh --seed` locally.
- Follow `AGENTS.md`: Action classes in `app/Actions` with `handle()`, `php artisan make:*` with `--no-interaction`, run `vendor/bin/pint --dirty --format agent` before each commit, run `php artisan wayfinder:generate` after route changes, and use `bun run build` if Vite can't find a page.
- No new Composer or npm dependencies.

## Review Focus

1. **Numbers in mixed formats** (`024 111 1111`, `0241111111`, `+233 24 111 1111`, `233241111111`) at login, code request, reset and invite must all resolve to the same user. Test: Task 5, `password login accepts any local format`.
2. **A user with no password** (admin-created) using the password tab must get the normal "credentials do not match" error, not a 500 from `Hash::check(null)`. Test: Task 5.
3. **Passwordless users visiting Security settings** must not hit an impossible password-confirm screen. Test: Task 9.
4. **SMS-code login for a user with 2FA** must stop at the 2FA challenge, not log them in. Test: Task 6.
5. **Arkesel failure** (HTTP 5xx or `status != success`) on code request must show "We couldn't send the code. Try again." and must not consume the throttle slot. Test: Task 3.

---

## File Map

| Area | Files |
|---|---|
| Schema | `database/migrations/0001_01_01_000000_create_users_table.php`, `database/migrations/2026_09_30_004219_create_business_invitations_table.php`, new `create_one_time_codes_table` |
| SMS | `config/services.php`, `.env.example`, `app/Actions/SendSms.php`, `app/Notifications/Channels/SmsChannel.php`, `app/Notifications/Messages/SmsMessage.php` |
| Codes | `app/Enums/OneTimeCodePurpose.php`, `app/Models/OneTimeCode.php`, `app/Actions/IssueOneTimeCode.php`, `app/Actions/ConsumeOneTimeCode.php`, `app/Exceptions/SmsDeliveryFailed.php` |
| Verify gate | `app/Http/Middleware/EnsurePhoneIsVerified.php`, `bootstrap/app.php`, `routes/{web,business,onboarding,settings}.php`, `app/Http/Controllers/Auth/PhoneVerificationController.php`, `resources/js/pages/auth/verify-phone.tsx` |
| Login | `config/fortify.php`, `app/Providers/FortifyServiceProvider.php`, `app/Http/Controllers/Auth/LoginCodeController.php`, `resources/js/pages/auth/login.tsx`, `resources/js/pages/auth/login-code.tsx`, `routes/auth.php` (new, required from `web.php`) |
| Reset | `app/Http/Controllers/Auth/PasswordResetCodeController.php`, `resources/js/pages/auth/forgot-password.tsx`, `resources/js/pages/auth/reset-password.tsx` |
| Shared UI | `resources/js/components/one-time-code-input.tsx` |
| Invites | `StoreTeamInvitationRequest`, `OnboardBusinessRequest`, `ChangeBusinessOwnerRequest`, `BusinessInvitation`, `InviteBusinessMember`, `SendBusinessInvitation`, `BusinessInvitationNotification`, `RegisterUserFromInvitation`, `AcceptBusinessInvitation`, `BusinessInvitationController`, `HandleInertiaRequests`, `EnsureBusinessOnboarded`, resend controllers, admin onboarding/change-owner UI, team invite UI |
| Admin users | `StoreUserRequest`, `UpdateUserRequest`, `UserController`, `UserWelcomeNotification`, `resources/js/components/users/*` |
| Settings | `ProfileValidationRules`, `ProfileController`, `PasswordUpdateRequest`, `SecurityController`, `app/Http/Middleware/RequirePasswordIfSet.php`, `resources/js/pages/settings/{profile,security}.tsx` |
| Notifications | `BusinessApplicationReceived`, `BusinessApplicationReviewed` |

---

### Task 1: Schema and factories

**Files:**
- Modify: `database/migrations/0001_01_01_000000_create_users_table.php` (lines 19–25)
- Modify: `database/migrations/2026_09_30_004219_create_business_invitations_table.php`
- Modify: `database/factories/UserFactory.php`, `database/factories/BusinessInvitationFactory.php`
- Modify: `app/Models/User.php`, `app/Models/BusinessInvitation.php` (PHPDoc `@property` nullability)
- Test: `tests/Feature/Auth/UserSchemaTest.php` (new)

**Interfaces:**
- Produces: `users.email` nullable unique; `users.phone` NOT NULL unique; `users.password` nullable; `business_invitations.email` nullable; `business_invitations.phone` NOT NULL with index `(business_id, phone)` and `phone`.
- Produces factory states: `UserFactory::unverified()` sets **`phone_verified_at` => null** (and `email_verified_at` => null); `UserFactory::withoutPassword()` sets `password` => null; `UserFactory::withoutEmail()` sets `email`/`email_verified_at` => null. `BusinessInvitationFactory::withoutEmail()`.
- `UserFactory` phone default: `'+23324'.fake()->unique()->numerify('#######')` (Ghanaian, already normalised).

- [ ] **Step 1: Write the failing test**

```php
test('a user can exist with only a phone number', function (): void {
    $user = User::factory()->withoutEmail()->withoutPassword()->create();

    expect($user->fresh())->email->toBeNull()->password->toBeNull()->phone->toStartWith('+233');
});

test('an invitation can be created without an email', function (): void {
    $invitation = BusinessInvitation::factory()->withoutEmail()->create();

    expect($invitation->fresh()->email)->toBeNull();
});
```

- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Auth/UserSchemaTest.php`. Expected: FAIL (`withoutEmail` undefined / NOT NULL violation).
- [ ] **Step 3: Edit the migrations and factories as listed in Interfaces.** Drop the redundant `->index()` before `->unique()` on phone.
- [ ] **Step 4: Run** `php artisan migrate:fresh --seed && php artisan test --compact tests/Feature/Auth/UserSchemaTest.php`. Expected: PASS.
- [ ] **Step 5: Commit** `feat(auth): make phone the required identity, email and password optional`

---

### Task 2: Arkesel SMS sending and `sms` notification channel

**Files:**
- Modify: `config/services.php`, `.env.example`
- Create: `app/Actions/SendSms.php`, `app/Exceptions/SmsDeliveryFailed.php`, `app/Notifications/Channels/SmsChannel.php`, `app/Notifications/Messages/SmsMessage.php`
- Modify: `app/Providers/AppServiceProvider.php` (register channel), `app/Models/User.php`
- Test: `tests/Feature/SendSmsTest.php`

**Interfaces:**
- Produces: `SendSms::handle(string $phone, string $message): void`. Throws `SmsDeliveryFailed` on non-2xx or a body `status` other than `success`.
- Produces: `config('services.arkesel')` = `['key' => env('ARKESEL_API_KEY'), 'sender_id' => env('ARKESEL_SENDER_ID', 'StalloHub'), 'url' => env('ARKESEL_URL', 'https://sms.arkesel.com/api/v2/sms/send')]`.
- Produces: `SmsMessage` (readonly, `public string $content`). Notifications declare `toSms(object $notifiable): SmsMessage` and use channel `'sms'` (`Notification::extend('sms', ...)` or `SmsChannel::class`).
- Produces: `User::routeNotificationForSms(): string` returns `$this->phone`. Anonymous routes use `Notification::route('sms', $phone)`.

- [ ] **Step 1: Write the failing tests**

```php
test('sms is posted to arkesel with the sender id and international number', function (): void {
    config(['services.arkesel.key' => 'test-key', 'services.arkesel.sender_id' => 'StalloHub']);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'success'])]);

    app(SendSms::class)->handle('+233241111111', 'Hello');

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('api-key', 'test-key')
        && $request['sender'] === 'StalloHub'
        && $request['recipients'] === ['233241111111']
        && $request['message'] === 'Hello');
});

test('a failed arkesel response throws', function (): void {
    config(['services.arkesel.key' => 'test-key']);
    Http::fake(['sms.arkesel.com/*' => Http::response(['status' => 'error', 'message' => 'Insufficient balance'])]);

    app(SendSms::class)->handle('+233241111111', 'Hello');
})->throws(SmsDeliveryFailed::class);

test('sms is logged instead of sent when no api key is configured', function (): void {
    config(['services.arkesel.key' => null]);
    Http::fake();
    Log::spy();

    app(SendSms::class)->handle('+233241111111', 'Hello');

    Http::assertNothingSent();
    Log::shouldHaveReceived('info')->withArgs(fn (string $message): bool => str_contains($message, '+233241111111'));
});
```

- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/SendSmsTest.php`. Expected: FAIL (class not found).
- [ ] **Step 3: Confirm the Arkesel v2 request shape** (header `api-key`, JSON `sender`, `message`, `recipients[]` without `+`) with the Context7 `query-docs` tool or Arkesel's docs. Adjust the test only if the docs differ.
- [ ] **Step 4: Implement `SendSms`, `SmsDeliveryFailed`, `SmsMessage`, `SmsChannel`, register the channel, and add `routeNotificationForSms`.** Use `Http::withHeaders(...)->acceptJson()->timeout(10)->post(...)`.
- [ ] **Step 5: Run** the test again. Expected: PASS.
- [ ] **Step 6: Commit** `feat(sms): send sms through arkesel with an sms notification channel`

---

### Task 3: One-time codes

**Files:**
- Create: `app/Enums/OneTimeCodePurpose.php`, migration `create_one_time_codes_table`, `app/Models/OneTimeCode.php`, `app/Actions/IssueOneTimeCode.php`, `app/Actions/ConsumeOneTimeCode.php`
- Test: `tests/Feature/Auth/OneTimeCodeTest.php`

**Interfaces:**
- Produces: `enum OneTimeCodePurpose: string { case Login = 'login'; case Verify = 'verify'; case Reset = 'reset'; }` with `label(): string` returning `login`, `verification`, `password reset`.
- Produces: table `one_time_codes`: uuid `id`, `phone` string, `purpose` string, `code_hash` string, `attempts` unsignedTinyInteger default 0, `expires_at` timestamp, timestamps; unique `(phone, purpose)`.
- Produces: `IssueOneTimeCode::handle(string $phone, OneTimeCodePurpose $purpose, string $ip): void`. The phone is already normalised. Throws `Illuminate\Http\Exceptions\ThrottleRequestsException` when a limit is hit, and `SmsDeliveryFailed` when sending fails. **Throttle hits are recorded only after a successful send.** Rate limiter keys: `otp-phone-minute:{phone}`, `otp-phone-hour:{phone}`, `otp-ip:{ip}`.
- Produces: `ConsumeOneTimeCode::handle(string $phone, OneTimeCodePurpose $purpose, string $code): bool`. Compares with `Hash::check`, increments `attempts` on a miss, deletes the row on success or when attempts reach 5, and returns false when missing or expired.

- [ ] **Step 1: Write the failing tests** (`Http::fake` Arkesel success in `beforeEach`; capture the code by faking `SendSms` with a spy bound in the container, or read it from the faked request's `message`):
  - `issuing a code sends a 6 digit sms and stores only a hash`: assert the message matches `/^Your StalloHub login code is \d{6}\. It expires in 5 minutes\. Don't share it\.$/` and `code_hash` doesn't equal the code.
  - `a correct code is accepted once`: first `consume` true, second false.
  - `a wrong code is rejected and the code is voided after 5 attempts`: 5 wrong calls, then the correct code returns false.
  - `an expired code is rejected`: `travel(6)->minutes()`.
  - `a new code replaces the previous one`: the old code is false and the new one true.
  - `codes for one purpose cannot be used for another`.
  - `a second code within 60 seconds is throttled`: throws `ThrottleRequestsException`. After `travel(61)->seconds()` it succeeds.
  - `no more than 5 codes per phone per hour` and `no more than 10 codes per ip per hour`.
  - `a failed send does not count against the throttle` (Review Focus 5): fake Arkesel error once, then success. The second issue within 60 s succeeds.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Auth/OneTimeCodeTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement** the enum, migration (`php artisan make:migration create_one_time_codes_table --no-interaction`), model (`make:model OneTimeCode --no-interaction`, `HasUuids`, `expires_at` cast immutable datetime) and both actions. Generate the code with `str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT)`. Use `updateOrCreate` on `(phone, purpose)` to reset attempts.
- [ ] **Step 4: Run** the tests. Expected: PASS.
- [ ] **Step 5: Commit** `feat(auth): add hashed, throttled one-time sms codes`

---

### Task 4: Registration without email and the phone verification gate

**Files:**
- Modify: `app/Actions/Fortify/CreateNewUser.php` (email `nullable`)
- Modify: `config/fortify.php` (remove `Features::emailVerification()`)
- Modify: `app/Providers/FortifyServiceProvider.php` (remove `verifyEmailView`)
- Create: `app/Http/Middleware/EnsurePhoneIsVerified.php`, `app/Http/Controllers/Auth/PhoneVerificationController.php`, `routes/auth.php`, `resources/js/pages/auth/verify-phone.tsx`, `resources/js/components/one-time-code-input.tsx`
- Modify: `bootstrap/app.php` (alias `phone.verified`), `routes/web.php`, `routes/business.php`, `routes/onboarding.php`, `routes/settings.php` (replace `'verified'` with `'phone.verified'`), `resources/js/pages/auth/register.tsx` (email marked optional)
- Delete: `resources/js/pages/auth/verify-email.tsx`, `tests/Feature/Auth/EmailVerificationTest.php`, `tests/Feature/Auth/VerificationNotificationTest.php`
- Test: `tests/Feature/Auth/PhoneVerificationTest.php`, update `tests/Feature/Auth/RegistrationTest.php`

**Interfaces:**
- Consumes: `IssueOneTimeCode`, `ConsumeOneTimeCode`, `OneTimeCodePurpose::Verify`.
- Produces routes (`auth` middleware only): `GET verify-phone` → `phone-verification.show` (renders `auth/verify-phone` with `phone` masked, e.g. `+233 24 ••• 1111`); `POST verify-phone/send` → `phone-verification.send`; `POST verify-phone` → `phone-verification.store` (field `code`).
- Produces: `EnsurePhoneIsVerified` redirects to `phone-verification.show` when `phone_verified_at` is null. Users who are already verified are redirected away from `show` to `dashboard`.
- Produces: the `Registered` event listener (or `RegisterResponse` override) issues a `Verify` code right after registration and redirects to `phone-verification.show`.
- Produces: `<OneTimeCodeInput name="code" />` (6-digit numeric, `inputMode="numeric"`, `autoComplete="one-time-code"`). Tasks 6 and 7 reuse it.

- [ ] **Step 1: Write the failing tests:**
  - `registration works without an email`: post name, phone `024 111 1111`, password. Assert a user with phone `+233241111111` and null email exists, and the response redirects to `phone-verification.show`.
  - `registration sends a verification code`: assert Arkesel was called once for `233241111111`.
  - `unverified users are sent to verify their phone`: `actingAs(User::factory()->unverified()->create())->get(route('onboarding.show'))` → redirect `phone-verification.show`. The same holds for `dashboard`.
  - `a correct code verifies the phone`: `phone_verified_at` is not null, and the user redirects to `onboarding.show`.
  - `a wrong code does not verify`: session has errors `code`.
  - `verified users can reach onboarding`.
  - Update `RegistrationTest` for the new fields and redirect.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Auth/PhoneVerificationTest.php tests/Feature/Auth/RegistrationTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement** everything listed in Files. The verify page has a code input, a "Resend code" button disabled for 60 s with a countdown, and a logout link. A throttled resend shows `Please wait before requesting another code.` on `code`. `SmsDeliveryFailed` shows `We couldn't send the code. Try again.` Run `php artisan wayfinder:generate`.
- [ ] **Step 4: Run** the tests, then `php artisan test --compact` to find other tests broken by the `verified` change. Fix any that relied on email verification. Expected: PASS.
- [ ] **Step 5: Commit** `feat(auth): verify phone by sms code before business setup`

---

### Task 5: Password login by phone

**Files:**
- Modify: `config/fortify.php` (`'username' => 'phone'`, keep `'email' => 'email'`)
- Modify: `app/Providers/FortifyServiceProvider.php` (add `Fortify::authenticateUsing`, and re-key the `login` limiter on the normalised phone)
- Modify: `resources/js/pages/auth/login.tsx` (phone field `type="tel"`, `autoComplete="tel"`; description `Enter your phone number and password to log in`)
- Test: update `tests/Feature/Auth/AuthenticationTest.php`

**Interfaces:**
- Consumes: `NormalizePhoneNumber`.
- Produces: `authenticateUsing(fn (Request $request): ?User)`. It normalises `phone`, finds the user, returns null when `password` is null or `Hash::check` fails, and otherwise returns the user.

- [ ] **Step 1: Write the failing tests** (change all existing `'email' => $user->email` to `'phone' => ...`):
  - `password login accepts any local format`: user phone `+233241111111`. Each of `0241111111`, `024 111 1111`, `+233 24 111 1111` and `233241111111` authenticates (log out between attempts).
  - `a user without a password cannot log in with a password`: `User::factory()->withoutPassword()`, post any password, `assertGuest()` and errors on `phone`.
  - Keep the existing 2FA redirect and rate-limit tests, now using `phone`.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Auth/AuthenticationTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit** `feat(auth): log in with phone number and password`

---

### Task 6: Passwordless SMS-code login

**Files:**
- Create: `app/Http/Controllers/Auth/LoginCodeController.php`, `resources/js/pages/auth/login-code.tsx`
- Modify: `routes/auth.php`, `resources/js/pages/auth/login.tsx` (two tabs: **Password** (default) and **Text me a code**; the code tab posts the phone to `login-code.send`)
- Test: `tests/Feature/Auth/LoginCodeTest.php`

**Interfaces:**
- Consumes: `IssueOneTimeCode`, `ConsumeOneTimeCode`, `OneTimeCodePurpose::Login`, `NormalizePhoneNumber`, `<OneTimeCodeInput>`.
- Produces routes (`guest`): `POST login/code` → `login-code.send` (field `phone`), which stores the normalised phone in session `login_code.phone` and redirects to `login-code.show`; `GET login/code` → `login-code.show` (redirects to `login` when there's no session phone); `POST login/code/verify` → `login-code.store` (fields `code`, `remember`).
- Behaviour: `send` issues a code **only if** a user with that phone exists. Either way it redirects with the same flash status `If this number has an account, we've sent a code to it.` On success, `store` sets `phone_verified_at` if null. If `$user->hasEnabledTwoFactorAuthentication()`, it puts `login.id` and `login.remember` in the session and redirects to `two-factor.login` without logging in. Otherwise it calls `Auth::login($user, $remember)`, regenerates the session and redirects to `dashboard` (intended).

- [ ] **Step 1: Write the failing tests:**
  - `a code is sent to a registered number`, and `no code is sent to an unknown number but the response is the same`: compare redirect target and flash `status` for both.
  - `a correct code logs the user in` (`assertAuthenticatedAs`).
  - `a correct code marks the phone verified`.
  - `a wrong code does not log in`.
  - `users with two factor are sent to the challenge after a correct code` (Review Focus 4): `assertGuest()`, redirect `two-factor.login`, and session `login.id`.
  - `the code page redirects to login without a pending phone`.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Auth/LoginCodeTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement**, then run `php artisan wayfinder:generate`.
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit** `feat(auth): passwordless login with an sms code`

---

### Task 7: Password reset by SMS code

**Files:**
- Modify: `config/fortify.php` (remove `Features::resetPasswords()`), `app/Providers/FortifyServiceProvider.php` (remove reset views; keep `ResetUserPassword` for its validation rules)
- Create: `app/Http/Controllers/Auth/PasswordResetCodeController.php`
- Rewrite: `resources/js/pages/auth/forgot-password.tsx` (phone field), `resources/js/pages/auth/reset-password.tsx` (code + password + confirmation)
- Modify: `routes/auth.php`, `resources/js/pages/auth/login.tsx` ("Forgot your password?" link now goes to `password.request`)
- Rewrite test: `tests/Feature/Auth/PasswordResetTest.php`

**Interfaces:**
- Consumes: `IssueOneTimeCode`, `ConsumeOneTimeCode`, `OneTimeCodePurpose::Reset`, `ResetUserPassword` (or `PasswordValidationRules::passwordRules()`).
- Produces routes (`guest`), **keeping the names Fortify used** so existing links work: `GET forgot-password` → `password.request`; `POST forgot-password` → `password.email` (stores the phone in session `password_reset.phone` and sends a code only if the user exists, with the same response either way); `GET reset-password` → `password.reset`; `POST reset-password` → `password.update` (fields `code`, `password`, `password_confirmation`).
- Behaviour on success: update the password, set `phone_verified_at` if null, clear the session key, and redirect to `login` with status `Your password has been reset. You can now log in.` (my call: redirect, don't auto-login, because the user may have 2FA).

- [ ] **Step 1: Write the failing tests:** `reset code is sent to a registered number`; `the response is the same for an unknown number`; `a correct code resets the password` (then a login with the new password succeeds); `a wrong code does not reset`; `a passwordless user can set a password through reset`.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Auth/PasswordResetTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement**, then run `php artisan wayfinder:generate`.
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit** `feat(auth): reset password with an sms code`

---

### Task 8: Invitations by phone (staff and owners)

**Files:**
- Modify requests: `app/Http/Requests/StoreTeamInvitationRequest.php`, `OnboardBusinessRequest.php`, `ChangeBusinessOwnerRequest.php`, `RegisterFromInvitationRequest.php`
- Modify: `app/Models/BusinessInvitation.php` (`isFor`, add `forPhone` scope), `app/Actions/InviteBusinessMember.php`, `SendBusinessInvitation.php`, `RegisterUserFromInvitation.php`, `AcceptBusinessInvitation.php`, `ChangeBusinessOwnerInvitation.php`, `app/Notifications/BusinessInvitationNotification.php`, `app/Http/Controllers/BusinessInvitationController.php`, `ResendTeamInvitationController.php`, `Admin/ResendBusinessInvitationController.php`, `app/Http/Middleware/HandleInertiaRequests.php`, `EnsureBusinessOnboarded.php`
- Modify UI: team invite form under `resources/js/components/team/`, `resources/js/components/admin/businesses/onboarding/*`, `change-owner-dialog.tsx`, `resources/js/pages/invitations/register.tsx` (phone already fixed, email optional)
- Tests: update `tests/Feature/BusinessInvitationTest.php`, `TeamTest.php`, `AdminBusinessOnboardingTest.php`

**Interfaces:**
- Consumes: `SendSms` / `sms` channel, `NormalizePhoneNumber`.
- Produces: `BusinessInvitation::isFor(User $user): bool` is true when (`$user->phone_verified_at` and the phones are equal) **or** (`$this->email`, `$user->email_verified_at`, and the emails are equal case-insensitively).
- Produces: scope `forUser(Builder $query, User $user)` implementing the same rule. Replace every `forEmail(...)` caller with it.
- Request contract: `name` required, `phone` required (normalised in `prepareForValidation`), `email` nullable. The team request's duplicate-member check matches on **phone**. Owner requests rename `owner_phone` to required and `owner_email` to nullable.
- `SendBusinessInvitation`: `Notification::route('sms', $invitation->phone)` plus `->route('mail', $invitation->email)` only when email is set. Before sending, apply invite throttle keys `invite-minute:{invitation id}` (1/60 s) and `invite-day:{invitation id}` (5/day). Throw `ThrottleRequestsException` when over the limit, and have the resend controllers turn it into a toast `Please wait before resending this invitation.`
- `BusinessInvitationNotification::via()` returns `['sms']` plus `'mail'` when the notifiable has a mail route. `toSms()` text: staff `{inviter} invited you to join {business} on StalloHub. Open: {url}`; owner `You've been invited to run {business} on StalloHub. Open: {url}`.
- `RegisterUserFromInvitation`: sets `phone_verified_at` **only when `$invitation->email === null`**; sets `email_verified_at` only when an email exists. If the phone is taken, the existing "log in to accept" path applies (remove the `unclaimedPhone` null fallback, since phone can't be null).
- `AcceptBusinessInvitation`: refuses when `! $invitation->isFor($user)`, and refuses with `Verify your phone number before accepting.` when the user's phone is unverified.

- [ ] **Step 1: Write the failing tests:**
  - `staff can be invited with only a name and phone`: Arkesel called for the normalised number, and no mail sent (`Notification::fake()` / `Mail::fake()` as the existing tests do).
  - `an invite with an email is sent by sms and mail`.
  - `inviting a phone that already belongs to a member is rejected`.
  - `registering from an sms-only invite marks the phone verified`.
  - `registering from an invite with an email leaves the phone unverified` (then the user hits the verify gate).
  - `a user with a matching verified phone sees and can accept the invite`.
  - `a user with a matching but unverified phone cannot accept`.
  - `admins can invite an owner with only a phone`.
  - `resending an invite twice within a minute is throttled`.
  - `resending an invite does not block the invitee's login code` (issue a login code for the same phone right after a resend; it succeeds).
  - Update existing assertions that use `email` as the identity.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/BusinessInvitationTest.php tests/Feature/TeamTest.php tests/Feature/AdminBusinessOnboardingTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement the backend, then the UI forms** (phone field required with a `tel` input, email labelled "Email (optional)").
- [ ] **Step 4: Run** the same tests. Expected: PASS.
- [ ] **Step 5: Commit** `feat(invitations): invite staff and owners by phone with sms delivery`

---

### Task 9: Admin-created users and passwordless accounts in settings

**Files:**
- Modify: `app/Http/Requests/StoreUserRequest.php`, `UpdateUserRequest.php`, `app/Http/Controllers/UserController.php`, `app/Notifications/UserWelcomeNotification.php`, the email template under `resources/views/mail/` if it shows the password, and `resources/js/components/users/*` (user form: phone required, email optional, no password field on create)
- Create: `app/Http/Middleware/RequirePasswordIfSet.php`
- Modify: `routes/settings.php` (`security.edit` uses `RequirePasswordIfSet` instead of `RequirePassword`), `app/Http/Requests/Settings/PasswordUpdateRequest.php`, `resources/js/pages/settings/security.tsx`, `app/Http/Controllers/Settings/SecurityController.php` (pass `hasPassword` prop)
- Tests: update `tests/Feature/UserWelcomeEmailTest.php` (rename to `UserWelcomeTest.php`), `tests/Feature/UserIndexTest.php`, `tests/Feature/Settings/SecurityTest.php`

**Interfaces:**
- `StoreUserRequest`: `name` required, `phone` required (normalised, unique), `email` nullable unique, no `password`. `UpdateUserRequest`: same, but `password` stays optional for admins.
- `UserController::store` creates the user with `password` => null, `phone_verified_at` => null, and notifies `new UserWelcomeNotification()` (**no constructor argument**).
- `UserWelcomeNotification::via()` returns `['sms']`, plus `'mail'` when `$notifiable->email` is set. SMS text: `You've been added to StalloHub. Log in with your phone number at {login url}. We'll text you a code.` The mail contains no password.
- `RequirePasswordIfSet`: passes through when `$request->user()->password === null`, and otherwise delegates to Laravel's `RequirePassword`.
- `PasswordUpdateRequest`: `current_password` is required only when the user has a password.
- `security.tsx`: when `hasPassword` is false, show a **Set a password** form (no current-password field) and hide the 2FA and passkey sections behind the note `Set a password to turn on two-factor authentication and passkeys.` Fortify's 2FA and passkey routes require password confirmation, which needs a password.

- [ ] **Step 1: Write the failing tests:**
  - `admins can create a user with only a name and phone`: the user has a null password, and the welcome SMS was sent without a password in the text.
  - `the welcome mail never contains a password` (user with email).
  - `a passwordless user can open security settings without confirming a password` (Review Focus 3).
  - `a passwordless user can set a first password without a current password`.
  - `a user with a password still needs the current password to change it`.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/UserWelcomeTest.php tests/Feature/UserIndexTest.php tests/Feature/Settings/SecurityTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit** `feat(users): admin-created users sign in by sms code; no emailed passwords`

---

### Task 10: Profile phone change and optional email

**Files:**
- Modify: `app/Concerns/ProfileValidationRules.php` (`email` nullable; add `phoneRules(?string $userId)`), `app/Http/Controllers/Settings/ProfileController.php`, `resources/js/pages/settings/profile.tsx`
- Create: `app/Http/Controllers/Settings/PhoneChangeController.php`
- Modify: `routes/settings.php`
- Test: `tests/Feature/Settings/ProfileUpdateTest.php`

**Interfaces:**
- Consumes: `IssueOneTimeCode`, `ConsumeOneTimeCode`, `OneTimeCodePurpose::Verify`.
- Routes (`auth`, `phone.verified`): `POST settings/phone` → `phone-change.send` (field `phone`; normalise, require it unique and different from the current one, store it in session `phone_change.phone`, and issue a `Verify` code **to the new number**); `PUT settings/phone` → `phone-change.update` (field `code`; on success set `phone` to the pending number and `phone_verified_at` => now).
- `ProfileController::update` no longer changes `phone`; email may be set, changed or cleared (clearing sets `email_verified_at` null).

- [ ] **Step 1: Write the failing tests:** `email can be removed from the profile`; `changing phone sends a code to the new number and does not change it yet`; `a correct code switches the phone`; `a phone already in use is rejected`.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/Settings/ProfileUpdateTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement**, then run `php artisan wayfinder:generate`.
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit** `feat(settings): change phone with sms verification, email optional`

---

### Task 11: User notifications fall back to SMS

**Files:**
- Modify: `app/Models/User.php`, `app/Notifications/BusinessApplicationReceived.php`, `BusinessApplicationReviewed.php`
- Test: update `tests/Feature/BusinessSelfOnboardingTest.php`, `tests/Feature/AdminBusinessReviewTest.php`

**Interfaces:**
- Produces: `User::preferredChannels(): array` returns `['mail']` when `email` is set, else `['sms']`. Notifications to users call `return $notifiable->preferredChannels();` in `via()`. `UserWelcomeNotification` and the invitation notification keep their own explicit channels.
- `toSms()` texts: Received: `We've received your StalloHub application for {business}. We'll text you once it's reviewed.` Reviewed approved: `Good news! {business} is now live on StalloHub.` Reviewed changes requested: `Your StalloHub application for {business} needs changes: {url}`.

- [ ] **Step 1: Write the failing tests:** `an applicant without email is notified by sms when the application is received`; `... when it is reviewed`; `an applicant with email still gets mail`.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/BusinessSelfOnboardingTest.php tests/Feature/AdminBusinessReviewTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit** `feat(notifications): text users who have no email`

---

### Task 12: Clean-up and full verification

- [ ] **Step 1:** Search for remaining email-as-identity assumptions with `grep -rn "->email\b\|'email' =>" app routes resources/js --include=*.php --include=*.tsx`, and fix any that assume a non-null email. Examples: `user-info.tsx` falls back to showing the phone, and seeders give admin users a phone.
- [ ] **Step 2:** `vendor/bin/pint --dirty --format agent`, `bun run build`, `php artisan test --compact tests/Feature/Auth tests/Feature/Settings`. Expected: all pass.
- [ ] **Step 3:** Ask the user to run the full suite (`php artisan test --compact`) and to set `ARKESEL_API_KEY` / `ARKESEL_SENDER_ID` in `.env` for a manual end-to-end check on a real phone.
- [ ] **Step 4: Commit** `chore(auth): remove remaining email-only assumptions`
