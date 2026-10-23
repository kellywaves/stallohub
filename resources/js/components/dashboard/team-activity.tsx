import { Link } from "@inertiajs/react";
import { ArrowUpRight, ShieldCheck, UserCheck } from "lucide-react";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { formatMoney } from "@/lib/money";
import { index as teamIndex } from "@/routes/team/members";
import type { TeamActivityItem } from "@/types/dashboard";

interface TeamActivityProps {
    items: TeamActivityItem[];
    currency?: string;
}

export function TeamActivity({ items, currency = "GHS" }: TeamActivityProps) {
    return (
        <Card className="h-full border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader className="flex flex-row items-center justify-between pb-3">
                <div>
                    <div className="flex items-center gap-1.5">
                        <UserCheck className="size-4 text-primary" />
                        <CardTitle className="text-base font-semibold">
                            Team Productivity
                        </CardTitle>
                    </div>
                    <CardDescription className="text-xs">
                        Orders created per staff member in this period
                    </CardDescription>
                </div>
                <Link
                    href={teamIndex.url()}
                    className="flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                    <span>Team</span>
                    <ArrowUpRight className="size-3.5" />
                </Link>
            </CardHeader>
            <CardContent className="pt-0">
                {items.length === 0 ? (
                    <div className="flex h-32 items-center justify-center text-xs text-muted-foreground">
                        No team activity recorded in this period.
                    </div>
                ) : (
                    <div className="space-y-3">
                        {items.map((member) => (
                            <div
                                key={member.user_id ?? member.name}
                                className="flex items-center justify-between gap-3 border-b border-sidebar-border/40 pb-2.5 last:border-none last:pb-0"
                            >
                                <div className="space-y-0.5">
                                    <div className="flex items-center gap-1.5 text-xs font-medium text-foreground">
                                        <ShieldCheck className="size-3.5 text-primary" />
                                        <span>{member.name}</span>
                                    </div>
                                    {member.email && (
                                        <div className="text-[11px] text-muted-foreground">
                                            {member.email}
                                        </div>
                                    )}
                                </div>

                                <div className="text-right">
                                    <div className="text-xs font-semibold text-foreground">
                                        {member.orders_count} order{member.orders_count === 1 ? "" : "s"}
                                    </div>
                                    {member.revenue !== null && (
                                        <div className="text-[11px] text-muted-foreground">
                                            {formatMoney(member.revenue, currency)}
                                        </div>
                                    )}
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
