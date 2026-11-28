<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\OrderPayoutStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Models\Order;
use App\Models\OrderPayout;
use App\Models\Role;
use App\Models\User;
use App\Notifications\OrderPayoutDisputed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * The customer says the order never arrived. The vendor's payout is frozen until a super-admin
 * refunds the customer or pays the vendor. Allowed until the waiting period after delivery ends.
 */
final readonly class ReportOrderNotReceived
{
    public function __construct(private WithinBusinessScope $withinBusiness)
    {
        //
    }

    public static function canBeReported(?OrderPayout $payout): bool
    {
        return $payout !== null
            && $payout->status === OrderPayoutStatus::Held
            && $payout->confirmed_at === null
            && ($payout->release_due_at === null || $payout->release_due_at->isFuture());
    }

    /**
     * @throws InvalidOrderTransition when the payout is no longer held or the waiting period has passed.
     */
    public function handle(Order $order, ?string $note): OrderPayout
    {
        $payout = DB::transaction(function () use ($order, $note): OrderPayout {
            $payout = $order->payout()->lockForUpdate()->first();

            if (! self::canBeReported($payout)) {
                throw new InvalidOrderTransition(__('It is too late to report a problem with this order here. Message the shop or StalloHub support.'));
            }

            $payout->update([
                'status' => OrderPayoutStatus::Disputed,
                'disputed_at' => now(),
                'dispute_note' => filled($note) ? $note : null,
            ]);

            return $payout;
        });

        $admins = $this->withinBusiness->handle(null, fn () => User::role(Role::SUPER_ADMIN)->get());
        Notification::send($admins, new OrderPayoutDisputed($payout));

        return $payout;
    }
}
