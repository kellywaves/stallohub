# Paystack + held, automatic vendor payouts — design

Date: 2026-11-27 · Status: approved 2026-11-27 (amended: one active provider at a time)

## Why

Customers have paid online and never received their goods. StalloHub already collects online
payments into its own Moolre wallet, but `BusinessPayoutBalance` makes that money withdrawable the
moment the payment succeeds, so a dishonest vendor can take payment, request a payout and never
deliver. We want the money held until the customer has their order, then released to the vendor
automatically, with no admin in the loop for the normal case. We also want Paystack as a second
way to collect, with either provider switchable from `.env`.

This is two projects, built in this order:

1. **Paystack as a second provider** behind a shared payment layer.
2. **Held payouts**: money is released per order after the customer confirms receipt (or 3 days
   pass), and transferred automatically through the provider that collected it.

## Goals

- Exactly one provider takes new online payments at a time: `PAYMENT_PROVIDER=moolre|paystack` in
  `.env` (empty = online payments off). Customers never choose a provider.
- Every online-paid order holds the vendor's share until it is released.
- Release happens when the customer taps "I received it", or 3 days after the order is marked
  `Delivered` with no report from the customer.
- A customer can tap "I didn't receive it" within those 3 days; this freezes the payout until a
  super-admin either refunds the customer or releases to the vendor.
- On release, the vendor's share (order amount minus platform commission) is transferred
  automatically through the provider that collected the payment.
- Paystack transfer recipients are created once per business and reused.

## Non-goals

- No changes to cash-on-delivery orders: nothing is held, nothing is paid out.
- No Paystack split payments / subaccounts (they settle on Paystack's schedule and can't be held).
  The unused `businesses.paystack_subaccount_code` column is left alone.
- No moving money between the Moolre and Paystack balances.
- No partial refunds, no multi-currency (GHS only, as today).
- No customer accounts: confirmation happens on the existing public order page (`/o/{public_token}`).

## Anti-goals (a failure even if it works)

- A vendor gets paid for an order the customer reported as not received, without an admin decision.
- An honest vendor's money is stuck indefinitely because the customer never tapped anything.
- A payout is sent twice for the same order (retries, duplicate webhooks, concurrent jobs).
- Turning a provider off in `.env` breaks payouts or refunds for orders it already collected.
- Customers are told why a store or payout is held (the fee/dispute details stay private).

## Constraints

- Laravel action pattern (`app/Actions`, single `handle()`), Pest feature tests, Inertia React pages,
  Wayfinder routes.
- Amounts in pesewas internally (`CalculatesMoney`); Paystack also takes pesewas for GHS.
- Webhooks for both providers can arrive late, out of order and more than once. Today
  `ConfirmOnlinePayment` handles this for Moolre (event-id dedupe, `lockForUpdate`, refund flag for
  money that can't be applied); the same guarantees must hold for Paystack and for transfers.
- Paystack: transfers come only from the Paystack balance (`source: "balance"`), OTP for transfers
  must be disabled on the Paystack dashboard, and the account must be approved for transfers.
  Transfer `reference` must be 16–50 chars of `[a-z0-9_-]`. Final status arrives by webhook:
  `transfer.success`, `transfer.failed`, `transfer.reversed`. Webhooks are signed with
  `x-paystack-signature` (HMAC-SHA512 of the raw body using the secret key).
- Moolre: `POST /open/transact/transfer` sends to mobile money or bank; result is decided from
  `status`, `code` and `data.txstatus` (0 pending, 1 success, 2 failed). No recipient object.
- Holding customer funds before passing them on may need Bank of Ghana / provider approval. This is
  a business check for the owner, not a build blocker.

## Approaches considered

1. **Shared payment layer; each provider pays out what it collected.** *(Chosen.)* One interface
   for checkout, verification, refund and transfer; Moolre and Paystack implement it. Each payment
   records its provider and the payout goes through the same one. No balance shuffling; turning one
   off doesn't strand money. Cost: a Moolre transfer integration as well as Paystack's.
2. **Collect with either, always pay out through Paystack.** One payout integration, but every
   Moolre-collected cedi must be topped up into Paystack by hand or payouts fail. Ongoing manual
   work and a standing insufficient-balance risk.
3. **Paystack split payments (subaccounts).** Ruled out: Paystack settles vendors on its own
   schedule, so the money can't be held until the customer confirms.

## Design

### 1. Shared payment layer

- A `PaymentGateway` contract with the operations the app needs: start checkout (returns a URL),
  check a payment, refund a payment, and send a transfer to a business. Paystack additionally
  creates and caches a transfer recipient; Moolre sends to the account details directly.
- Implementations: `Moolre` (wrapping today's `app/Actions/Moolre/*`) and `Paystack` (new, under
  `app/Actions/Paystack/*`), resolved by provider name. `Payment::PROVIDER_MOOLRE` gains a sibling
  `PROVIDER_PAYSTACK` (or both move to a `PaymentProvider` enum — builder's call).
- `StartOrderPayment` takes the chosen provider; `PublicOrderPaymentController` passes it from the
  checkout form and catches a provider-neutral exception instead of `MoolreException`.
- Config: `services.payments.provider` from `PAYMENT_PROVIDER` picks the one active provider
  (replaces `MOOLRE_ENABLED`). `services.paystack` holds `secret_key`, `public_key`, `base_url`.
  "Online payments available" = the active provider is set and configured.
- Switching the active provider stops **new checkouts only** on the old one. Its webhooks, status checks, transfers
  and refunds keep working for payments it already collected, as long as its keys are set.
- Paystack webhook route `POST webhooks/paystack`, signature-verified, deduped by event id the same
  way as Moolre. `charge.success` confirms payments through the same code path as Moolre
  (`ConfirmOnlinePayment` becomes provider-neutral, fed normalised data by each provider).

### 2. Held payouts

**New record: one order payout per online-paid order** (new table, e.g. `order_payouts`):
order, business, payment, provider, gross, commission, net amount, status, timestamps for
delivered/confirmed/released/paid, transfer reference, provider transfer id, failure reason,
dispute fields (reported at, customer note, resolved by, resolved at, resolution).

Statuses:

| Status | Meaning |
|---|---|
| `held` | Paid, not yet released (order not delivered, or inside the 3-day window) |
| `disputed` | Customer tapped "I didn't receive it"; frozen until an admin decides |
| `releasing` | Released; transfer sent, waiting for the provider's final status |
| `paid` | Provider confirmed the transfer |
| `failed` | Transfer failed or was reversed; appears in the admin retry list |
| `refunded` | Admin ruled for the customer; payment refunded, nothing paid out |

Flow:

1. When an online payment succeeds and is applied to its order (not flagged for refund), create the
   order payout as `held`. Commission uses `services.payouts.commission_percent` at that moment.
2. When the order reaches `Delivered`, record `delivered_at` and text the customer their order link
   asking them to confirm. The public order page shows **"I received it"** and
   **"I didn't receive it"** until the payout leaves `held`.
3. **"I received it"** → release now. **3 days after `delivered_at`** with no report → a scheduled
   job releases it. **"I didn't receive it"** → `disputed`, with an optional short note from the
   customer; a super-admin is notified.
4. Release: in one locked transaction move to `releasing` with a unique transfer reference derived
   from the payout id, then call the provider's transfer. A payout already past `held` is never
   released again, so double taps, the job and a retry can't send twice.
5. Provider result (immediate response, webhook, or a status check) moves it to `paid` or `failed`.
   `transfer.reversed` after `paid` moves it back to `failed`.
6. Admin dispute screen: **Refund customer** or **Pay vendor** (→ release as in step 4).
   Refunding depends on the provider: Paystack payments are refunded through Paystack's refund
   API; Moolre has no refund API, so the admin sends the money back outside the app and records the
   reference through the existing `MarkPaymentRefunded` flow. Either way the payout ends `refunded`.
7. Admin failed-payouts list with **Retry** (new transfer reference, same payout).

**Vendor payout details**: reuse the existing `payout_method`, `payout_bank_code`,
`payout_account_number`, `payout_account_name` on businesses. Add `paystack_recipient_code`. It is
created on the first Paystack transfer and cleared whenever `SaveBusinessPayout` changes the
details, so the next transfer creates a fresh one. A business with no payout details: release
still moves the payout to `failed` with reason "no payout details", and the vendor dashboard tells
them to add details; admin retries after.

**Vendor-facing**: the dashboard's payout area shows held, disputed, paid and failed amounts
from order payouts instead of a requestable balance. The vendor no longer requests payouts.

**Orders**: `CompleteOrderIfFulfilled` and the order status flow stay as they are. Holding is
tracked on the order payout, not by changing what `Completed` means.

## Left to the builder

- Exact class names, the gateway resolution mechanism, enum vs constants for providers.
- How the checkout form shows the provider choice when both are on.
- SMS wording for the delivery confirmation and the reminder (if any) before auto-release.
- Whether the release job runs hourly or daily (it must be idempotent either way).
- Sandbox vs live base URLs per provider, following `DisableSandboxInProduction`.

## Decisions from the owner

1. **The vendor pays the provider fees, shown as a breakdown.** Customers pay exactly the
   vendor's price, online or on delivery; there is no fee line at checkout and the amount charged
   still equals the order total, so `ConfirmOnlinePayment`'s amount check is unchanged. On release,
   the vendor's net = order total − StalloHub commission − payment fee, where the payment fee is the
   provider's charge fee plus its transfer fee. Fee rates come from `.env` per provider (e.g.
   `PAYSTACK_FEE_PERCENT`, `PAYSTACK_TRANSFER_FEE`, `MOOLRE_FEE_PERCENT`, `MOOLRE_TRANSFER_FEE`),
   rounded up to the pesewa so StalloHub never comes out short. The order payout stores gross,
   commission, fee and net separately. Vendors see the breakdown in two places: on the product form
   ("Price / Payment fee (online only) / StalloHub commission / You receive", using the enabled
   provider with the highest fee as the estimate), and on every payout. A vendor who wants the
   customer to cover the fee raises their own price; the app never marks prices up.
2. **Nothing has been collected online in production yet.** Switch straight over: the vendor
   "request payout" flow (`RequestPayout`, `BusinessPayoutBalance`, the payout request pages) is
   retired from the UI. The `payout_requests` table and model stay for history; no data migration.
3. **Vendor self-delivery starts the 3 days the same way** when the order is marked `Delivered`.
   The customer's "I didn't receive it" button is the protection against a false `Delivered`.
