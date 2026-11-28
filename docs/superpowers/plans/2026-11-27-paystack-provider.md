# Paystack as a Second Payment Provider — Implementation Plan (Plan 1 of 2)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Online payments go through exactly one provider at a time, Moolre or Paystack, chosen with `PAYMENT_PROVIDER` in `.env`, behind one provider-neutral payment layer that Plan 2 (held payouts) builds on.

**Architecture:** A `PaymentProvider` enum names the providers and resolves each one's `PaymentGateway` (start checkout, check a payment). Moolre's existing actions are wrapped in `MoolreGateway`; Paystack's are restored from git history (`d754211^`, removed in `e856391`) and wrapped in `PaystackGateway`. Both providers' webhooks and status checks feed one provider-neutral `ConfirmOnlinePayment` through a `PaymentUpdate` value object, so the existing dedupe, locking and refund-flag guarantees apply to both.

**Tech Stack:** Laravel 13 / PHP 8.5, Pest, Inertia v3 + React, Wayfinder, Laravel HTTP client fakes.

**Spec:** `docs/superpowers/specs/2026-11-27-paystack-and-held-payouts-design.md` (section 1, "Shared payment layer"). Section 2 (held payouts) is Plan 2.

## Global Constraints

- Action pattern: business logic in `app/Actions`, one `handle()`; no new top-level `app/` folders (new code goes in `app/Actions/Payments/`, `app/Actions/Paystack/`, `app/Enums/`, `app/Exceptions/`).
- Only one provider is active (`services.payments.provider` from `PAYMENT_PROVIDER`, empty = off); customers never choose. Switching it stops **new checkouts only** on the old provider; its webhooks and status checks keep working for payments it already holds, as long as its keys are set.
- Webhooks can arrive late, out of order and more than once: only the first success counts; a seen event id is ignored; money that can't be applied is flagged `requires_refund`, never lost.
- Paystack webhooks: reject unless `x-paystack-signature` equals HMAC-SHA512 of the raw body with `services.paystack.secret_key` (`hash_equals`).
- Paystack amounts are integer pesewas for GHS; app amounts are decimal strings (`CalculatesMoney::toMinor/fromMinor`).
- Customer-facing provider errors are always the plain message from `customerMessage()`, never the provider's text.
- Vendor-initiated mobile money prompts (`RequestOrderPayment`, `SettleExpiredPaymentRequests`) stay **Moolre-only** in this plan (call: YAGNI; the button already hides when Moolre is off).
- Run `vendor/bin/pint --dirty --format agent` after PHP changes; `bun run build` after adding pages/routes (Wayfinder + Vite manifest).

## Review Focus

1. **Both providers on, customer picks Paystack, Paystack then switched off before the webhook arrives** → the webhook still confirms the payment. (Test in Task 3.)
2. **Paystack webhook delivered twice / webhook and return check both confirm** → order paid once, one success. (Test in Task 3.)
3. **Paystack reports a paid amount different from the order total** (pesewas vs cedis mismatch is the likely bug) → flagged for refund, order not paid; an exact amount like `15000` pesewas for `150.00` matches. (Test in Task 3.)
4. **Checkout posted with a provider that is disabled or unknown** → validation error on `provider`, no payment created. (Test in Task 4.)
5. **Only one provider enabled** → checkout shows no choice and `provider` is optional, defaulting to that one; existing Moolre-only tests pass unchanged. (Tests in Task 4 + full Moolre suite in every task.)

---

### Task 1: `PaymentProvider` enum, `PaymentGateway` contract, Moolre behind it

Pure refactor: behaviour identical, Moolre suite green.

**Files:**
- Create: `app/Enums/PaymentProvider.php`, `app/Actions/Payments/PaymentGateway.php`, `app/Actions/Payments/PaymentUpdate.php`, `app/Actions/Payments/MoolreGateway.php`, `app/Exceptions/PaymentProviderException.php`
- Modify: `app/Exceptions/MoolreException.php` (extend `PaymentProviderException`), `app/Models/Payment.php` (cast `provider` to enum, drop `PROVIDER_MOOLRE`), `app/Models/Business.php:97-102` (`onlinePaymentsEnabled()`), `app/Actions/ConfirmOnlinePayment.php`, `app/Http/Controllers/Webhooks/MoolreWebhookController.php`, `app/Actions/OpenOnlinePayment.php`, `app/Actions/StartOrderPayment.php`, `app/Http/Controllers/Storefront/OnlinePaymentReturnController.php`, `app/Http/Controllers/Storefront/PublicOrderPaymentController.php`, `app/Http/Controllers/Storefront/StorefrontOrderController.php`, `app/Actions/SettleExpiredPaymentRequests.php`, `app/Console/Commands/SettlePaymentRequestsCommand.php`, `app/Actions/BusinessPayoutBalance.php`, `app/Actions/Dashboard/BusinessPayoutSummary.php`, `database/factories/PaymentFactory.php`
- Test: `tests/Feature/MoolrePaymentTest.php`, `tests/Feature/PaymentRequestTest.php`, `tests/Unit/PaymentUpdateTest.php` (new)

**Interfaces:**
- Produces:
  - `enum PaymentProvider: string { case Moolre = 'moolre'; case Paystack = 'paystack'; }` with `label(): string` ("Mobile money" / "Card or mobile money"), `isConfigured(): bool` (keys present — Moolre: existing `Business::moolreConfigured()` + webhook secret; Paystack: `secret_key` set), `isEnabled(): bool` (`services.{value}.enabled` && `isConfigured()`), `gateway(): PaymentGateway` (container-resolved), `static enabled(): list<self>`.
  - `interface PaymentGateway { public function startCheckout(Payment $payment, string $returnUrl, string $customerEmail): string; public function checkPayment(Payment $payment): PaymentUpdate; }` — both `@throws PaymentProviderException`.
  - `final readonly class PaymentUpdate { __construct(public PaymentAttemptStatus $status, public ?string $amount, public ?string $transactionId, public ?string $payer, public array $payload) }` with `static fromMoolre(array $data): self` (txstatus 1→Success, 2→Failed, else Pending; `amount` decimal string as given) and `static fromPaystack(array $data): self` (Task 2).
  - `abstract class PaymentProviderException extends RuntimeException { abstract public function customerMessage(): string; }`
  - `ConfirmOnlinePayment::handle(string $reference, PaymentUpdate $update, string $event, ?string $eventId = null): ?Payment`
  - `OpenOnlinePayment::handle(Order $order, PaymentProvider $provider, array $metadata = []): Payment`
  - `StartOrderPayment::handle(Order $order, PaymentProvider $provider): string`
  - `Business::onlinePaymentsEnabled()` ⇔ `PaymentProvider::enabled() !== []`.

- [ ] **Step 1: Write `tests/Unit/PaymentUpdateTest.php`**

```php
test('moolre statuses map to payment attempt statuses', function (int $txstatus, PaymentAttemptStatus $expected): void {
    expect(PaymentUpdate::fromMoolre(['txstatus' => $txstatus, 'amount' => '150', 'transactionid' => 'T1'])->status)->toBe($expected);
})->with([[1, PaymentAttemptStatus::Success], [2, PaymentAttemptStatus::Failed], [0, PaymentAttemptStatus::Pending]]);
```

- [ ] **Step 2: Run it — expect FAIL (class missing):** `php artisan test --compact tests/Unit/PaymentUpdateTest.php`
- [ ] **Step 3: Add the enum, contract, value object, exception base and `MoolreGateway`** (`startCheckout` → `CreateMoolrePaymentLink` with `route('webhooks.moolre')` as callback; `checkPayment` → `CheckMoolrePayment` + `PaymentUpdate::fromMoolre($result['raw'])`).
- [ ] **Step 4: Switch every call site listed under Files to the new signatures.** `ConfirmOnlinePayment::apply()` reads `$update->status/amount/transactionId/payer` instead of `txstatus`; the "status check that only says pending is not logged" rule becomes `$eventId === null && $update->status === Pending`. Provider filters (`where('provider', PROVIDER_MOOLRE)`) become `whereIn('provider', PaymentProvider::cases())` for balances/summaries and stay `PaymentProvider::Moolre` for the payment-request settle code. Controllers catch `PaymentProviderException`. Callers that don't choose a provider yet pass `PaymentProvider::Moolre` (Task 4 replaces this).
- [ ] **Step 5: Run** `php artisan test --compact tests/Unit/PaymentUpdateTest.php tests/Feature/MoolrePaymentTest.php tests/Feature/PaymentRequestTest.php tests/Feature/PaymentManagementTest.php tests/Feature/StorefrontTest.php` — expect all PASS with no test edits except replacing `Payment::PROVIDER_MOOLRE` references.
- [ ] **Step 6: Pint, then commit** `refactor: put moolre behind a provider-neutral payment gateway`

---

### Task 2: Paystack config, client and gateway

**Files:**
- Restore from `git show d754211^:<path>` and adapt: `app/Actions/Paystack/InitializePaystackTransaction.php`, `app/Actions/Paystack/VerifyPaystackTransaction.php`, `app/Actions/Paystack/DisableTestKeysInProduction.php`, `app/Exceptions/PaystackException.php` (now `extends PaymentProviderException`)
- Create: `app/Actions/Payments/PaystackGateway.php`
- Modify: `config/services.php` (add `paystack` block), `.env.example`, `phpunit.xml` (`PAYSTACK_ENABLED=false`), `app/Providers/AppServiceProvider.php` (restore `Http::paystack()` macro exactly as removed in `e856391`, call `DisableTestKeysInProduction` next to `DisableSandboxInProduction`), `app/Actions/Payments/PaymentUpdate.php` (`fromPaystack`), `tests/Pest.php` (add `configurePaystack(array $overrides = []): void` mirroring `configureMoolre`)
- Test: `tests/Feature/PaystackClientTest.php` (new), `tests/Unit/PaymentUpdateTest.php`

**Interfaces:**
- Consumes: `PaymentGateway`, `PaymentUpdate`, `PaymentProviderException` (Task 1).
- Produces: config keys `services.paystack.{enabled,secret_key,public_key,base_url}`; env `PAYSTACK_ENABLED` (default false), `PAYSTACK_SECRET_KEY`, `PAYSTACK_PUBLIC_KEY`, `PAYSTACK_BASE_URL` (default `https://api.paystack.co`). Do **not** restore `platform_commission_percent` or `customer_email_domain` (commission is `services.payouts.commission_percent`; the email fallback reuses `OpenOnlinePayment::customerEmail()`). `PaystackGateway::startCheckout()` → `POST /transaction/initialize` with `amount` in pesewas, `email`, `reference` = payment reference, `currency`, `callback_url` = return URL, `metadata {order_id, business_id}`; returns `data.authorization_url`. `checkPayment()` → `GET /transaction/verify/{reference}` → `PaymentUpdate::fromPaystack($data)`.
- `PaymentUpdate::fromPaystack(array $data)`: `status` `success`→Success, `failed`/`abandoned`/`reversed`→Failed, anything else→Pending; `amount` = `fromMinor((int) $data['amount'])`; `transactionId` = `(string) $data['id']`; `payer` = `$data['authorization']['mobile_money_number'] ?? $data['customer']['phone'] ?? null`.

- [ ] **Step 1: Add to `PaymentUpdateTest`:** `fromPaystack(['status' => 'success', 'amount' => 15000, 'id' => 42])` → status Success, amount `'150.00'`, transactionId `'42'`; `'abandoned'` → Failed; `'ongoing'` → Pending.
- [ ] **Step 2: Write `PaystackClientTest`:** with `Http::fake()`, `startCheckout` posts `amount: 30000` for a `300.00` payment with the bearer secret key and returns the faked `authorization_url`; a `status: false` response throws `PaystackException` whose `customerMessage()` is `'We could not start the payment. Please try again in a moment.'`; `PaymentProvider::Paystack->isEnabled()` is false with an empty secret key even when `enabled` is true; in production a `sk_test_` key disables Paystack.
- [ ] **Step 3: Run both — expect FAIL.**
- [ ] **Step 4: Implement** (restore files, adapt to the interfaces above).
- [ ] **Step 5: Run both — expect PASS.** Also re-run the Task 1 suites.
- [ ] **Step 6: Pint, commit** `feat: add paystack gateway and config`

---

### Task 3: Paystack webhook and return check

**Files:**
- Create: `app/Http/Controllers/Webhooks/PaystackWebhookController.php` (start from `d754211^` version; drop the refund branch — refunds are Plan 2)
- Modify: `routes/storefront.php` (`Route::post('webhooks/paystack', PaystackWebhookController::class)->name('webhooks.paystack');` next to Moolre's), `bootstrap/app.php:34` (add `'webhooks/paystack'` to `validateCsrfTokens(except: [...])`), `app/Http/Controllers/Storefront/OnlinePaymentReturnController.php` (latest payment of **any** provider; `$payment->provider->gateway()->checkPayment($payment)`; cache key `payment-status-check:{id}`)
- Test: `tests/Feature/PaystackPaymentTest.php` (new; mine the deleted `d754211^:tests/Feature/PaystackPaymentTest.php` for fixtures)

**Interfaces:**
- Consumes: `ConfirmOnlinePayment::handle(string, PaymentUpdate, string, ?string)`, `PaymentUpdate::fromPaystack`, `configurePaystack()`.
- Event id for dedupe: `"{$event}:{$data['id']}"` (Paystack sends no event id header). `charge.success` and `charge.failed` go to `ConfirmOnlinePayment`; every other event is recorded as a `PaymentTransaction` like Moolre's `record()`.

- [ ] **Step 1: Write the failing tests** in `PaystackPaymentTest.php` (helper `paystackWebhook(array $payload, ?string $secret = 'sk_live_x')` signs the raw JSON with HMAC-SHA512):
  - `a signed charge.success webhook marks the order paid` — order `payment_status` Paid, payment Success, `provider_transaction_id` = data id.
  - `a webhook with a bad or missing signature is rejected and changes nothing` — 401, payment still Pending.
  - `the same charge.success delivered twice is applied once` — one Success, `PaymentTransaction` count for that event 1.
  - `the webhook and the return check together still count the payment once`.
  - `an amount in pesewas equal to the order total matches; a short amount is flagged for refund` — `15000` for `150.00` → paid; `14000` → `requires_refund` true, order unpaid.
  - `the webhook still confirms a pending paystack payment after paystack is switched off` (Review Focus 1).
  - `returning from paystack checkout verifies the payment and marks the order paid` — fake `GET /transaction/verify/*`.
- [ ] **Step 2: Run — expect FAIL.**
- [ ] **Step 3: Implement controller, route, return-controller change.**
- [ ] **Step 4: Run `PaystackPaymentTest` and `MoolrePaymentTest` — expect PASS.**
- [ ] **Step 5: Pint, commit** `feat: confirm paystack payments from webhooks and the return page`

---

### Task 4: Customer chooses the provider at checkout

**Files:**
- Modify: `app/Http/Requests/StoreStorefrontOrderRequest.php` (add `provider` rule + `provider(): PaymentProvider`), `app/Http/Controllers/Storefront/StorefrontOrderController.php`, `app/Http/Controllers/Storefront/PublicOrderPaymentController.php` (validate `provider` the same way — extract the rule into one place, e.g. a static on the enum `PaymentProvider::checkoutRule(): array`), `app/Http/Controllers/Storefront/StorefrontController.php` and `app/Http/Controllers/Storefront/PublicOrderController.php` (share `payment_providers: list<array{value: string, label: string}>` from `PaymentProvider::enabled()`), `resources/js/components/storefront/checkout-sheet.tsx`, `resources/js/components/storefront/types.ts`, `resources/js/components/public-order/order-payment.tsx`
- Test: `tests/Feature/PaystackPaymentTest.php`, `tests/Feature/StorefrontTest.php`

**Interfaces:**
- Consumes: `StartOrderPayment::handle(Order, PaymentProvider)` (Task 1).
- Rule: `provider` is `nullable` + `Rule::enum(PaymentProvider::class)->only(PaymentProvider::enabled())`, **required** when paying online and more than one provider is enabled; when null, use the single enabled provider.
- UI: when `payment_providers.length > 1` and the customer picks "Pay online", show one radio per provider with its `label`; otherwise no choice is shown and no `provider` field is sent.

- [ ] **Step 1: Failing tests:**
  - `with both providers on the customer pays through the one they pick` — POST with `provider: 'paystack'` redirects (Inertia location) to the faked Paystack URL; payment `provider` is Paystack.
  - `a checkout naming a disabled or unknown provider is refused` (Review Focus 4) — dataset `['paystack' while only Moolre on, 'stripe']` → session error on `provider`, `Payment::count()` 0.
  - `with both providers on, paying online without choosing one is refused` → error on `provider`.
  - `with one provider on no choice is needed` (Review Focus 5) — Paystack-only config, no `provider` field → Paystack payment.
  - `the store shares only the enabled providers` — Inertia prop `payment_providers` equals `[['value' => 'moolre', 'label' => 'Mobile money']]` when only Moolre is on.
- [ ] **Step 2: Run — expect FAIL.**
- [ ] **Step 3: Implement request rule, controllers, props, React radios.**
- [ ] **Step 4: Run** `PaystackPaymentTest`, `StorefrontTest`, `MoolrePaymentTest` — PASS. `bun run build` succeeds; `npx tsc --noEmit` shows no new errors in touched files.
- [ ] **Step 5: Pint, commit** `feat: let customers choose moolre or paystack at checkout`

---

### Task 5: Copy and admin labels

No new behaviour; no new tests (copy-only per project rules).

**Files:**
- Modify the user-facing text that `e856391` changed from Paystack to Moolre so it names both providers where it describes how online payment works: `resources/js/pages/legal/{help,privacy,refunds,terms}.tsx`, `resources/js/components/welcome/features-section.tsx`, `resources/js/components/site-footer.tsx`, `resources/js/components/payments/payment-detail.tsx`, `resources/js/components/payments/payment-list-card.tsx`, `resources/js/components/orders/order-payments.tsx`, `resources/js/pages/admin/payments/index.tsx`, `resources/js/pages/admin/payment-events/index.tsx`. Use `git show e856391 -- <file>` to see each line that was switched. Payment rows show the provider label instead of a hard-coded "Moolre".

- [ ] **Step 1: Edit copy.** Privacy page lists Paystack as a processor again.
- [ ] **Step 2: `bun run build`; run** `php artisan test --compact tests/Feature/PaymentManagementTest.php` — PASS.
- [ ] **Step 3: Commit** `docs: name both payment providers in public copy`

---

After Task 5: ask the user to run the full suite (`php artisan test --compact`), then write Plan 2 (held payouts) from section 2 of the spec.
