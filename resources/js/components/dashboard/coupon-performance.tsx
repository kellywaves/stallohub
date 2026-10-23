import { Link } from "@inertiajs/react";
import { ArrowUpRight, Tag, Ticket } from "lucide-react";
import { Badge } from "@/components/ui/badge";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { formatMoney } from "@/lib/money";
import { index as couponsIndex } from "@/routes/coupons";
import type { CouponPerformanceData } from "@/types/dashboard";

interface CouponPerformanceProps {
    data: CouponPerformanceData;
    currency?: string;
}

export function CouponPerformance({
    data,
    currency = "GHS",
}: CouponPerformanceProps) {
    const topCoupons = data.top_coupons || [];

    return (
        <Card className="h-full border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader className="flex flex-row items-center justify-between pb-3">
                <div>
                    <div className="flex items-center gap-1.5">
                        <Tag className="size-4 text-primary" />
                        <CardTitle className="text-base font-semibold">
                            Coupons & Discounts
                        </CardTitle>
                    </div>
                    <CardDescription className="text-xs">
                        Promo performance in this period
                    </CardDescription>
                </div>
                <Link
                    href={couponsIndex.url()}
                    className="flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                    <span>Coupons</span>
                    <ArrowUpRight className="size-3.5" />
                </Link>
            </CardHeader>
            <CardContent className="space-y-4 pt-0">
                <div className="grid grid-cols-2 gap-3">
                    <div className="rounded-lg border border-sidebar-border/60 bg-muted/20 p-3">
                        <span className="text-[11px] text-muted-foreground">
                            Redemptions
                        </span>
                        <div className="text-xl font-bold text-foreground">
                            {data.redemptions_count}
                        </div>
                    </div>
                    <div className="rounded-lg border border-sidebar-border/60 bg-muted/20 p-3">
                        <span className="text-[11px] text-muted-foreground">
                            Total Saved
                        </span>
                        <div className="text-xl font-bold text-foreground">
                            {formatMoney(data.total_discount, currency)}
                        </div>
                    </div>
                </div>

                {topCoupons.length === 0 ? (
                    <div className="flex h-20 items-center justify-center text-xs text-muted-foreground">
                        No coupon redemptions recorded.
                    </div>
                ) : (
                    <div className="space-y-2">
                        <span className="text-[11px] font-medium text-muted-foreground uppercase tracking-wider">
                            Top Performing Codes
                        </span>
                        {topCoupons.map((coupon) => (
                            <div
                                key={coupon.code}
                                className="flex items-center justify-between gap-2 rounded-md border border-sidebar-border/40 p-2 text-xs"
                            >
                                <div className="flex items-center gap-2">
                                    <Ticket className="size-3.5 text-primary" />
                                    <Badge variant="secondary" className="font-mono text-xs font-bold">
                                        {coupon.code}
                                    </Badge>
                                </div>
                                <div className="text-right">
                                    <span className="font-semibold text-foreground">
                                        {coupon.count} used
                                    </span>
                                    <span className="ml-1.5 text-[11px] text-muted-foreground">
                                        ({formatMoney(coupon.discount, currency)})
                                    </span>
                                </div>
                            </div>
                        ))}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
