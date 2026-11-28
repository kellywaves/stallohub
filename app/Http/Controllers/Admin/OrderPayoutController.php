<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\OrderPayoutStatus;
use App\Http\Controllers\Controller;
use App\Models\OrderPayout;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Vendor payouts that need a super-admin: ones a customer reported, ones that failed or must be
 * paid by hand, and transfers still waiting for the provider an hour after they were sent.
 */
final class OrderPayoutController extends Controller
{
    private const int STUCK_AFTER_MINUTES = 60;

    public function index(): Response
    {
        $this->authorize('viewPlatform', OrderPayout::class);

        return Inertia::render('admin/order-payouts/index', [
            'disputed' => $this->list(fn (Builder $query) => $query->where('status', OrderPayoutStatus::Disputed)->oldest('disputed_at')),
            'failed' => $this->list(fn (Builder $query) => $query->where('status', OrderPayoutStatus::Failed)->oldest('updated_at')),
            'flagged' => $this->list(fn (Builder $query) => $query->whereIn('failure_reason', ['paid_twice', 'paid_after_refund'])->latest('updated_at')),
            'stuck' => $this->list(fn (Builder $query) => $query
                ->where(fn (Builder $stuck) => $stuck
                    ->where(fn (Builder $sending) => $sending
                        ->where('status', OrderPayoutStatus::Releasing)
                        ->where('released_at', '<=', now()->subMinutes(self::STUCK_AFTER_MINUTES)))
                    // A refund Paystack never confirmed either way.
                    ->orWhere(fn (Builder $refunding) => $refunding
                        ->where('status', OrderPayoutStatus::Refunded)
                        ->where('resolution', 'refunding')))
                ->oldest('updated_at')),
        ]);
    }

    /**
     * @param  callable(Builder<OrderPayout>): Builder<OrderPayout>  $scope
     * @return list<array<string, mixed>>
     */
    private function list(callable $scope): array
    {
        return $scope(OrderPayout::query())
            ->with(['order:id,order_number,public_token', 'business:id,name,slug,payout_method,payout_bank_name,payout_account_number,payout_account_name', 'payment:id,currency,reference'])
            ->limit(100)
            ->get()
            ->map(fn (OrderPayout $payout): array => [
                'id' => $payout->id,
                'status' => $payout->status->value,
                'provider' => $payout->provider->label(),
                'currency' => $payout->payment->currency,
                'gross' => $payout->gross,
                'commission' => $payout->commission,
                'fee' => $payout->fee,
                'net' => $payout->net,
                'attempts' => $payout->attempts,
                'failure_reason' => $payout->failure_reason,
                'resolution' => $payout->resolution,
                'dispute_note' => $payout->dispute_note,
                'disputed_at' => $payout->disputed_at?->toIso8601String(),
                'released_at' => $payout->released_at?->toIso8601String(),
                'delivered_at' => $payout->delivered_at?->toIso8601String(),
                'order' => ['order_number' => $payout->order->order_number, 'url' => route('public-orders.show', $payout->order->public_token)],
                'business' => [
                    'name' => $payout->business->name,
                    'payout_method' => $payout->business->payout_method?->label(),
                    'payout_provider' => $payout->business->payout_bank_name,
                    'payout_account' => $payout->business->maskedPayoutAccount(),
                    'payout_account_name' => $payout->business->payout_account_name,
                ],
            ])
            ->all();
    }
}
