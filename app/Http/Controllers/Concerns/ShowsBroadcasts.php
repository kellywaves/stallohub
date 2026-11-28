<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Actions\RenderBroadcastMessage;
use App\Enums\BroadcastStatus;
use App\Enums\DeliveryStatus;
use App\Models\Broadcast;
use App\Models\BroadcastRecipient;
use Illuminate\Http\Request;

/**
 * How broadcasts are listed and shown, for a business's pages and StalloHub's alike.
 */
trait ShowsBroadcasts
{
    /**
     * @return array<string, mixed>
     */
    protected function broadcastListItem(Broadcast $broadcast): array
    {
        return [
            'id' => $broadcast->id,
            'body' => $broadcast->body,
            'status' => $broadcast->status->value,
            'status_label' => $broadcast->status->label(),
            'failure_reason' => $broadcast->failure_reason,
            'recipients_count' => $broadcast->recipients_count,
            'sent_count' => $broadcast->sent_count,
            'failed_count' => $broadcast->failed_count,
            'credits_charged' => $broadcast->credits_charged,
            'scheduled_at' => $broadcast->scheduled_at->toIso8601String(),
            'finished_at' => $broadcast->finished_at?->toIso8601String(),
            'created_by' => $broadcast->creator?->name,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function broadcastPage(Request $request, Broadcast $broadcast): array
    {
        $delivery = DeliveryStatus::tryFrom($request->string('delivery')->toString());

        $count = fn (DeliveryStatus $status): int => $broadcast->recipients()->where('status', $status)->count();

        return [
            'broadcast' => [
                ...$this->broadcastListItem($broadcast),
                'audience' => $broadcast->audience,
                'sender_id' => $broadcast->sender_id,
                'started_at' => $broadcast->started_at?->toIso8601String(),
                'credits_refunded' => $broadcast->business?->smsCreditTransactions()
                    ->where('broadcast_id', $broadcast->id)
                    ->where('credits', '>', 0)
                    ->sum('credits') ?? 0,
                'can_cancel' => $broadcast->status === BroadcastStatus::Scheduled,
            ],
            'stats' => [
                'sent' => $count(DeliveryStatus::Sent),
                'failed' => $count(DeliveryStatus::Failed),
                'pending' => $count(DeliveryStatus::Pending),
            ],
            'recipients' => $broadcast->recipients()
                ->when($delivery, fn ($query, DeliveryStatus $status) => $query->where('status', $status))
                ->orderBy('name')
                ->paginate(50)
                ->withQueryString()
                ->through(fn (BroadcastRecipient $recipient): array => [
                    'id' => $recipient->id,
                    'name' => $recipient->name,
                    'phone' => $recipient->phone,
                    'message' => $recipient->message,
                    'segments' => $recipient->segments,
                    'status' => $recipient->status->value,
                    'status_label' => $recipient->status->label(),
                    'error' => $recipient->error,
                    'sent_at' => $recipient->sent_at?->toIso8601String(),
                ]),
            'delivery' => $delivery?->value,
            'placeholders' => RenderBroadcastMessage::PLACEHOLDERS,
        ];
    }
}
