import type { Paginated } from '@/components/payments/types';

export type BroadcastStatus =
    | 'scheduled'
    | 'sending'
    | 'sent'
    | 'cancelled'
    | 'failed';

export type BroadcastListItem = {
    id: string;
    body: string;
    status: BroadcastStatus;
    status_label: string;
    failure_reason: string | null;
    recipients_count: number;
    sent_count: number;
    failed_count: number;
    credits_charged: number;
    scheduled_at: string;
    finished_at: string | null;
    created_by: string | null;
};

export type BroadcastRecipientItem = {
    id: string;
    name: string;
    phone: string;
    message: string;
    segments: number;
    status: 'pending' | 'sent' | 'failed';
    status_label: string;
    error: string | null;
    sent_at: string | null;
};

export type BroadcastPageProps = {
    broadcast: BroadcastListItem & {
        audience: {
            type: string;
            ordered_within_days?: number | null;
            statuses?: string[] | null;
        };
        sender_id: string | null;
        started_at: string | null;
        credits_refunded: number;
        can_cancel: boolean;
    };
    stats: { sent: number; failed: number; pending: number };
    recipients: Paginated<BroadcastRecipientItem>;
    delivery: string | null;
    placeholders: Record<string, string>;
};
