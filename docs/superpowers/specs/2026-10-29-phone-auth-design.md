# Phone-first authentication — design

**Date:** 2026-10-29
**Status:** Draft, awaiting approval (builder check done)

## Why

StalloHub serves stall owners and the staff they invite in Ghana. Almost everyone has a phone number. Many don't have an email address they actually check, or have one they set up once and forgot. When an owner adds a staff member, they usually know only the person's **name and phone number**. Authentication that depends on email locks these people out or makes them depend on the owner.

There are **no production users yet**, so the schema can change directly and nobody needs migrating.

## Goals

1. The **phone number is the primary identity**. Email becomes optional.
2. Users can **log in two ways**, both offered on the login screen:
   - phone number + password
   - phone number + 6-digit code sent by SMS (passwordless)
3. A new user must **verify their phone by SMS code before setting up a business**. This replaces email verification as the gate.
4. **Forgot password works by phone**: the user enters their number, receives a code, and sets a new password.
5. **Staff invitations work with name + phone only**. The invite link goes by SMS, and also by email if the owner gave one.
6. SMS is sent through **Arkesel** (the user's provider).

## Non-goals

- Migrating existing users (there are none).
- Changing passkeys or TOTP two-factor authentication. Both stay as they are.
- Phone-based authentication for storefront customers (the `customers` table). This covers `users` only.
- Supporting a second SMS provider or automatic failover.
- WhatsApp or voice delivery of codes.

## Anti-goals (failure even if it "works")

- **Someone can drain the Arkesel balance** by repeatedly requesting codes for any number. Sending must be throttled.
- **Two accounts exist for the same number written differently** (`024…` and `+23324…`). Every number must go through `NormalizePhoneNumber` before any lookup or write.
- **The code-request screen reveals whether a number is registered.** The response must be the same whether or not an account exists.
- **A guessed code lets someone in.** Attempts per code must be limited and codes must expire.
- **Codes are stored in plain text.** Store a hash only.

## Current state (from the codebase)

- `users.phone` is nullable, unique and indexed. `users.phone_verified_at` exists. `users.email` is `NOT NULL UNIQUE`.
- `CreateNewUser` already **requires** phone at registration and normalises it with `App\Actions\NormalizePhoneNumber` (outputs `+233…`, defaulting to GH).
- `config/fortify.php` has `'username' => 'email'`. Login, password reset and the views are all built around email.
- Fortify features enabled: registration, resetPasswords, emailVerification, twoFactorAuthentication, passkeys.
- `User` does **not** implement `MustVerifyEmail`, so the `verified` middleware on `routes/web.php`, `routes/business.php`, `routes/onboarding.php` and `routes/settings.php` currently lets everyone through.
- Invitations: `business_invitations.email` is required and `phone` is optional. `StoreTeamInvitationRequest` requires email, and its duplicate-member check matches on email. `BusinessInvitationNotification` sends mail only. `RegisterUserFromInvitation` sets `email_verified_at` because the link was delivered to that address.
- No SMS integration exists. `config/services.php` has no Arkesel entry.
- Existing login rate limiter: `login`, 5/min keyed by username + IP.

## Decisions made with the user

| Topic | Decision |
|---|---|
| Login methods | Both password and SMS code |
| SMS provider | Arkesel |
| Who signs in | Owners and invited staff, mostly on phones |
| Invitations | Owners usually know only name + phone, so the invite must work without email |
| Verification gate | Phone must be verified by SMS code **before** business setup (onboarding) |
| Existing users | None in production; change the schema directly |
| Admin-created users | Admin enters name + phone (email optional). No password is set and no password is ever sent. The user gets an SMS saying they've been added, signs in with an SMS code, and can set a password later |
| Admin owner invitations | Same rules as staff invites: name + phone required, email optional, link sent by SMS |

## Design

### 1. Identity and schema

- `users.email` becomes **nullable**, still unique. Edit the original `create_users_table` migration; this is safe because nothing is in production.
- `users.phone` becomes **required** (`NOT NULL`), still unique.
- `business_invitations.email` becomes **nullable**. `phone` becomes **required**. Index on `(business_id, phone)`.
- Every phone value goes through `NormalizePhoneNumber` before validation, lookup or storage, in every entry point: register, login, code request, password reset, invitation, profile update.

### 2. Sending SMS (Arkesel)

- `config/services.php` → `arkesel` with `key` and `sender_id` from `.env` (`ARKESEL_API_KEY`, `ARKESEL_SENDER_ID`). Add both to `.env.example`.
- A single action, `SendSms` (`app/Actions`), posts to Arkesel's SMS v2 send endpoint with Laravel's `Http` client. Failures throw so callers can surface "couldn't send, try again".
- Tests use `Http::fake()`. No real SMS is sent in tests or local development. Locally, log the message instead when the API key is unset *(builder's call on mechanism)*.
- **Our app generates and checks the codes.** We use Arkesel only to deliver the SMS, not its OTP API. That keeps the logic testable and independent of the provider.

### 3. One-time codes

A single mechanism serves login, phone verification and password reset.

- 6 numeric digits, valid for **5 minutes**.
- **Stored hashed**, keyed by `(phone, purpose)`, where purpose is one of `login`, `verify`, `reset`. Requesting a new code replaces the old one.
- **Max 5 wrong attempts** per code. After that the code is void and the user must request a new one.
- **Single use**: the code is deleted on success.
- **Throttling** (protects the Arkesel balance):
  - per phone: one send per 60 s, and at most 5 per hour
  - per IP: at most 10 sends per hour
- **No account enumeration**: requesting a login or reset code returns the same "If this number has an account, we've sent a code" response either way, and sends nothing for unknown numbers.
- The SMS text names the app and the purpose, e.g. `Your StalloHub login code is 482913. It expires in 5 minutes. Don't share it.`

Storage (cache vs. a table) is the builder's call. A table gives easier auditing; the cache is simpler.

### 4. Registration

- Fields: name, phone, password, and optional email.
- After the account is created, the user is logged in and a `verify` code is sent automatically. They land on a **"Verify your phone"** screen (code input, resend with countdown, "change number").
- A correct code sets `phone_verified_at`.

### 5. Verification gate

- Replace Fortify's `emailVerification` feature with a `phone.verified` middleware (e.g. `EnsurePhoneIsVerified`). It redirects to the verify-phone screen when `phone_verified_at` is null.
- Apply it wherever `verified` is used today: web, business, onboarding and settings route groups. The verify-phone screen itself, logout, and the code-resend route stay reachable without it.
- Remove the email verification screen and routes.

### 6. Login

On one login screen:

- **Password tab (default):** phone + password. Set Fortify `username` to `phone`, and normalise the input in `Fortify::authenticateUsing()` before the lookup. Existing 2FA challenge and passkey flows keep working.
- **"Send me a code" tab:** phone, then a code screen. A correct code logs the user in and sets `phone_verified_at` if it wasn't already set, because receiving the code proves ownership.
- If the user has TOTP 2FA enabled, **SMS-code login still goes to the 2FA challenge**. The SMS code replaces the password, not the second factor.
- The `login` rate limiter is re-keyed on the normalised phone + IP.

### 7. Forgot password

- Enter phone, receive a `reset` code, enter the code plus a new password on one screen.
- Replace Fortify's email-link reset views and flow with this. `ResetUserPassword` can still do the password write.
- On success, log the user in (or redirect to login; *builder's call*) and mark the phone verified.

### 8. Invitations (staff and business owners)

The rules apply to **both** invitation flows, which share `InviteBusinessMember` → `SendBusinessInvitation` → `BusinessInvitationNotification`:
- staff invites: `StoreTeamInvitationRequest`
- admin owner invites: `OnboardBusinessRequest`, `ChangeBusinessOwnerRequest` / `ChangeBusinessOwnerInvitation`, and the admin UI in `resources/js/components/admin/businesses/onboarding/*` and `change-owner-dialog.tsx`

**Request and delivery**
- `name` and `phone` are required, `email` is optional. Normalise the phone. The duplicate-member check matches on **phone**.
- `BusinessInvitationNotification` sends **SMS always**, and mail too when email is present. The SMS contains the invite link, e.g. `{Owner} invited you to join {Business} on StalloHub: {link}`. Owner invites get owner-flavoured wording.

**Matching an invite to a user** *(my call)*
- Matching moves from email-only to: the user's **verified phone** equals the invite phone, **or** the user's verified email equals the invite email when the invite has one.
- Apply this everywhere matching happens today: `BusinessInvitation::isFor()` and the `forEmail` scope (add a phone equivalent), the pending-invite banner in `HandleInertiaRequests`, `EnsureBusinessOnboarded`, revoking earlier invites in `InviteBusinessMember` (match on phone), the logged-out redirect in `BusinessInvitationController`, and the verification refusal in `AcceptBusinessInvitation` (check phone verification instead of email).

**Registering from an invite** *(my call)*
- `RegisterUserFromInvitation` uses the invitation's phone as the user's phone.
- It sets `phone_verified_at` **only when the invite was sent by SMS alone** (no email on the invite). When the invite also went by email, the link may have been opened from the email. In that case the new user lands on the verify-phone gate and confirms with a code, so a mistyped number can't be claimed. `email_verified_at` is set only when the invite had an email.

**Existing users and resends**
- If an existing user already owns the phone, the invite goes to the existing accept-as-logged-in-user path.
- Resend (team and admin) sends the same channels again. Invite SMS has **its own throttle** *(my call)*: at most 1 per invitation per 60 s and 5 per invitation per day. It is separate from the sign-in code throttle, so resending an invite never blocks the invitee from getting a login or verify code.

### 8a. Admin-created users

- `StoreUserRequest` / `UpdateUserRequest` and the admin user form: `phone` is required (normalised, unique) and `email` is optional.
- **No password is set** (`password` nullable) and none is sent anywhere. `UserWelcomeNotification` stops sending a plain-text password. Instead it sends an SMS (plus mail if email exists) saying they've been added to StalloHub and can log in with their phone number.
- The user signs in with an SMS code. That proves the phone and sets `phone_verified_at`. They can set a password later from settings.
- A user without a password who tries the password tab simply fails to log in. The login screen points them to the code option.
- So: `users.password` becomes **nullable**. Password login must reject users with a null password. Settings → password must let a user with no password **set** one without asking for a "current password".

### 8b. Other notifications to users *(my call)*

`BusinessApplicationReceived`, `BusinessApplicationReviewed` and any other user-facing notifications use **mail when the user has an email, SMS when they don't**. Give the `User` model a single routing helper (e.g. a `preferredChannels()` method or a custom `sms` notification channel backed by `SendSms`) so each notification doesn't decide on its own. Admin-facing notifications (e.g. `BusinessApplicationSubmitted` to admins) are unchanged.

### 9. Profile settings

- Phone can be changed. Changing it sends a `verify` code to the **new** number, and the change takes effect only once the code is entered.
- Email can be added, changed or removed.

## Testing

Feature tests (Pest) cover the behaviour and its important failure modes:

- registration with/without email, the verify gate redirecting, and verification succeeding
- password login with differently formatted numbers resolving to one account
- SMS-code login: success, wrong code, expired code, attempt limit, single use, 2FA still challenged
- the code-request response is identical for known and unknown numbers
- send throttles per phone and per IP
- password reset by code
- invitations without email sending SMS, and acceptance marking the phone verified only for SMS-only invites
- invite matching by verified phone; a user with an unverified matching phone can't accept
- invite resend throttle is independent of the sign-in code throttle
- admin owner invites with phone only
- admin-created user: no password, welcome SMS, first login by code; password login rejected for null password; setting a first password without a current one
- user notifications fall back to SMS when the user has no email
- `SendSms` request shape via `Http::fake()`

Update existing auth and invitation tests that assume email.

## Left to the builder

- Code storage: cache or table.
- Local-dev SMS behaviour (log driver vs. skip).
- Arkesel request and response details: confirm against current Arkesel docs.
- Exact UI layout of the login tabs and code-input component; reuse existing auth components.
- Whether reset success logs the user in or sends them to the login page.
- Whether `SendSms` runs on a queue. Codes are time-sensitive, so sending synchronously is acceptable.
