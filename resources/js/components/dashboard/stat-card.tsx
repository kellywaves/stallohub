import { type ReactNode } from "react";
import { ArrowDownRight, ArrowUpRight, Minus } from "lucide-react";
import { Card, CardContent } from "@/components/ui/card";

interface StatCardProps {
    title: string;
    value: string | number;
    delta?: number | null;
    subtitle?: string;
    icon: ReactNode;
    trendLabel?: string;
}

export function StatCard({
    title,
    value,
    delta,
    subtitle,
    icon,
    trendLabel = "vs previous period",
}: StatCardProps) {
    const isPositive = delta !== null && delta !== undefined && delta > 0;
    const isNegative = delta !== null && delta !== undefined && delta < 0;
    const isZero = delta === 0;

    return (
        <Card className="relative overflow-hidden border-sidebar-border/70 bg-card transition-all hover:border-sidebar-border hover:shadow-xs dark:border-sidebar-border">
            <CardContent className="p-5">
                <div className="flex items-center justify-between gap-2">
                    <p className="text-xs font-semibold tracking-wider text-muted-foreground uppercase">
                        {title}
                    </p>
                    <div className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                        {icon}
                    </div>
                </div>

                <div className="mt-2 flex items-baseline gap-2">
                    <div className="text-2xl font-bold tracking-tight text-foreground md:text-3xl">
                        {value}
                    </div>
                </div>

                <div className="mt-3 flex items-center gap-2 text-xs">
                    {delta !== undefined && delta !== null && (
                        <div
                            className={`inline-flex items-center gap-0.5 rounded-md px-1.5 py-0.5 font-semibold ${
                                isPositive
                                    ? "bg-emerald-500/10 text-emerald-600 dark:text-emerald-400"
                                    : isNegative
                                      ? "bg-rose-500/10 text-rose-600 dark:text-rose-400"
                                      : "bg-muted text-muted-foreground"
                            }`}
                        >
                            {isPositive && <ArrowUpRight className="size-3.5" />}
                            {isNegative && <ArrowDownRight className="size-3.5" />}
                            {isZero && <Minus className="size-3.5" />}
                            <span>
                                {isPositive ? `+${delta}%` : `${delta}%`}
                            </span>
                        </div>
                    )}
                    <span className="text-muted-foreground truncate">
                        {subtitle ?? trendLabel}
                    </span>
                </div>
            </CardContent>
        </Card>
    );
}
