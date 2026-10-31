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
 * Records a monthly fee an agent collected. The months paid follow on from the current paid-until
 * date, so a late payment covers the time already used. A paused store goes live again, and the
 * business is texted a receipt it can check the agent against.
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
     * @throws ValidationException when the store has never gone live.
     */
    public function handle(Business $business, User $admin, array $details): SubscriptionPayment
    {
        $payment = DB::transaction(function () use ($business, $admin, $details): SubscriptionPayment {
            Business::query()->whereKey($business->id)->lockForUpdate()->first();
            $business->refresh();

            if ($business->subscription_paid_until === null) {
                throw ValidationException::withMessages([
                    'amount' => __('This store has not gone live yet, so no fee is due.'),
                ]);
            }

            $coversFrom = $business->subscription_paid_until;
            $coversUntil = $coversFrom->addMonthsNoOverflow($details['months']);

            $payment = $business->subscriptionPayments()->create([
                ...$details,
                'recorded_by' => $admin->id,
                'currency' => $business->currency ?? 'GHS',
                'covers_from' => $coversFrom,
                'covers_until' => $coversUntil,
            ]);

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
