# Push Payment Requests — Design

## Intent

Paying for an order should take as little effort from the customer as they want. Today the only
online route is the order link: the customer opens it, goes through Paystack checkout, and pays.
A **push payment request** lets the shop send a mobile money approval prompt straight to the
customer's phone, so the customer only has to enter their MoMo PIN.

Both routes stay available. The push request is a shortcut, not a replacement for the link.

Typical moment: the shop is chatting with a customer on WhatsApp, the customer says "ok, I'm ready
to pay", and a staff member taps a button on the order page.

## Goals

- Staff can send a mobile money prompt for an order's current total from the order page.
- Staff confirm (and can change) the phone number and network before the prompt is sent.
- The order page shows that the prompt is waiting, then updates to paid or failed by itself.
- A push payment is confirmed through the same path as link payments, so "paid" means one thing.

## Non-goals

- Card or bank pushes. Mobile money only.
- Sending prompts automatically (for example on order creation). A person always triggers it.
- Customers triggering a prompt themselves from the public order page.
- Changing the amount at send time. It is always the order's current total.

## Anti-goals (would be a failure even if it technically works)

- A customer is flooded with prompts.
- A push attempt leaves the order in a state the link can no longer pay, or vice versa.
- A number typed into the dialog silently overwrites the customer's saved phone.
- Money collected by a push can be lost (not recorded, or not flagged for refund).

## Decided by the user

- **Who triggers it:** a staff member, by tapping a button on the order page (`orders/show`).
- **Confirm step:** tapping the button opens a small dialog with the phone number and network,
  both editable, before anything is sent.
- **Changed number:** used only for this payment. It is **not** saved to the customer record.

## How it fits the existing code

Current online flow, for reference:

- `App\Actions\StartOrderPayment`: locks the order, checks it can be paid and that the business
  accepts online payments, marks earlier `Pending` attempts `Abandoned`, creates a `Payment`
  (reference `SH-{order_number}-{random}`, provider Paystack, amount = order total), then calls
  `InitializePaystackTransaction` for a hosted checkout with `subaccount` + `bearer: subaccount`.
- `App\Actions\ConfirmPaystackPayment`: applies Paystack's result by reference, from the webhook
  or verification. Idempotent, handles amount mismatch and closed orders by flagging for refund,
  and records the real channel (`mobile_money` → `PaymentMethod::MobileMoney`).
- `ExpireOrder` / `Order` scope already take `Pending` payment attempts into account, so an order
  is not expired while an attempt is in flight.

### Backend

- **New Paystack action** `App\Actions\Paystack\ChargePaystackMobileMoney`, a sibling of
  `InitializePaystackTransaction`: `POST /charge` via `Http::paystack()` with `email`, `amount`
  (minor units), `currency`, `reference`, `subaccount`, `bearer: subaccount`, `metadata`, and
  `mobile_money: { phone, provider }`. Throws `PaystackException` on failure; returns the response
  `data` (status, display_text).
- **New action** `App\Actions\RequestOrderPayment` (name is the builder's call):
  `handle(Order $order, string $phone, MobileMoneyNetwork $network, User $requestedBy): Payment`.
  - Same guards and attempt bookkeeping as `StartOrderPayment`. Pull the shared part (lock,
    guards, abandon older pending attempts, create `Payment`, customer email fallback) into one
    place both actions use. Don't copy it.
  - Stores on the `Payment` `metadata`: `channel_requested: mobile_money`, `phone`, `network`,
    `requested_by` (user id), and Paystack's `display_text`/initial status.
  - Enforces the anti-spam rule (below).
- **New enum** `App\Enums\MobileMoneyNetwork`: `Mtn = 'mtn'`, `Telecel = 'vod'`,
  `AirtelTigo = 'atl'`, with `label()` and `options()` like the other enums, plus a
  `guessFromPhone(string $phone): ?self` helper based on Ghana prefixes.
- **New controller** `App\Http\Controllers\OrderPaymentRequestController@store`, following the
  one-controller-per-transition convention (`OrderConfirmationController`, etc.). Authorizes
  `update` on the order, validates via a Form Request, calls the action, flashes a toast, and
  returns `back()`. Route name along the lines of `orders.payment-requests.store`.
- **`OrderController@show`:**
  - `actions.can_request_payment` = `can_update && isOpenAndUnpaid && business->acceptsOnlinePayments()`.
  - Expose the prefilled phone and guessed network for the dialog (customer phone,
    `MobileMoneyNetwork::guessFromPhone`), and `networkOptions`.
  - Expose the current pending push attempt, if any (status, phone, network, created_at), so the
    page can show the waiting state.
- **Confirmation:** no new path. `charge.success` hits the existing webhook →
  `ConfirmPaystackPayment`. Failed or abandoned charges already update the attempt's status.

### Paystack behaviour to design around (from the current Paystack docs)

- `POST /charge` with `mobile_money` normally answers `data.status = pay_offline` and a
  `display_text`. The customer approves on their phone.
- The customer has **180 seconds** to approve, after which the network fails the charge.
- The final result arrives via the `charge.success` webhook. If no webhook arrives, use Verify
  Transaction by reference.
- Provider codes for Ghana: `mtn`, `vod` (Telecel), `atl` (AirtelTigo / AT Money).
- The Charge API can also answer with other statuses that need another step (e.g. `send_otp`,
  `failed`). The builder must check the current docs for Ghana networks: if an OTP step is real
  for any network, the dialog collects the code (staff types what the customer reads out) and a
  `submit_otp` call finishes the charge. If not, treat any status other than `pay_offline` /
  `success` as a failure shown to staff.

### Anti-spam rule (builder's call on exact numbers; this is the default)

- Only one pending push attempt per order at a time. Sending a new one is blocked while the
  previous one is younger than ~3 minutes (the 180-second window plus slack).
- Use Laravel rate limiting per order as well (for example 5 push requests per order per hour).

### Stale pending attempts

If neither the webhook nor a status refresh resolves a push attempt, it stays `Pending`. While
the order page is open and a push attempt is pending, the page polls (Inertia polling / partial
reload of the pending-attempt and order props) every few seconds. After the 180-second window,
the server verifies the transaction by reference with `VerifyPaystackTransaction` and applies the
result through `ConfirmPaystackPayment`. This can happen on that reload or in a small scheduled
sweep next to `orders:expire`; the builder chooses which.

### Frontend (`resources/js/pages/orders/show.tsx`)

- A "Request payment" button near the existing share / WhatsApp actions, shown when
  `can_request_payment`.
- **Confirm dialog:**
  - Amount: order total, read-only.
  - Phone: prefilled from the customer, editable, validated as a Ghana mobile number.
  - Network: select, preselected from the prefix. It re-guesses as the phone changes until staff
    pick a network by hand.
  - "Send prompt" submits through the Wayfinder route. Validation errors show inline.
- **Waiting state:** "Waiting for the customer to approve on 0XX XXX XXXX…" with a countdown of
  roughly 3 minutes, plus a way to fall back to sharing the link. Ends as Paid (order page
  refreshes) or Failed / Timed out with "Send again".
- If the customer has no phone, the button still opens the dialog with an empty number.

### Validation

- Phone: required, Ghana mobile number. Normalise to the format Paystack accepts (e.g. `0XXXXXXXXX`).
- Network: required, one of `MobileMoneyNetwork`.
- The order must be open and unpaid, and the business must accept online payments. These are
  checked in the action, which throws `InvalidOrderTransition` like `StartOrderPayment`.

## Tests (Pest, `Http::fake` for Paystack)

- Staff with `update` can send a push. A `Payment` is created with the phone/network in metadata,
  and older pending attempts are abandoned.
- The charge payload has the right amount (minor units), currency, subaccount, bearer, provider, phone.
- The number typed in the dialog is not written to the customer.
- Blocked when: order final, already paid, business not accepting online payments, a recent push
  is still pending, or the user lacks `update`.
- Paystack error → attempt marked `Failed`, staff see an error toast.
- `charge.success` webhook for a push reference marks the order paid through the existing path.
- `MobileMoneyNetwork::guessFromPhone` maps known prefixes and returns `null` for unknown ones.

## Left to the builder

- Exact class, route and prop names.
- How the shared attempt bookkeeping is extracted from `StartOrderPayment`.
- The exact Ghana prefix table for the network guess.
- Polling interval, and whether stale verification runs on reload or as a scheduled sweep.
- Dialog component choice and copy, reusing existing UI components.
