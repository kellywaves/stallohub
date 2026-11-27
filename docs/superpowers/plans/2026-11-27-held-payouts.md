# Held, Automatic Vendor Payouts — Implementation Plan (Plan 2 of 2)

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Money from an online-paid order is held until the customer confirms receipt (or 3 days pass after `Delivered` with no report), then the vendor's net is transferred automatically through the provider that collected it; a customer report freezes it for a super-admin to refund or release.

**Architecture:** One `order_payouts` row per online-paid order tracks the hold (`held → releasing → paid`, or `disputed`, `failed`, `refunded`). `ReleaseOrderPayout` is the single, locked entry point that sends money; the customer's "I received it", an hourly `payouts:release-due` command, admin "Pay vendor" and admin "Retry" all call it. Transfers go through `PaymentProvider::gateway()`, extended with `sendTransfer()`; provider transfer webhooks feed one `ApplyTransferUpdate`.

**Tech Stack:** Laravel 13 / PHP 8.5, Pest, Inertia v3 + React, Wayfinder, HTTP client fakes. Builds on Plan 1 (`PaymentProvider`, `PaymentGateway`, `PaymentUpdate`, `ConfirmOnlinePayment`).

**Spec:** `docs/superpowers/specs/2026-11-27-paystack-and-held-payouts-design.md` — section 2 and "Decisions from the owner".

## Global Constraints

- Waiting period: **3 days** after `delivered_at` (`services.payouts.release_after_days`, env `PAYOUT_RELEASE_AFTER_DAYS`, default 3).
- Vendor pays fees: `net = gross − commission − fee`; `commission = round(gross × services.payouts.commission_percent / 100)`; `fee = ceil(gross × fee_percent / 100) + transfer_fee` for the provider that collected the payment. All in pesewas (`CalculatesMoney`); `net` never below 0. Env: `MOOLRE_FEE_PERCENT`, `MOOLRE_TRANSFER_FEE`, `PAYSTACK_FEE_PERCENT`, `PAYSTACK_TRANSFER_FEE` (fees in cedis, e.g. `1.00`; percents e.g. `1.95`), defaults 0.
- Customers pay exactly the order total; nothing about fees is shown to customers.
- **Never send money twice:** only `ReleaseOrderPayout` sends, under `lockForUpdate`, only from `held`/`disputed`/`failed`; each attempt has a unique transfer reference `po_<payout uuid without dashes>_<attempt>` (lowercase, ≤ 50 chars) reused as the provider idempotency key.
- A payout pays out through the provider that **collected** it, even after `PAYMENT_PROVIDER` switches; transfers need that provider's keys.
- Moolre transfers: `POST /open/transact/transfer` with headers `X-API-USER` + `X-API-KEY` (**private key**, new `MOOLRE_PRIVATE_KEY` → `services.moolre.private_key`) + `Idempotency-Key`; body `type: 1, channel: MTN|TELECEL|AT, currency, amount` (decimal cedis string), `receiver` (local `0…` number), `externalref`, `accountnumber`. Result from `status`/`code`/`data.txstatus` (0 pending, 1 success, 2 failed); final events `payout.succeeded|payout.failed|payout.reversed`.
- Paystack transfers: `POST /transferrecipient` `{type: "mobile_money", name, account_number, bank_code: MTN|VOD|ATL, currency: "GHS"}` → cache `recipient_code` on `businesses.paystack_recipient_code`; `POST /transfer` `{source: "balance", amount (pesewas), recipient, reference, reason}`; events `transfer.success|transfer.failed|transfer.reversed`; refunds `POST /refund {transaction: <payment reference>}`.
- **Bank payout accounts are not transferred automatically** (the app stores only a free-text bank name, no provider bank code): release marks them `failed` with reason `bank_manual`, and the admin pays by hand and records the reference.
- Customer copy never mentions fees, disputes' reasons, or vendors' unpaid fees.
- Action pattern, Pest feature tests, `vendor/bin/pint --dirty --format agent`, `bun run build` after new pages/routes.

## Review Focus

1. **Customer taps "I received it" twice, or taps it while the hourly job releases the same payout** → exactly one transfer sent. (Task 4 test.)
2. **Vendor changes payout details after a Paystack recipient was cached** → next transfer creates a new recipient, never pays the old number. (Task 3 test.)
3. **Provider switched after the order was paid** (Moolre-collected payout, Paystack now active) → transfer still goes through Moolre. (Task 4 test.)
4. **A transfer webhook arrives before the transfer API call returns, or arrives twice, or `reversed` arrives after `success`** → final status is right and nothing is re-sent. (Task 5 test.)
5. **Payment flagged for refund (amount mismatch / closed order)** → no payout row; **COD or manually marked-paid orders** → no payout row. (Task 1 test.)

---

### Task 1: The order payout record, created when online money lands

**Files:**
- Create (`php artisan make:model OrderPayout -mf --no-interaction`): `app/Models/OrderPayout.php`, migration `create_order_payouts_table`, `database/factories/OrderPayoutFactory.php`; `app/Enums/OrderPayoutStatus.php`; `app/Actions/HoldOrderPayout.php`; `app/Actions/CalculatePayoutBreakdown.php`
- Modify: `app/Actions/ConfirmOnlinePayment.php` (after `$this->markPaid->handle($order)` succeeds, call `HoldOrderPayout`), `app/Models/Order.php` (`payout(): HasOne`), `app/Models/Business.php` (`orderPayouts(): HasMany`), `config/services.php` (`fee_percent`, `transfer_fee` under `moolre` and `paystack`; `release_after_days` under `payouts`), `.env.example`
- Test: `tests/Feature/HeldPayoutTest.php` (new)

**Interfaces:**
- Produces:
  - `enum OrderPayoutStatus: string { Held='held'; Disputed='disputed'; Releasing='releasing'; Paid='paid'; Failed='failed'; Refunded='refunded' }` with `label()` and `canBeReleased(): bool` (Held, Disputed, Failed).
  - Table `order_payouts`: `uuid id`, `foreignUuid order_id` (unique), `business_id`, `payment_id`, `string provider`, `decimal(12,2) gross, commission, fee, net`, `string status` (indexed with `release_due_at`), `timestamp delivered_at, release_due_at, confirmed_at, released_at, paid_at` (nullable), `unsignedSmallInteger attempts default 0`, `string transfer_reference` nullable unique, `string provider_transfer_id` nullable, `string failure_reason` nullable, `timestamp disputed_at` nullable, `text dispute_note` nullable, `foreignUuid resolved_by` nullable (users), `timestamp resolved_at` nullable, `string resolution` nullable (`refunded`|`released`), timestamps. Match id/foreign-key style of `payments` table migration.
  - `OrderPayout` casts: `provider` → `PaymentProvider`, `status` → `OrderPayoutStatus`, money `decimal:2`, timestamps `datetime`.
  - `CalculatePayoutBreakdown::handle(string $gross, PaymentProvider $provider): array{gross: string, commission: string, fee: string, net: string}` — formulas in Global Constraints.
  - `HoldOrderPayout::handle(Payment $payment): OrderPayout` — creates the `held` row (provider + breakdown from the payment); if the order is already `Delivered`, sets `delivered_at = now()` and `release_due_at = now() + release_after_days`. Idempotent: returns the existing row for the order.

- [ ] **Step 1: Failing tests in `HeldPayoutTest`:**
  - `a confirmed online payment holds the vendor's net` — `configureMoolre()`, `services.payouts.commission_percent = 5`, `services.moolre.fee_percent = 1.5`, `services.moolre.transfer_fee = '1.00'`; confirm a `300.00` payment via the Moolre webhook (reuse `startMoolreCheckout`/`sendMoolreWebhook`/`moolreCallback` from `MoolrePaymentTest` — move them into `tests/Pest.php` helpers); payout `status` Held, `gross '300.00'`, `commission '15.00'`, `fee '5.50'` (4.50 + 1.00), `net '279.50'`, `release_due_at` null.
  - `the fee rounds up to the pesewa` — `CalculatePayoutBreakdown` on `'100.01'` at 1.95% → fee `'1.96'`.
  - `a payment flagged for refund holds nothing` (short amount) and `orders paid on delivery or marked paid by staff hold nothing` (`MarkOrderPaid` directly) → `OrderPayout::count() === 0`. (Review Focus 5)
  - `a duplicate webhook still holds one payout`.
- [ ] **Step 2: Run** `php artisan test --compact tests/Feature/HeldPayoutTest.php` — FAIL (class missing).
- [ ] **Step 3: Implement** model, migration, enum, actions, config, hook in `ConfirmOnlinePayment::apply()` (same transaction).
- [ ] **Step 4: Run** HeldPayoutTest + `tests/Feature/MoolrePaymentTest.php tests/Feature/PaystackPaymentTest.php` — PASS.
- [ ] **Step 5: Pint, commit** `feat: hold the vendor's net for every online-paid order`

---

### Task 2: Delivery starts the 3 days; the customer confirms or reports

**Files:**
- Create: `app/Actions/StartPayoutWaitingPeriod.php`, `app/Actions/ConfirmOrderReceived.php`, `app/Actions/ReportOrderNotReceived.php`, `app/Notifications/ConfirmOrderReceipt.php` (SMS), `app/Notifications/OrderPayoutDisputed.php` (mail, super-admins), `app/Http/Controllers/Storefront/OrderReceiptController.php`, `app/Http/Requests/ReportOrderNotReceivedRequest.php`, `resources/js/components/public-order/order-receipt.tsx`
- Modify: `app/Actions/AdvanceFulfillment.php` (after the update, when `$step === FulfillmentStatus::Delivered`, call `StartPayoutWaitingPeriod`), `routes/storefront.php` (inside the `o/{order:public_token}` group: `Route::post('receipt', [OrderReceiptController::class, 'store'])->middleware('throttle:10,1')->name('receipt.store');` and `Route::post('receipt/problem', [OrderReceiptController::class, 'problem'])->middleware('throttle:5,1')->name('receipt.problem');`), `app/Http/Controllers/Storefront/PublicOrderController.php` (prop `receipt`), `resources/js/components/public-order/types.ts`, the public order page (`resources/js/pages/public/order.tsx`) to render `order-receipt.tsx`
- Test: `tests/Feature/HeldPayoutTest.php`

**Interfaces:**
- Consumes: `OrderPayout`, `OrderPayoutStatus` (Task 1). `ConfirmOrderReceived` calls `ReleaseOrderPayout` (Task 4) — in this task it only sets `confirmed_at`; Task 4 wires the release call.
- Produces:
  - `StartPayoutWaitingPeriod::handle(Order $order): void` — if the order has a `held` payout without `delivered_at`: set `delivered_at`, `release_due_at = now()->addDays(release_after_days)`, text the customer `ConfirmOrderReceipt` via `TextOrderCustomer`. SMS copy: `":business delivered your order :code. Got it? Confirm here: :link. Not received? Tell us within 3 days from the same link."` (link = `route('public-orders.show', $order->public_token)`).
  - `ConfirmOrderReceived::handle(Order $order): OrderPayout` — allowed only when payout `held` and `delivered_at` set; sets `confirmed_at`. Otherwise `InvalidOrderTransition`.
  - `ReportOrderNotReceived::handle(Order $order, ?string $note): OrderPayout` — allowed only when payout `held` (before or after delivery) and `release_due_at` not passed; sets `disputed`, `disputed_at`, `dispute_note`; notifies super-admins (`User::role(Role::SUPER_ADMIN)` via the same `withinBusiness` helper `SubmitBusinessApplication` uses) with `OrderPayoutDisputed`.
  - Prop `receipt: null | { can_confirm: bool, can_report: bool, state: 'waiting' | 'confirmed' | 'reported' | 'closed', report_until: string|null (ISO) }`; `null` when the order has no payout.
  - UI: when `can_confirm`/`can_report`, two buttons **"I received my order"** and **"I didn't receive it"** (the second opens a short optional note field, max 500 chars). After: "Thanks — the shop will be paid." / "Thanks for telling us. StalloHub will look into it and contact you."

- [ ] **Step 1: Failing tests:**
  - `marking an online-paid order delivered starts the 3 days and texts the customer` — `Notification::fake()`; release_due_at = delivered_at + 3 days; `ConfirmOrderReceipt` sent to the order phone.
  - `marking a cash-on-delivery order delivered changes nothing` — no payout, no SMS.
  - `the customer confirms receipt from the order link` — POST `receipt.store` → `confirmed_at` set; second POST → error toast, nothing changes.
  - `confirming before delivery is refused`.
  - `the customer reports a missing order and super-admins are told` — POST `receipt.problem` with `note` → `disputed`; `OrderPayoutDisputed` sent to super-admins only.
  - `reporting after the 3 days is refused` — `travel(3)->days()->addMinute`.
  - `the order page offers the two buttons only while the payout waits` — Inertia `receipt.can_confirm` true after delivery, `receipt` null for COD.
- [ ] **Step 2: Run** — FAIL.
- [ ] **Step 3: Implement.**
- [ ] **Step 4: Run** HeldPayoutTest + `tests/Feature/OrderFulfillmentTest.php` if it exists (`ls tests/Feature | grep -i fulfil`) — PASS; `bun run build`.
- [ ] **Step 5: Pint, commit** `feat: customers confirm receipt or report a missing order`

---

### Task 3: Provider transfers (Moolre and Paystack)

**Files:**
- Create: `app/Actions/Payments/TransferResult.php`, `app/Actions/Moolre/SendMoolreTransfer.php`, `app/Actions/Paystack/CreatePaystackTransferRecipient.php`, `app/Actions/Paystack/SendPaystackTransfer.php`, `app/Actions/Paystack/RefundPaystackPayment.php`, migration `add_paystack_recipient_code_to_businesses_table`
- Modify: `app/Actions/Payments/PaymentGateway.php` (add `sendTransfer`), `MoolreGateway.php`, `PaystackGateway.php`, `app/Actions/SaveBusinessPayout.php` (clear `paystack_recipient_code` when details change), `config/services.php` + `.env.example` (`MOOLRE_PRIVATE_KEY`), `app/Enums/MobileMoneyNetwork.php` (`paystackBankCode(): string` → `MTN`, `VOD`, `ATL`), `app/Models/Business.php` (`payoutNetwork(): ?MobileMoneyNetwork` from the stored label — extract from `payoutDetails()`)
- Test: `tests/Feature/PayoutTransferTest.php` (new)

**Interfaces:**
- Produces:
  - `final readonly class TransferResult { __construct(public PaymentAttemptStatus $status, public ?string $providerTransferId, public ?string $message) }` (Pending / Success / Failed).
  - `PaymentGateway::sendTransfer(OrderPayout $payout): TransferResult` — `@throws PaymentProviderException` only when the provider couldn't be reached or refused outright; a business with no MoMo payout details → `TransferResult(Failed, null, 'no_payout_details')`; bank method → `TransferResult(Failed, null, 'bank_manual')`.
  - Moolre: `SendMoolreTransfer::handle(OrderPayout $payout, MobileMoneyNetwork $network, string $localNumber): TransferResult` per Global Constraints; final-success codes `TR08, OBGH01, OTGH01`; pending codes `PY01, PY02, PY04, TR01, TR02, TP11, TP18, APY10, APY16, ASL06, IS30, SYS500` or `status` "1" with `txstatus` 0; `PY05`/`txstatus` 2 → Failed. Connection error → Pending (never Failed: the money may have left).
  - Paystack: `CreatePaystackTransferRecipient::handle(Business $business): string` (returns cached code or creates and saves it); `SendPaystackTransfer::handle(OrderPayout $payout, string $recipientCode): TransferResult` — Paystack `data.status` `success` → Success, `pending`/`received`/`otp` → Pending (log critical on `otp`: OTP must be disabled), `failed`/`reversed` → Failed. Connection error → Pending.
  - `RefundPaystackPayment::handle(Payment $payment): string` (Paystack refund id); `@throws PaystackException`.
- [ ] **Step 1: Failing tests (`Http::fake`):**
  - `moolre sends the net to the business's mobile money number with the private key` — business MoMo MTN `0241234567`, net `279.50` → request has `X-API-KEY` private key, `channel 'MTN'`, `amount '279.50'`, `receiver '0241234567'`, `externalref` = payout `transfer_reference`, `Idempotency-Key` = same; `OBGH01` → Success with `transactionid`.
  - `a moolre pending or unreachable transfer is pending, not failed` (dataset: `TR01` response, ConnectionException).
  - `paystack creates the recipient once and reuses it` — two transfers → one `POST /transferrecipient` (`bank_code 'MTN'`, `type 'mobile_money'`), two `POST /transfer` with `amount 27950`, `source 'balance'`.
  - `changing payout details makes the next paystack transfer create a new recipient` (Review Focus 2) — `SaveBusinessPayout` with a new number clears the code; next transfer posts a new recipient with the new number.
  - `bank accounts and missing details are not transferred` → Failed with `bank_manual` / `no_payout_details`, `Http::assertNothingSent()`.
  - `paystack refunds a payment by its reference`.
- [ ] **Step 2: Run** — FAIL. **Step 3: Implement.** **Step 4: Run** PayoutTransferTest + `tests/Feature/PayoutSettingsTest.php` — PASS.
- [ ] **Step 5: Pint, commit** `feat: send vendor payouts through moolre and paystack transfers`

---

### Task 4: Releasing — confirmation, the 3-day job, never twice

**Files:**
- Create: `app/Actions/ReleaseOrderPayout.php`, `app/Console/Commands/ReleaseDuePayoutsCommand.php` (`payouts:release-due`), `app/Notifications/OrderPayoutPaid.php` (to business owners: "You've been paid :net for order :code")
- Modify: `app/Actions/ConfirmOrderReceived.php` (call release after `confirmed_at`), `routes/console.php` (`Schedule::command('payouts:release-due')->hourly()->withoutOverlapping();`)
- Test: `tests/Feature/HeldPayoutTest.php`

**Interfaces:**
- Consumes: `PaymentGateway::sendTransfer` (Task 3), statuses (Task 1).
- Produces: `ReleaseOrderPayout::handle(OrderPayout $payout, ?User $releasedBy = null): OrderPayout` — in a transaction: re-read with `lockForUpdate`; if `! $status->canBeReleased()` return it unchanged; increment `attempts`, set `transfer_reference = 'po_'.str_replace('-', '', $id).'_'.$attempts`, `status Releasing`, `released_at`, `resolved_by/resolution` when `$releasedBy`. Commit, **then** call `$payout->provider->gateway()->sendTransfer($payout)` outside the transaction and apply the result through `ApplyTransferUpdate` (Task 5; until then apply inline: Success → `paid`, `paid_at`, notify owners; Failed → `failed` + `failure_reason`; Pending → stay `releasing`). A thrown `PaymentProviderException` → `failed` with its message.
- Command: releases `held` payouts with `release_due_at <= now()`, `disputed_at` null.
- [ ] **Step 1: Failing tests:**
  - `confirming receipt pays the vendor straight away`.
  - `three days after delivery with no report the vendor is paid` — travel 3 days + run command; one transfer.
  - `a payout is never sent twice` (Review Focus 1) — confirm twice + run command + call `ReleaseOrderPayout` again → `Http::assertSentCount(1)` for the transfer endpoint.
  - `a disputed payout is not released by the job`.
  - `a payout collected through moolre pays out through moolre after switching to paystack` (Review Focus 3).
  - `a failed transfer is kept for an admin to retry` → `failed`, reason stored, owners not notified.
- [ ] **Step 2: Run** — FAIL. **Step 3: Implement.** **Step 4: Run** HeldPayoutTest + PayoutTransferTest — PASS.
- [ ] **Step 5: Pint, commit** `feat: release held payouts on confirmation or after three days`

---

### Task 5: Transfer webhooks

**Files:**
- Create: `app/Actions/ApplyTransferUpdate.php`
- Modify: `app/Http/Controllers/Webhooks/PaystackWebhookController.php` (`transfer.success|transfer.failed|transfer.reversed` → `ApplyTransferUpdate`, keyed by `data.reference`, event id `"{$event}:{$data['id']}"`), `app/Http/Controllers/Webhooks/MoolreWebhookController.php` (`payout.succeeded|payout.failed|payout.reversed` → same, keyed by `data.externalref`), `app/Actions/ReleaseOrderPayout.php` (use it)
- Test: `tests/Feature/PayoutTransferTest.php`

**Interfaces:**
- Produces: `ApplyTransferUpdate::handle(string $transferReference, PaymentAttemptStatus|'reversed' $outcome, ?string $providerTransferId, string $event, ?string $eventId = null): ?OrderPayout` — logs a `PaymentTransaction` (dedupe by `provider_event_id`, redacted like Plan 1), locks the payout by `transfer_reference`; Success from `releasing`/`failed` → `paid` (+ notify owners once); Failed from `releasing` → `failed`; reversed from `paid`/`releasing` → `failed` with reason `reversed`; anything for an older attempt's reference (reference ≠ current `transfer_reference`) is logged and ignored.
- [ ] **Step 1: Failing tests:** signed `transfer.success` marks paid; same event twice notifies once; `transfer.reversed` after success → failed; webhook before the API response (fake the transfer as `pending`, then webhook success) → paid; Moolre `payout.succeeded` marks paid; a webhook for a superseded attempt reference changes nothing (Review Focus 4).
- [ ] **Step 2–4:** run FAIL → implement → PASS (PayoutTransferTest, HeldPayoutTest, PaystackPaymentTest, MoolrePaymentTest).
- [ ] **Step 5: Pint, commit** `feat: settle payouts from provider transfer webhooks`

---

### Task 6: Super-admin payouts screen — disputes, failures, manual payments

**Files:**
- Create: `app/Http/Controllers/Admin/AdminOrderPayoutController.php`, `app/Actions/RefundDisputedOrder.php`, `app/Actions/MarkOrderPayoutPaidManually.php`, `app/Http/Requests/ResolveOrderPayoutRequest.php`, `resources/js/pages/admin/order-payouts/index.tsx`
- Modify: `routes/admin.php` (inside the admin group: `Route::get('order-payouts', [AdminOrderPayoutController::class, 'index'])->name('order-payouts.index'); Route::post('order-payouts/{orderPayout}/release', …'release')->name('order-payouts.release'); Route::post('order-payouts/{orderPayout}/refund', …'refund')->name('order-payouts.refund'); Route::post('order-payouts/{orderPayout}/paid', …'markPaid')->name('order-payouts.paid');`), admin nav (find where `admin.payout-requests.index` is linked and replace it with `admin.order-payouts.index`)
- Test: `tests/Feature/AdminOrderPayoutTest.php`

**Interfaces:**
- Consumes: `ReleaseOrderPayout` (Pay vendor / Retry), `RefundPaystackPayment`, `MarkPaymentRefunded` (existing, Moolre manual refund).
- Produces:
  - `RefundDisputedOrder::handle(OrderPayout $payout, User $admin, ?string $manualReference): OrderPayout` — only from `disputed`; Paystack → `RefundPaystackPayment`, store id; Moolre → requires `$manualReference`, then `MarkPaymentRefunded`; payout → `refunded`, `resolution 'refunded'`.
  - `MarkOrderPayoutPaidManually::handle(OrderPayout $payout, User $admin, string $reference): OrderPayout` — only from `failed`; → `paid`, `provider_transfer_id = $reference`, notify owners.
  - Index lists three tabs: Disputed (with customer note), Failed (with reason; `bank_manual` shown as "Bank account — pay by hand"), Sending (`releasing` older than 1 hour). Each row: order code, business, net, gross/commission/fee.
- [ ] **Step 1: Failing tests:** super-admin sees the three lists; non-admin gets 403; "Pay vendor" on a disputed payout releases it; "Refund" on a Paystack dispute calls Paystack refund and ends `refunded`; Moolre refund without a reference is refused, with one succeeds; "Retry" on failed sends a new attempt with a new reference; "Mark paid" on `bank_manual` stores the reference and notifies owners; actions on payouts in the wrong state are refused.
- [ ] **Step 2–4:** FAIL → implement → PASS; `bun run build`.
- [ ] **Step 5: Pint, commit** `feat: super-admins resolve disputed and failed payouts`

---

### Task 7: Vendors see the breakdown; manual payout requests retired

**Files:**
- Modify: `app/Actions/Dashboard/BusinessPayoutSummary.php` (from order payouts: `held_amount`, `disputed_amount`, `paid_amount` (range), `failed_count`; drop `available_balance`/`pending_payout_amount`), the dashboard component that renders it (find with `grep -rn "available_balance" resources/js`), `app/Http/Controllers/Settings/PayoutController.php` + `resources/js/pages/settings/payouts.tsx` (remove the request-payout form; add a "Recent payouts" list: order code, status label, gross, commission, fee, net, paid date), `routes/settings.php` (remove `payouts.requests.store`), `app/Http/Controllers/ProductController.php` or the controller rendering `products/form` + `resources/js/pages/products/form.tsx` (breakdown under the price input: "Payment fee (online orders only) − X · StalloHub commission − Y · You receive Z", computed client-side from a `payoutRates: {commission_percent, fee_percent, transfer_fee}` prop for the **active** provider; hidden when online payments are off), admin nav/routes for `admin.payout-requests` (remove the link; keep the page reachable for history)
- Delete nothing: `RequestPayout`, `BusinessPayoutBalance`, `PayoutRequest*` stay (history), but nothing in the UI calls them. Tests that cover the retired request flow (`tests/Feature/PayoutRequestTest.php`) — **ask the user before deleting**; mark the store-route tests skipped with reason "payout requests retired" only if the user agrees, otherwise leave the route in place and just hide the form.
- Test: `tests/Feature/DashboardTest.php`, `tests/Feature/PayoutSettingsTest.php`, product form test file (find with `grep -rln "products/form" tests`)

- [ ] **Step 1: Failing tests:** dashboard summary shows held/disputed/paid amounts from order payouts; settings payouts page lists recent payouts with the breakdown and no request form; product form gets `payoutRates` for the active provider and `null` when online payments are off.
- [ ] **Step 2–4:** FAIL → implement → PASS; `bun run build`; `npx tsc --noEmit` no new errors in touched files.
- [ ] **Step 5: Pint, commit** `feat: show vendors held and paid payouts with the fee breakdown`

---

After Task 7: full suite (`php artisan test --compact`), final whole-branch review, then hand back with the deploy checklist (Paystack: transfers approved + OTP disabled + webhook URL; Moolre: `MOOLRE_PRIVATE_KEY` + wallet webhooks on; fee env values).
