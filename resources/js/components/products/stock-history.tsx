import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { cn } from "@/lib/utils";
import type { StockHistoryEntry } from "./types";

export default function StockHistory({
    entries,
}: {
    entries: StockHistoryEntry[];
}) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Stock history</CardTitle>
                <CardDescription>The latest 25 movements.</CardDescription>
            </CardHeader>
            <CardContent>
                {entries.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No stock movements yet.
                    </p>
                ) : (
                    <ul className="divide-y text-sm">
                        {entries.map((entry) => (
                            <li
                                key={entry.id}
                                className="flex items-start justify-between gap-4 py-2"
                            >
                                <div className="min-w-0">
                                    <p className="font-medium">
                                        {entry.type}
                                        <span className="font-normal text-muted-foreground">
                                            {" "}
                                            · {entry.variation}
                                        </span>
                                    </p>
                                    <p className="truncate text-xs text-muted-foreground">
                                        {new Date(
                                            entry.created_at,
                                        ).toLocaleString()}
                                        {entry.by && ` · ${entry.by}`}
                                        {entry.notes && ` · ${entry.notes}`}
                                    </p>
                                </div>
                                <span
                                    className={cn(
                                        "shrink-0 font-medium tabular-nums",
                                        entry.quantity > 0
                                            ? "text-emerald-600 dark:text-emerald-400"
                                            : "text-destructive",
                                    )}
                                >
                                    {entry.quantity > 0
                                        ? `+${entry.quantity}`
                                        : entry.quantity}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
