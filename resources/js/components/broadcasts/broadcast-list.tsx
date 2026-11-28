import { Link } from '@inertiajs/react';
import type { Paginated } from '@/components/payments/types';
import { Badge } from '@/components/ui/badge';
import { cn } from '@/lib/utils';
import type { BroadcastListItem } from './types';

export function broadcastStatusVariant(
    status: BroadcastListItem['status'],
): 'default' | 'secondary' | 'destructive' | 'outline' {
    return status === 'sent'
        ? 'default'
        : status === 'failed'
          ? 'destructive'
          : status === 'cancelled'
            ? 'outline'
            : 'secondary';
}

/**
 * Broadcasts, newest first, each linking to who it reached.
 */
export default function BroadcastList({
    broadcasts,
    href,
    showCredits,
}: {
    broadcasts: Paginated<BroadcastListItem>;
    href: (id: string) => string;
    showCredits: boolean;
}) {
    if (broadcasts.data.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">No broadcasts yet.</p>
        );
    }

    return (
        <div className="grid gap-4">
            <ul className="divide-y border text-sm">
                {broadcasts.data.map((broadcast) => (
                    <li key={broadcast.id}>
                        <Link
                            href={href(broadcast.id)}
                            className="flex flex-wrap items-start justify-between gap-3 p-4 hover:bg-muted/40"
                        >
                            <div className="grid min-w-0 gap-1">
                                <p className="line-clamp-2 break-words">
                                    {broadcast.body}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {new Date(
                                        broadcast.scheduled_at,
                                    ).toLocaleString()}
                                    {broadcast.created_by &&
                                        ` · ${broadcast.created_by}`}
                                    {broadcast.recipients_count > 0 &&
                                        ` · ${broadcast.sent_count}/${broadcast.recipients_count} sent`}
                                    {showCredits &&
                                        broadcast.credits_charged > 0 &&
                                        ` · ${broadcast.credits_charged} credits`}
                                </p>
                            </div>
                            <Badge
                                variant={broadcastStatusVariant(
                                    broadcast.status,
                                )}
                            >
                                {broadcast.status_label}
                            </Badge>
                        </Link>
                    </li>
                ))}
            </ul>

            {broadcasts.last_page > 1 && (
                <nav className="flex flex-wrap gap-1">
                    {broadcasts.links.map((link) =>
                        link.url ? (
                            <Link
                                key={link.label}
                                href={link.url}
                                className={cn(
                                    'border px-3 py-1 text-sm',
                                    link.active && 'bg-muted font-medium',
                                )}
                                dangerouslySetInnerHTML={{
                                    __html: link.label,
                                }}
                            />
                        ) : null,
                    )}
                </nav>
            )}
        </div>
    );
}
