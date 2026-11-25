# Moolre Payments and Manual Payouts Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace Paystack (and its per-business subaccounts) with Moolre as the online payment gateway. An env switch turns it on and off. Vendors are paid out manually after they request a payout.

**Architecture:** All online money now lands in the platform's single Moolre wallet. Customers pay through a Moolre hosted payment link (`/embed/link`), or approve a MoMo prompt that staff send (`/open/transact/payment`). Payments are confirmed by a signed Moolre webhook, with status polling (`/open/transact/status`) as the safety net. Each vendor's balance is worked out from their successful online payments minus the platform commission and minus their payout requests. A super-admin pays each request outside the app and records it. When `MOOLRE_ENABLED=false`, or credentials are missing, every "pay online" entry point disappears and payment on delivery is the only option.

**Tech Stack:** Laravel 13 / PHP 8.5, Inertia v3 + React, Pest, Wayfinder, Laravel HTTP client (`Http::fake` in tests).

**Spec:** this document. Source: the user's request of 2026-11-25 plus the decisions below, and the Moolre docs (https://docs.moolre.com/).

## Decisions (from the user)

- Paystack and subaccounts are removed completely: code, config, env, routes, tests, UI copy and **existing Paystack payment data**.
- Moolre is configured from env. `MOOLRE_ENABLED` turns online payment on or off. When off, payment on delivery is the only option.
- Payouts are manual. Vendors keep and update their payout details, and they **request** payouts.
- Available balance = successful online payments − platform commission % − payouts already requested (pending or paid). Moolre's fee is not deducted from the vendor.
- Refunds are manual. A payment that can't be applied stays flagged "needs refund". A super-admin sends the money back outside the app and marks it refunded with a reference. The Paystack refund API, refund webhooks and the business-side "Refund" button are removed.
- Staff-sent MoMo payment requests stay, on Moolre. If Moolre asks for an OTP (`TP14`), the request fails with "share the order link instead".

## Global Constraints

- Moolre auth goes in headers only: `X-API-USER`, plus `X-API-PUBKEY` for collections and status. Never put keys in the URL or body.
- Every Moolre body carries `accountnumber` (from `MOOLRE_ACCOUNT_NUMBER`), `currency` `"GHS"`, `type` `1`.
- Amounts sent to Moolre are strings with two decimals (`"120.00"`). Never send minor units.
- MoMo channel codes are exactly `"MTN"`, `"TELECEL"`, `"AT"`. The payer number is in local format (`"0241234567"`).
- Payment `reference` is our `externalref` and must be unique per attempt. Reuse the existing `SH-{order_number}-{RANDOM10}` format.
- Moolre `txstatus`: `0` pending, `1` success, `2` failed. These codes mean pending and never failed: `TP11, TP18, PY01, PY02, TR01, TR02, APY10, APY16, ASL06, SYS500`.
- Webhook verification: header `X-Moolre-Signature: t=<unix>,v1=<hex>`. Expect `hash_hmac('sha256', "{$t}.{$rawBody}", MOOLRE_WEBHOOK_SECRET)`, compare with `hash_equals`, and reject if `abs(now - t) > 300`. Dedupe on `X-Moolre-Event-Id`. Never trust `data.secret`.
- Follow `AGENTS.md`: Actions in `app/Actions` with one `handle()`, `final readonly`, `declare(strict_types=1)`, Pest feature tests, and `vendor/bin/pint --dirty --format agent` after PHP edits. Regenerate Wayfinder after route changes (`php artisan wayfinder:generate`).
- Customer-facing copy says "Pay online", never a gateway name. Admin and internal labels may say "Moolre".

## Review Focus

1. **The switch turns off while payments are in flight.** The webhook and status polling must still confirm payments that already exist when `MOOLRE_ENABLED=false`. They are gated on credentials, not on the switch. Tested in Task 3.
2. **The same webhook arrives twice, or a webhook races the redirect-back check.** The order is marked paid once and only one success is recorded. Tested in Task 3.
3. **Two payout requests at once, or a request larger than the balance.** The business row is locked, and the second request fails validation. Tested in Task 6.
4. **A vendor changes payout details after requesting a payout.** The request keeps the details it was made with, and the owner is texted that the details changed. Tested in Tasks 5 and 6.
5. **The callback amount arrives as `"120"`, not `"120.00"`.** It still matches a 120.00 payment. A short payment is flagged for refund and never marks the order paid. Tested in Task 3.

---

## File Map

**Create**
- `app/Actions/Moolre/CreateMoolrePaymentLink.php`, `ChargeMoolreMobileMoney.php`, `CheckMoolrePayment.php`, `DisableSandboxInProduction.php`
- `app/Exceptions/MoolreException.php`
- `app/Actions/OpenOnlinePayment.php` (replaces `OpenPaystackPayment`), `app/Actions/ConfirmOnlinePayment.php` (replaces `ConfirmPaystackPayment`)
- `app/Http/Controllers/Webhooks/MoolreWebhookController.php`, `app/Http/Controllers/Storefront/OnlinePaymentReturnController.php`
- `app/Actions/MarkPaymentRefunded.php`, `app/Http/Controllers/Admin/PaymentRefundController.php`
- `app/Models/PayoutRequest.php`, `app/Enums/PayoutRequestStatus.php`, `database/factories/PayoutRequestFactory.php`, migration `create_payout_requests_table`
- `app/Actions/BusinessPayoutBalance.php`, `app/Actions/RequestPayout.php`, `app/Actions/ProcessPayoutRequest.php`
- `app/Http/Controllers/PayoutRequestController.php` (business), `app/Http/Controllers/Admin/PayoutRequestController.php`, `app/Policies/PayoutRequestPolicy.php`, `app/Http/Requests/StorePayoutRequestRequest.php`, `app/Http/Requests/ProcessPayoutRequestRequest.php`
- `app/Notifications/PayoutRequestProcessed.php`, `app/Notifications/PayoutDetailsChanged.php`
- migration `replace_paystack_with_moolre` (drops columns, deletes Paystack data, adds `payment_transactions.provider_event_id`)
- `resources/js/pages/admin/payout-requests/index.tsx`, `resources/js/components/payouts/payout-request-panel.tsx`
- Tests: `tests/Feature/MoolreClientTest.php`, `MoolrePaymentTest.php`, `PayoutRequestTest.php`, `AdminPayoutRequestTest.php`, `ManualRefundTest.php`

**Delete**
- `app/Actions/Paystack/*`, `app/Actions/OpenPaystackPayment.php`, `ConfirmPaystackPayment.php`, `ApplyPaystackRefundEvent.php`, `RefundPayment.php`
- `app/Exceptions/PaystackException.php`
- `app/Http/Controllers/Webhooks/PaystackWebhookController.php`, `Storefront/PaystackCallbackController.php`, `app/Http/Controllers/PaymentRefundController.php` (business)
- `tests/Feature/PaystackPaymentTest.php` (its scenarios move to `MoolrePaymentTest.php`)
- Generated: `resources/js/actions/.../PaystackCallbackController.ts`, `.../Webhooks/PaystackWebhookController.ts` (regenerated away)

**Modify (main ones)**
- `config/services.php`, `.env.example`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `routes/storefront.php`, `routes/business.php`, `routes/admin.php`, `routes/settings.php`
- `app/Models/Business.php`, `app/Models/Payment.php`, `app/Models/Permission.php`, `app/Policies/PaymentPolicy.php`
- `app/Enums/PayoutMethod.php`, `app/Enums/MobileMoneyNetwork.php`, `app/Enums/PaymentMethod.php`
- `app/Actions/StartOrderPayment.php`, `RequestOrderPayment.php`, `SettleExpiredPaymentRequests.php`, `SaveBusinessPayout.php`, `BusinessApplicationChecklist.php`, `Dashboard/BusinessPayoutSummary.php`, `PlaceStorefrontOrder.php`
- `app/Http/Requests/UpdatePayoutRequest.php`, `Settings/PayoutController.php`, `Onboarding/ApplicationPaymentController.php`
- Frontend: `pages/settings/payouts.tsx`, `pages/onboarding/payment.tsx`, `components/payouts/payout-fields.tsx`, `components/dashboard/payout-summary.tsx`, `components/payments/payment-detail.tsx`, `components/storefront/checkout-sheet.tsx`, `components/public-order/order-payment.tsx`, `components/orders/payment-request-panel.tsx`, `pages/admin/payments/index.tsx`, legal pages, `site-footer.tsx`, `welcome/features-section.tsx`, `types/dashboard.ts`

---

### Task 1: Moolre config, HTTP client and the on/off switch

**Files:**
- Modify: `config/services.php` (replace the `paystack` block), `.env.example`, `app/Providers/AppServiceProvider.php`, `app/Models/Business.php:224-229`
- Create: `app/Actions/Moolre/DisableSandboxInProduction.php`, `app/Exceptions/MoolreException.php`
- Test: `tests/Feature/MoolreClientTest.php`

**Interfaces:**
- Produces: `config('services.moolre.{enabled,base_url,user,public_key,webhook_secret,account_number}')`. `config('services.payouts.commission_percent')` (float, env `PLATFORM_COMMISSION_PERCENT`, default 0) replaces `services.paystack.platform_commission_percent`.
- Produces: `Http::moolre(): PendingRequest`, with base URL, `X-API-USER`, `X-API-PUBKEY`, `acceptJson()` and `timeout(15)`.
- Produces: `Business::onlinePaymentsEnabled(): bool` (static: switch on AND `user`, `public_key`, `account_number` filled) and `Business::moolreConfigured(): bool` (static: credentials only, ignores the switch). `acceptsOnlinePayments()` now returns `self::onlinePaymentsEnabled()`. No payout or subaccount requirement.
- Produces: `MoolreException extends RuntimeException` with `static fromResponse(Response $response, string $fallback): self` (message from `message` in the JSON envelope) and `public ?string $moolreCode`.

- [ ] **Step 1: Write failing tests**
  - `online payments are off when the switch is off`: set `services.moolre.enabled` to `false` with full credentials, then `expect(Business::factory()->create()->acceptsOnlinePayments())->toBeFalse()`.
  - `online payments are on with the switch and credentials and no payout details`: expect `true` for a business with a null `payout_account_number`.
  - `the sandbox host is dropped in production`: `app()->detectEnvironment(fn () => 'production')`, set `base_url` to `https://sandbox.moolre.com`, run `DisableSandboxInProduction`, then `expect(config('services.moolre.enabled'))->toBeFalse()`.
  - `moolre client sends auth headers`: `Http::fake()`, `Http::moolre()->post('/open/transact/status', [])`, then `Http::assertSent` with `X-API-USER` and `X-API-PUBKEY` matching config and a URL starting with the base URL.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/MoolreClientTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.** Env keys: `MOOLRE_ENABLED=false`, `MOOLRE_BASE_URL=https://sandbox.moolre.com`, `MOOLRE_API_USER=`, `MOOLRE_PUBLIC_KEY=`, `MOOLRE_WEBHOOK_SECRET=`, `MOOLRE_ACCOUNT_NUMBER=`, `PLATFORM_COMMISSION_PERCENT=0`. Remove every `PAYSTACK_*` key. Register the macro and call `DisableSandboxInProduction` in `AppServiceProvider::boot()`, replacing `DisableTestKeysInProduction`. That action sets `services.moolre.enabled=false` and logs critical when the host contains `sandbox` in production.
- [ ] **Step 4: Run tests.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: add moolre config and online payments switch`

### Task 2: Moolre API actions

**Files:**
- Create: `app/Actions/Moolre/CreateMoolrePaymentLink.php`, `ChargeMoolreMobileMoney.php`, `CheckMoolrePayment.php`
- Modify: `app/Enums/MobileMoneyNetwork.php` (add `moolreChannel(): string`. Keep the stored values `mtn`/`vod`/`atl` so no data migration is needed.)
- Test: `tests/Feature/MoolreClientTest.php`

**Interfaces:**
- Produces: `CreateMoolrePaymentLink::handle(Payment $payment, string $redirectUrl, string $callbackUrl, string $email): string`. POSTs `/embed/link` with `type:1, amount, email, externalref: reference, currency, accountnumber, reusable:"0", expiration_time: 60, redirect, callback, metadata:{order_id, business_id}`. Returns `data.authorization_url`. Throws `MoolreException` unless `status === 1` and the URL is present.
- Produces: `ChargeMoolreMobileMoney::handle(Payment $payment, string $localPhone, MobileMoneyNetwork $network): string`. POSTs `/open/transact/payment` with header `Idempotency-Key: reference` and body `type:1, channel, currency, payer, amount, externalref, accountnumber`. Returns the Moolre `code`. `TR099` means the prompt was sent. A pending code from the Global Constraints list is returned as-is. `TP14` throws `MoolreException` with `moolreCode = 'TP14'`. Any other `status === 0` throws.
- Produces: `CheckMoolrePayment::handle(string $reference): array{txstatus: int, amount: string|null, transactionid: string|null, raw: array<string, mixed>}`. POSTs `/open/transact/status` with `type:1, idtype:"1", id: reference, accountnumber`. Throws `MoolreException` on transport or `status === 0` errors.
- Produces: `MobileMoneyNetwork::moolreChannel()`: Mtn→`MTN`, Telecel→`TELECEL`, AirtelTigo→`AT`.

- [ ] **Step 1: Write failing tests**, one per action, using `Http::fake` with Moolre envelopes:
  - The link returns the `authorization_url` and the sent body has `amount === "120.00"` and `externalref === $payment->reference`.
  - The charge sends `channel === "TELECEL"` for `vod` and the `Idempotency-Key` header, and returns `"TR099"`.
  - The charge throws with `moolreCode === 'TP14'` when Moolre answers `{"status":0,"code":"TP14"}`.
  - The status check returns `txstatus 1` from `{"status":1,"code":"SS01","data":{"txstatus":1,"amount":"120.00","transactionid":"31772290"}}`.
- [ ] **Step 2: Run** them. Expected: FAIL (classes missing).
- [ ] **Step 3: Implement** the three actions and the enum method.
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: add moolre collection, link and status actions`

### Task 3: Online checkout, confirmation and webhook on Moolre

**Files:**
- Create: `app/Actions/OpenOnlinePayment.php`, `app/Actions/ConfirmOnlinePayment.php`, `app/Http/Controllers/Webhooks/MoolreWebhookController.php`, `app/Http/Controllers/Storefront/OnlinePaymentReturnController.php`, migration `replace_paystack_with_moolre`
- Modify: `app/Actions/StartOrderPayment.php`, `app/Models/Payment.php` (`PROVIDER_MOOLRE = 'moolre'` replaces `PROVIDER_PAYSTACK`; rewrite `chargeDetails()`), `app/Models/PaymentTransaction.php`, `routes/storefront.php`, `bootstrap/app.php`
- Delete: `OpenPaystackPayment.php`, `ConfirmPaystackPayment.php`, `PaystackWebhookController.php`, `PaystackCallbackController.php`, `tests/Feature/PaystackPaymentTest.php`
- Test: `tests/Feature/MoolrePaymentTest.php` (port the still-relevant scenarios from `PaystackPaymentTest.php` before deleting it)

**Interfaces:**
- Consumes: Task 2 actions, `Business::moolreConfigured()`.
- Produces: `OpenOnlinePayment::handle(Order $order, array $metadata = []): Payment`. Same rules as before, `provider = 'moolre'`. Its `customerEmail(Order)` is public, because Moolre also wants an email. It uses the `MOOLRE_CUSTOMER_EMAIL_DOMAIN` env key (default `customers.stallohub.com`), renamed from the Paystack key.
- Produces: `ConfirmOnlinePayment::handle(string $reference, array $data, string $event, ?string $eventId = null): ?Payment`. `$data` uses Moolre's shape (`txstatus`, `amount`, `transactionid`). It returns early when `$eventId` already exists in `payment_transactions.provider_event_id`. Amounts match when `(int) round((float) $data['amount'] * 100) === self::toMinor($payment->amount)`. `txstatus 2` → Failed. `txstatus 0` → no change. `method` is `MobileMoney` when metadata has `payment_request`, otherwise it stays as it was. Mismatches and closed orders are flagged for refund as before.
- Migration `replace_paystack_with_moolre`:
  - `up()` deletes `payment_transactions` rows whose payment has `provider = 'paystack'` or whose `payment_id` is null.
  - Then it deletes `payments` where `provider = 'paystack'`.
  - It adds a nullable unique `payment_transactions.provider_event_id` string column.
  - It drops `businesses.paystack_subaccount_code` (unique index first) and `businesses.payout_bank_code`.
  - `down()` re-adds the columns only.
- Routes: `POST webhooks/moolre` → `MoolreWebhookController`, named `webhooks.moolre` and CSRF-exempt. `GET public-orders/{order}/payments/return` → `OnlinePaymentReturnController`, named `public-orders.payments.return`. Remove both Paystack routes.
- Webhook: verify per Global Constraints (401 on failure; 200 `OK` for `webhook.test`). For `payment.succeeded`/`payment.failed`, call `ConfirmOnlinePayment` with `data.externalref`. Log unknown events to `payment_transactions`. Do not gate on `MOOLRE_ENABLED`.
- Return controller: ignore the query string. Find the order's latest pending Moolre payment, call `CheckMoolrePayment` and then `ConfirmOnlinePayment(..., 'return.check')`, and flash the same three toasts as today. `MoolreException` → the "still confirming" toast.

- [ ] **Step 1: Write failing tests** in `MoolrePaymentTest.php`:
  - `checkout redirects to the moolre link`: posting the public order payment redirects to the faked `authorization_url`, and a pending `moolre` payment exists.
  - `checkout is refused when online payments are off`: a 422/validation error, with no HTTP sent.
  - `a signed payment.succeeded webhook marks the order paid`: build the signature with `hash_hmac('sha256', "$t.$body", 'whsec')`.
  - `a webhook with a bad signature or a stale timestamp (t = now-301) is rejected with 401`.
  - `the same event id twice records one success and marks paid once`.
  - `amount "120" matches a 120.00 order; amount "100.00" flags requires_refund and leaves the order unpaid`.
  - `the webhook still confirms a pending payment after MOOLRE_ENABLED is turned off`.
  - `the return page checks status and shows the success toast`.
  - `the paystack migration deletes paystack payments and keeps others` (seed one `paystack` and one `moolre` payment, run the migration's `up()`, assert one row is left).
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement** the actions, controllers, routes, CSRF exception and migration. Rewrite `Payment::chargeDetails()` to return `array{transaction_id: string|null, payer: string|null, network_reference: string|null}`, read from the last successful transaction payload (`transactionid`, `payer`, `thirdpartyref`).
- [ ] **Step 4: Run** `php artisan test --compact tests/Feature/MoolrePaymentTest.php`. Expected: PASS.
- [ ] **Step 5: Commit** `feat: take online payments through moolre`

### Task 4: Staff MoMo payment requests on Moolre

**Files:**
- Modify: `app/Actions/RequestOrderPayment.php`, `app/Actions/SettleExpiredPaymentRequests.php`, `app/Http/Controllers/OrderPaymentRequestController.php`, `resources/js/components/orders/payment-request-panel.tsx`
- Test: `tests/Feature/PaymentRequestTest.php` (swap the Paystack fakes for Moolre ones)

**Interfaces:**
- Consumes: `OpenOnlinePayment`, `ChargeMoolreMobileMoney`, `CheckMoolrePayment`, `ConfirmOnlinePayment`.
- `RequestOrderPayment::handle()` keeps its signature. It throws `MoolreException` instead of `PaystackException`. On `TP14` it marks the payment Failed with `error: 'otp_required'` and rethrows with __('This number needs a one-time code to pay. Share the order link so the customer can pay from their phone.'). The immediate verify after a `success` answer becomes a `CheckMoolrePayment` call only when the code is not `TR099`.
- `SettleExpiredPaymentRequests` uses `CheckMoolrePayment` and `ConfirmOnlinePayment` with `'request.check'`.

- [ ] **Step 1: Update tests:** a prompt is sent with channel `MTN` and the payment stays pending with metadata `payment_request`. `TP14` gives the OTP error message and a Failed payment. An expired request with `txstatus 1` from the status check marks the order paid. An expired request with `txstatus 0` becomes Abandoned. The existing rate-limit and "already waiting" tests are unchanged.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/PaymentRequestTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement.** Remove the Paystack-only `display_text` metadata, and drop its use in `payment-request-panel.tsx`.
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: send momo payment requests through moolre`

### Task 5: Payout details without Paystack

**Files:**
- Modify: `app/Enums/PayoutMethod.php` (remove `paystackType()`), `app/Actions/SaveBusinessPayout.php`, `app/Http/Requests/UpdatePayoutRequest.php`, `app/Http/Controllers/Settings/PayoutController.php`, `app/Http/Controllers/Onboarding/ApplicationPaymentController.php`, `app/Actions/BusinessApplicationChecklist.php`, `app/Models/Business.php` (remove `paystack_subaccount_code` from the docblock and `#[Hidden]`)
- Create: `app/Notifications/PayoutDetailsChanged.php` (sms + mail)
- Delete: `app/Actions/Paystack/` (all of it, including `ListPayoutProviders`, `ListPaystackBanks`, `SavePaystackSubaccount`, `DisableTestKeysInProduction`)
- Frontend: `components/payouts/payout-fields.tsx`, `pages/settings/payouts.tsx` (details section), `pages/onboarding/payment.tsx`
- Test: `tests/Feature/PayoutSettingsTest.php`, `tests/Feature/BusinessSelfOnboardingTest.php`

**Interfaces:**
- `UpdatePayoutRequest` rules:
  - `payout_method`: required, enum.
  - `network`: required_if mobile_money, `Rule::enum(MobileMoneyNetwork::class)`.
  - `bank_name`: required_if bank, string, max:100.
  - `account_number`: required, `/^\d{9,20}$/`.
  - `account_name`: required, string, max:100.
  - Add the accessor `providerName(): string`, which returns the network label or the bank name.
- `SaveBusinessPayout::handle(Business $business, PayoutMethod $method, string $providerName, string $accountNumber, string $accountName): Business` writes `payout_method`, `payout_bank_name` (the provider name), `payout_account_number` and `payout_account_name`. If details already existed and changed, it notifies the business owner with `PayoutDetailsChanged`, showing the masked new account. No external call.
- `BusinessApplicationChecklist::paymentRequired()` returns `Business::onlinePaymentsEnabled()`. `payment` is true when it is not required or `payout_account_number` is filled.
- Page props: drop `providers`, `paystackConfigured` and `is_active`. Add `networks: MobileMoneyNetwork::options()` and `onlinePaymentsEnabled: bool`.

- [ ] **Step 1: Update tests:** saving MoMo details stores the network label as `payout_bank_name` and sends no HTTP. A bank without `bank_name` fails validation. Changing existing details notifies the owner, and first-time setup does not. Users without `business:payouts` get 403 (existing test). The onboarding checklist needs payout details only when online payments are enabled.
- [ ] **Step 2: Run** both test files. Expected: FAIL.
- [ ] **Step 3: Implement** the backend and the two pages. The form becomes: method toggle → network select (MoMo) or bank name text (bank) → account number → account name.
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: store payout details without paystack subaccounts`

### Task 6: Vendor payout balance and payout requests

**Files:**
- Create: `app/Enums/PayoutRequestStatus.php`, `app/Models/PayoutRequest.php`, `database/factories/PayoutRequestFactory.php`, migration `create_payout_requests_table`, `app/Actions/BusinessPayoutBalance.php`, `app/Actions/RequestPayout.php`, `app/Http/Requests/StorePayoutRequestRequest.php`, `app/Http/Controllers/PayoutRequestController.php`, `app/Policies/PayoutRequestPolicy.php`, `resources/js/components/payouts/payout-request-panel.tsx`
- Modify: `routes/settings.php`, `app/Models/Business.php` (`payoutRequests(): HasMany`), `pages/settings/payouts.tsx`
- Test: `tests/Feature/PayoutRequestTest.php`

**Interfaces:**
- `PayoutRequestStatus`: `Pending='pending'`, `Paid='paid'`, `Rejected='rejected'`, with `label()`.
- The `payout_requests` table:
  - `id` uuid, `business_id` fk cascade, `requested_by` fk users nullOnDelete, `processed_by` fk users nullable nullOnDelete.
  - `amount` decimal(15,2), `currency` char 3, `status` string.
  - A snapshot of the payout details: `payout_method`, `provider_name`, `account_number` text (encrypted cast), `account_name`.
  - `reference` nullable, `note` text nullable, `processed_at` nullable, timestamps.
  - An index on `['business_id','status']`.
- `BusinessPayoutBalance::handle(Business $business): array{gross: string, commission: string, requested: string, available: string, commission_percent: float}`:
  - `gross` = sum of `payments.amount` where provider `moolre`, status Success and `requires_refund = false`.
  - `commission` = `round(gross * percent / 100, 2)`.
  - `requested` = sum of payout requests that are Pending or Paid.
  - `available = max(0, gross - commission - requested)`.
  - Use `bcmath`-free cent integers through `CalculatesMoney::toMinor/fromMinor` so there is no float drift.
- `RequestPayout::handle(Business $business, User $requestedBy, string $amount): PayoutRequest`, inside `DB::transaction`:
  - Lock the business row (`lockForUpdate`).
  - Throw a `ValidationException` on `amount` when there are no payout details ("Add payout details first."), when another request is Pending ("You already have a payout request waiting."), when `amount < 1.00`, or when `amount > available`.
  - Snapshot the details and create a Pending request.
- Routes: `POST settings/payouts/requests` → `PayoutRequestController@store` (name `payouts.requests.store`, `throttle:6,1`). Authorization is `business:payouts`.
- The payouts page gets the props `balance` (from the action) and `payoutRequests` (the latest 20: amount, status, label, masked account, reference, note, created/processed dates).

- [ ] **Step 1: Write failing tests:**
  - The balance with 2 successful Moolre payments of 100.00 and 50.00, one flagged-refund payment of 30.00 and a 10% commission is `gross 150.00`, `commission 15.00`, `available 135.00`.
  - A pending request of 35.00 reduces `available` to 100.00.
  - A request above `available` fails on `amount`.
  - A second request while one is pending fails.
  - A request without payout details fails.
  - A successful request snapshots the account, so changing the details afterwards leaves `request->account_number` unchanged.
  - A user without `business:payouts` gets 403.
  - A rejected request no longer counts toward `requested`.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/PayoutRequestTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement** the model, migration, factory (states `pending()`, `paid()`, `rejected()`), actions, controller, policy and UI panel. The panel shows the available balance, an amount input defaulting to available, a submit button and a history list.
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: let vendors request payouts from their online balance`

### Task 7: Admin processes payout requests

**Files:**
- Create: `app/Actions/ProcessPayoutRequest.php`, `app/Http/Controllers/Admin/PayoutRequestController.php`, `app/Http/Requests/ProcessPayoutRequestRequest.php`, `app/Notifications/PayoutRequestProcessed.php`, `resources/js/pages/admin/payout-requests/index.tsx`
- Modify: `routes/admin.php`, `app/Policies/PayoutRequestPolicy.php` (`process(User): bool { return false; }`, so only the super-admin passes via `Gate::before`, as with `PaymentPolicy::viewPlatform`), and the admin nav (wherever `admin.payments.index` is linked)
- Test: `tests/Feature/AdminPayoutRequestTest.php`

**Interfaces:**
- `ProcessPayoutRequest::handle(PayoutRequest $request, User $admin, PayoutRequestStatus $outcome, ?string $reference, ?string $note): PayoutRequest`:
  - Lock the row. Only Pending can change, otherwise throw a `ValidationException`.
  - `Paid` requires a `reference` and `Rejected` requires a `note`.
  - Set `processed_by` and `processed_at`, and notify the business owner (sms + mail) with `PayoutRequestProcessed`.
- Routes: `GET admin/payout-requests` (`admin.payout-requests.index`, filter `?status=`, defaults to pending) and `PUT admin/payout-requests/{payoutRequest}` (`admin.payout-requests.update`, body `status`, `reference`, `note`).
- The page lists business name, amount, full account details (admins need the full number to pay; the model decrypts it), requested by and date. Each row has "Mark paid" (reference) and "Reject" (note) dialogs.

- [ ] **Step 1: Write failing tests:** marking paid stores the reference and notifies the owner (`Notification::fake`). Rejecting needs a note and frees the balance. Processing a non-pending request fails. A business owner (non-super-admin) gets 403 on both routes.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** `php artisan test --compact tests/Feature/AdminPayoutRequestTest.php`. Expected: PASS.
- [ ] **Step 5: Commit** `feat: admin payout request processing`

### Task 8: Manual refunds

**Files:**
- Create: `app/Actions/MarkPaymentRefunded.php`, `app/Http/Controllers/Admin/PaymentRefundController.php`
- Modify: `app/Models/Payment.php` (`canBeRefunded()` drops the `provider_transaction_id` requirement), `app/Models/Permission.php` (remove `payments:refund`), `app/Policies/PaymentPolicy.php` (remove `refund`, add `markRefunded(User): bool { return false; }`), `routes/business.php` (remove the refund route), `routes/admin.php`, `components/payments/payment-detail.tsx` (business: read-only "Refund pending with StalloHub" badge), `pages/admin/payments/index.tsx` (admin: "Mark refunded" dialog)
- Delete: `app/Http/Controllers/PaymentRefundController.php`
- Migration: in the Task 3 migration, or a new one, delete the `payments:refund` permission row (and its role pivots) so roles stay consistent.
- Test: `tests/Feature/ManualRefundTest.php`, and update `tests/Feature/PaymentManagementTest.php`

**Interfaces:**
- `MarkPaymentRefunded::handle(Payment $payment, User $admin, string $reference): Payment`. Locks the row and requires `canBeRefunded()`. Sets `refund_status = Processed`, `refunded_at = now()`, `refund_requested_by` and `refund_requested_at`, and `provider_refund_id = $reference`. Logs a `payment_transactions` row with event `refund.manual`.
- Route: `POST admin/payments/{payment}/refund` → `admin.payments.refund.store`.

- [ ] **Step 1: Write failing tests:** the admin marks a flagged payment refunded and the outstanding count drops to 0. A payment that is not flagged cannot be marked. A business user can no longer `POST payments/{payment}/refund` (the route is gone, so 404/405). `payments:refund` is no longer in `Permission::businessPermissions()`.
- [ ] **Step 2: Run.** Expected: FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** `ManualRefundTest.php` and `PaymentManagementTest.php`. Expected: PASS.
- [ ] **Step 5: Commit** `feat: manual refunds recorded by platform admins`

### Task 9: Dashboard summary, checkout UI and the switch-off experience

**Files:**
- Modify: `app/Actions/Dashboard/BusinessPayoutSummary.php`, `resources/js/types/dashboard.ts`, `components/dashboard/payout-summary.tsx`, `components/dashboard/platform/platform-dashboard.tsx`, `components/storefront/checkout-sheet.tsx`, `components/public-order/order-payment.tsx`, `pages/orders/create.tsx`, `app/Http/Requests/StoreOrderRequest.php:60-76`, `app/Actions/PlaceStorefrontOrder.php`, `app/Enums/PaymentMethod.php` (`Online` label → `'Online'`)
- Test: `tests/Feature/DashboardTest.php`, `tests/Feature/StorefrontTest.php`, `tests/Feature/OrderManagementTest.php`

**Interfaces:**
- `BusinessPayoutSummary::handle()` returns `online_payments_volume`, `commission`, `available_balance`, `pending_payout_amount`, `successful_payments_count`, `outstanding_refunds_count`, `outstanding_refunds_amount`, `payout_account`, `payout_bank`, `payout_method` and `has_payout_configured`. It drops `fees_estimated` and `net_volume` and reuses `BusinessPayoutBalance`.
- The `StoreOrderRequest` error copy becomes __('Online payment is not available right now.').

- [ ] **Step 1: Update tests:** the dashboard shows `available_balance`. With `MOOLRE_ENABLED=false` the storefront props have `accepts_online_payments: false` and a `payOnline` checkout fails with "This shop only takes payment on delivery.". A staff order with method `online` fails while the switch is off.
- [ ] **Step 2: Run** the three files. Expected: FAIL.
- [ ] **Step 3: Implement.** In the UI, hide the "Pay online" option and the public order "Pay now" button when online payments are off.
- [ ] **Step 4: Run.** Expected: PASS.
- [ ] **Step 5: Commit** `feat: payout balance on dashboard and online toggle in checkout`

### Task 10: Remove the remaining Paystack traces

**Files:** everything `grep -rli paystack app routes config database resources/js tests bootstrap .env.example` still lists. Expected: legal pages (`help`, `privacy`, `refunds`, `terms`), `site-footer.tsx`, `welcome/features-section.tsx`, `admin/payment-events/index.tsx`, `onboarding/review.tsx`, `admin/businesses/application-review-card.tsx`, `ListShopDirectory.php`, `ShopDirectoryTest.php`, `PaymentFactory.php` (default provider `moolre`, Moolre-shaped payloads), and `AppServiceProvider` doc comments.

- [ ] **Step 1:** Replace the copy. Legal pages name Moolre as the payment processor. Refunds copy says refunds are handled by StalloHub manually. Privacy copy lists Moolre as a processor.
- [ ] **Step 2:** Run `php artisan wayfinder:generate` and `bun run build`. Expected: no TS errors, and the Paystack TS files are gone.
- [ ] **Step 3:** Run `grep -rli paystack app routes config database/factories resources/js tests bootstrap .env.example`. Expected: no output. Migrations that already ran may still mention Paystack, and that is fine.
- [ ] **Step 4:** Run `vendor/bin/pint --dirty --format agent` and `php artisan test --compact`. Expected: all green.
- [ ] **Step 5: Commit** `chore: remove paystack`

---

## Deployment notes (for the user, not a task)

1. In the Moolre dashboard, create an API Service for the wallet, generate the public key, and set the wallet callback/webhook URL to `https://<domain>/webhooks/moolre`. It must be HTTPS with a public CA cert. Copy the wallet secret into `MOOLRE_WEBHOOK_SECRET`.
2. Set the `MOOLRE_*` keys and `PLATFORM_COMMISSION_PERCENT`. Leave `MOOLRE_ENABLED=false` until a sandbox payment with `0240000111` works end to end.
3. **Before you migrate production:** the Task 3 migration permanently deletes all Paystack payment rows (you chose this). Orders already marked paid stay paid but lose their payment records. Take a DB backup first.
4. Unconfirmed in the Moolre docs, so check in the sandbox: whether sandbox collections use `sandbox.moolre.com` or `api.moolre.com`, and the callback `amount` format (the plan accepts both `"120"` and `"120.00"`).
