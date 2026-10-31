<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BusinessStatus;
use App\Enums\SubscriptionPaymentMethod;
use App\Models\Business;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Notifications\SubscriptionPaymentReceived;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Records a monthly fee a business paid. The months paid follow on from the current paid-until
 * date, so a late payment covers the time already used; a fee paid during review starts counting
 * when the store goes live. A paused store goes live again, and the business is texted a receipt.
 */
final readonly class RecordSubscriptionPayment
{
    public function __construct(private TextBusiness $textBusiness)
    {
        //
    }

    /**
     * @param  array{amount: string, months: int, method: SubscriptionPaymentMethod, paid_on: CarbonImmutable, reference?: string|null, note?: string|null}  $details
     *
     * @throws ValidationException when the business isn't selling on StalloHub.
     */
    public function handle(Business $business, User $admin, array $details): SubscriptionPayment
    {
        $payment = DB::transaction(function () use ($business, $admin, $details): SubscriptionPayment {
            Business::query()->whereKey($business->id)->lockForUpdate()->first();
            $business->refresh();

            if ($business->subscription_paid_until === null && in_array($business->status, [BusinessStatus::Rejected, BusinessStatus::Inactive, BusinessStatus::Suspended], true)) {
                throw ValidationException::withMessages([
                    'amount' => __('This business is not selling on StalloHub, so no fee is due.'),
                ]);
            }

            // Paid before going live: the months start counting the day the store goes live.
            $coversFrom = $business->subscription_paid_until;
            $coversUntil = $coversFrom?->addMonthsNoOverflow($details['months']);

            $payment = $business->subscriptionPayments()->create([
                ...$details,
                'recorded_by' => $admin->id,
                'currency' => config('app.subscription.currency'),
                'covers_from' => $coversFrom,
                'covers_until' => $coversUntil,
            ]);

            if ($coversUntil === null) {
                return $payment;
            }

            $business->subscription_paid_until = $coversUntil;

            if ($business->status === BusinessStatus::Paused && $business->subscriptionGraceEndsOn()->gte(now()->startOfDay())) {
                $business->status = BusinessStatus::Active;
            }

            $business->save();

            return $payment;
        });

        $this->textBusiness->handle($business, new SubscriptionPaymentReceived($payment, $business));

        return $payment;
    }
}
