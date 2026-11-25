import { useHttp } from '@inertiajs/react';
import { History } from 'lucide-react';
import { useEffect, useState } from 'react';
import UserStatusHistoryController from '@/actions/App/Http/Controllers/Users/UserStatusHistoryController';
import { Skeleton } from '@/components/ui/skeleton';
import type { StatusOption, User, UserStatusValue } from './types';
import UserStatusBadge from './user-status-badge';

interface HistoryEntry {
    id: string;
    from_status: UserStatusValue;
    to_status: UserStatusValue;
    reason: string | null;
    changed_by: string | null;
    created_at: string;
}

interface UserStatusHistoryProps {
    user: User;
    statuses: StatusOption[];
}

/** The audit trail of a user's status changes, loaded when the details open. */
export default function UserStatusHistory({
    user,
    statuses,
}: UserStatusHistoryProps) {
    const hasHistory = user.latest_status_change !== null;
    const [entries, setEntries] = useState<HistoryEntry[] | null>(
        hasHistory ? null : [],
    );
    const [failed, setFailed] = useState(false);
    const { get } = useHttp<Record<string, never>, { data: HistoryEntry[] }>(
        {},
    );

    useEffect(() => {
        if (!hasHistory) {
            return;
        }

        get(UserStatusHistoryController.index.url({ user: user.id }), {
            onSuccess: (response) => setEntries(response.data),
            onHttpException: () => setFailed(true),
            onNetworkError: () => setFailed(true),
        });
        // Fetch once per mounted dialog.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [user.id]);

    return (
        <section className="border-t px-6 pt-4 pb-6">
            <h3 className="mb-3 flex items-center gap-2 text-sm font-medium">
                <History className="size-4 text-muted-foreground" />
                Status history
            </h3>

            {failed && (
                <p className="text-sm text-destructive">
                    Could not load the status history.
                </p>
            )}

            {!failed && entries === null && (
                <div className="space-y-3">
                    <Skeleton className="h-12 w-full" />
                    <Skeleton className="h-12 w-full" />
                </div>
            )}

            {entries !== null && entries.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    No status changes yet.
                </p>
            )}

            {entries !== null && entries.length > 0 && (
                <ol className="max-h-64 space-y-3 overflow-y-auto pr-1">
                    {entries.map((entry) => (
                        <li
                            key={entry.id}
                            className="relative border-l-2 pl-4 text-sm"
                        >
                            <div className="flex flex-wrap items-center gap-2">
                                <UserStatusBadge
                                    status={entry.from_status}
                                    statuses={statuses}
                                />
                                <span className="text-muted-foreground">→</span>
                                <UserStatusBadge
                                    status={entry.to_status}
                                    statuses={statuses}
                                />
                            </div>
                            <p className="mt-1 text-xs text-muted-foreground">
                                {entry.changed_by ?? 'A removed user'} ·{' '}
                                {new Date(entry.created_at).toLocaleString()}
                            </p>
                            {entry.reason && (
                                <p className="mt-1 rounded-md bg-muted px-2 py-1 text-muted-foreground">
                                    {entry.reason}
                                </p>
                            )}
                        </li>
                    ))}
                </ol>
            )}
        </section>
    );
}
