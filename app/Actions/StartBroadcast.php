<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\BroadcastStatus;
use App\Enums\DeliveryStatus;
use App\Enums\SmsCreditReason;
use App\Exceptions\NotEnoughSmsCredits;
use App\Jobs\DeliverBroadcastSms;
use App\Models\Broadcast;
use App\Models\Business;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Sends a scheduled broadcast. Only one run can claim it. The audience is read now, so a customer
 * who opted out after it was scheduled is left out; each person's text is rendered and frozen with
 * its segment count. A business pays the exact total from its SMS credits up front, or the
 * broadcast fails with nobody texted. Without an approved sender ID the business's texts go out as
 * StalloHub and start with the business name. One rate-limited job then sends each text; if they
 * cannot be queued, the broadcast fails and the credits go back.
 */
final readonly class StartBroadcast
{
    public const int MAX_LENGTH = 480;

    public function __construct(
        private BroadcastAudience $audience,
        private RenderBroadcastMessage $render,
        private CountSmsSegments $countSegments,
        private SpendSmsCredits $spendCredits,
        private AddSmsCredits $addCredits,
        private FinishBroadcast $finish,
    ) {
        //
    }

    public function handle(Broadcast $broadcast): void
    {
        try {
            $started = DB::transaction(fn (): bool => $this->claimAndCharge($broadcast));
        } catch (NotEnoughSmsCredits) {
            Broadcast::query()->whereKey($broadcast->id)->where('status', BroadcastStatus::Scheduled)->update([
                'status' => BroadcastStatus::Failed,
                'failure_reason' => Broadcast::INSUFFICIENT_CREDITS,
                'finished_at' => now(),
            ]);

            return;
        }

        if (! $started) {
            return;
        }

        $broadcast->refresh();

        if ($broadcast->recipients_count === 0) {
            $this->finish->handle($broadcast);

            return;
        }

        try {
            $this->dispatchTexts($broadcast);
        } catch (Throwable $exception) {
            report($exception);
            $this->failUnqueued($broadcast);
        }
    }

    /**
     * Claims the broadcast, freezes its recipients and charges for them in one transaction, so an
     * error anywhere leaves it scheduled to start again. False when another run claimed it.
     *
     * @throws NotEnoughSmsCredits
     */
    private function claimAndCharge(Broadcast $broadcast): bool
    {
        $claimed = Broadcast::query()
            ->whereKey($broadcast->id)
            ->where('status', BroadcastStatus::Scheduled)
            ->update(['status' => BroadcastStatus::Sending, 'started_at' => now()]);

        if ($claimed === 0) {
            return false;
        }

        $broadcast->refresh();

        $business = $broadcast->business;
        $senderId = $business?->approvedSenderId();
        $rows = $this->rows($broadcast, $business, $senderId);
        $credits = array_sum(array_column($rows, 'segments'));

        if ($business instanceof Business && $credits > 0) {
            $this->spendCredits->handle($business, $credits, $broadcast->id);
        }

        foreach ($rows as $row) {
            $broadcast->recipients()->create($row);
        }

        $broadcast->update([
            'sender_id' => $senderId,
            'recipients_count' => count($rows),
            'credits_charged' => $business instanceof Business ? $credits : 0,
        ]);

        return true;
    }

    private function dispatchTexts(Broadcast $broadcast): void
    {
        $broadcastId = $broadcast->id;

        Bus::batch($broadcast->recipients()->pluck('id')->map(fn (string $id): DeliverBroadcastSms => new DeliverBroadcastSms($id))->all())
            ->name("Broadcast {$broadcastId}")
            ->allowFailures()
            ->finally(function (Batch $batch) use ($broadcastId): void {
                $broadcast = Broadcast::query()->find($broadcastId);

                if ($broadcast !== null) {
                    resolve(FinishBroadcast::class)->handle($broadcast);
                }
            })
            ->dispatch();
    }

    /**
     * The texts could not be queued, so nobody will be texted: stop the broadcast and give the
     * business its credits back.
     */
    private function failUnqueued(Broadcast $broadcast): void
    {
        DB::transaction(function () use ($broadcast): void {
            $broadcast->recipients()->where('status', DeliveryStatus::Pending)->update([
                'status' => DeliveryStatus::Failed,
                'error' => 'Could not be queued for sending.',
            ]);

            $broadcast->update([
                'status' => BroadcastStatus::Failed,
                'failure_reason' => Broadcast::QUEUE_FAILED,
                'finished_at' => now(),
            ]);

            $business = $broadcast->business;

            if ($business instanceof Business && $broadcast->credits_charged > 0) {
                $this->addCredits->handle($business, $broadcast->credits_charged, SmsCreditReason::BroadcastRefund, details: ['broadcast_id' => $broadcast->id]);
            }
        });
    }

    /**
     * @return list<array{customer_id: string|null, recipient_business_id: string|null, name: string, phone: string, message: string, segments: int, status: DeliveryStatus}>
     */
    private function rows(Broadcast $broadcast, ?Business $business, ?string $senderId): array
    {
        $prefix = $business instanceof Business && $senderId === null ? "{$business->name}: " : '';
        $rows = [];

        foreach ($this->audience->handle($broadcast) as $recipient) {
            $message = mb_substr($prefix.$this->render->handle($broadcast->body, $recipient['placeholders']), 0, self::MAX_LENGTH);

            $rows[] = [
                'customer_id' => $recipient['customer_id'],
                'recipient_business_id' => $recipient['recipient_business_id'],
                'name' => $recipient['name'],
                'phone' => $recipient['phone'],
                'message' => $message,
                'segments' => $this->countSegments->handle($message),
                'status' => DeliveryStatus::Pending,
            ];
        }

        return $rows;
    }
}
