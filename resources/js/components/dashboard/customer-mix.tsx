import { Link } from "@inertiajs/react";
import { ArrowUpRight, UserCheck, Users } from "lucide-react";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { index as customersIndex } from "@/routes/customers";
import type { CustomerMixData } from "@/types/dashboard";

interface CustomerMixProps {
    data: CustomerMixData;
}

export function CustomerMix({ data }: CustomerMixProps) {
    const total = data.total_active_customers;
    const newPercent = total > 0 ? Math.round((data.new_customers / total) * 100) : 0;
    const returnPercent = total > 0 ? Math.round((data.returning_customers / total) * 100) : 0;

    return (
        <Card className="h-full border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader className="flex flex-row items-center justify-between pb-3">
                <div>
                    <div className="flex items-center gap-1.5">
                        <Users className="size-4 text-primary" />
                        <CardTitle className="text-base font-semibold">
                            Customer Retention
                        </CardTitle>
                    </div>
                    <CardDescription className="text-xs">
                        New vs returning buyers in this period
                    </CardDescription>
                </div>
                <Link
                    href={customersIndex.url()}
                    className="flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                    <span>Customers</span>
                    <ArrowUpRight className="size-3.5" />
                </Link>
            </CardHeader>
            <CardContent className="space-y-4 pt-0">
                <div className="flex items-center justify-between">
                    <div>
                        <span className="text-xs text-muted-foreground">
                            Active Buyers
                        </span>
                        <div className="text-2xl font-bold text-foreground">
                            {total}
                        </div>
                    </div>
                    <div className="rounded-lg border border-primary/20 bg-primary/5 px-3 py-1.5 text-right">
                        <span className="text-[11px] font-medium text-muted-foreground">
                            Repeat Rate
                        </span>
                        <div className="text-lg font-bold text-primary">
                            {data.repeat_rate}%
                        </div>
                    </div>
                </div>

                {/* Split Bar */}
                <div className="space-y-1.5">
                    <div className="flex h-3 w-full overflow-hidden rounded-full bg-muted">
                        <div
                            style={{ width: `${returnPercent}%` }}
                            className="bg-primary transition-all"
                            title={`Returning: ${returnPercent}%`}
                        />
                        <div
                            style={{ width: `${newPercent}%` }}
                            className="bg-indigo-400 dark:bg-indigo-600 transition-all"
                            title={`New: ${newPercent}%`}
                        />
                    </div>
                    <div className="flex items-center justify-between text-[11px] text-muted-foreground">
                        <div className="flex items-center gap-1.5">
                            <span className="size-2 rounded-full bg-primary" />
                            <span>Returning ({data.returning_customers})</span>
                        </div>
                        <div className="flex items-center gap-1.5">
                            <span className="size-2 rounded-full bg-indigo-400 dark:bg-indigo-600" />
                            <span>New ({data.new_customers})</span>
                        </div>
                    </div>
                </div>

                <div className="rounded-lg border border-sidebar-border/40 bg-muted/20 p-2.5 text-xs text-muted-foreground">
                    <div className="flex items-center gap-1.5 font-medium text-foreground">
                        <UserCheck className="size-3.5 text-emerald-500" />
                        <span>Insight</span>
                    </div>
                    <p className="mt-1 text-[11px]">
                        {data.repeat_rate > 30
                            ? "Healthy loyalty: more than 30% of buyers have ordered before."
                            : "Opportunity: introduce coupons to drive re-engagement with new buyers."}
                    </p>
                </div>
            </CardContent>
        </Card>
    );
}
