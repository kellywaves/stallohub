import { Link } from "@inertiajs/react";
import {
    AlertCircle,
    ArrowUpRight,
    Building2,
    CheckCircle2,
    CreditCard,
    DollarSign,
} from "lucide-react";
import { Badge } from "@/components/ui/badge";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { formatMoney } from "@/lib/money";
import { edit as payoutsEdit } from "@/routes/payouts";
import type { PayoutSummaryData } from "@/types/dashboard";

interface PayoutSummaryProps {
    data: PayoutSummaryData;
    currency?: string;
}

export function PayoutSummary({
    data,
    currency = "GHS",
}: PayoutSummaryProps) {
    return (
        <Card className="h-full border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader className="flex flex-row items-center justify-between pb-3">
                <div>
                    <div className="flex items-center gap-1.5">
                        <DollarSign className="size-4 text-emerald-500" />
                        <CardTitle className="text-base font-semibold">
                            Payouts & Settlements
                        </CardTitle>
                    </div>
                    <CardDescription className="text-xs">
                        Direct merchant settlement through Paystack
                    </CardDescription>
                </div>
                <Link
                    href={payoutsEdit.url()}
                    className="flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                    <span>Payout settings</span>
                    <ArrowUpRight className="size-3.5" />
                </Link>
            </CardHeader>
            <CardContent className="space-y-4 pt-0">
                <div className="grid grid-cols-3 gap-2 rounded-lg border border-sidebar-border/60 bg-muted/20 p-3">
                    <div>
                        <span className="text-[11px] text-muted-foreground">
                            Gross Volume
                        </span>
                        <div className="text-sm font-bold text-foreground sm:text-base">
                            {formatMoney(data.online_payments_volume, currency)}
                        </div>
                    </div>
                    <div>
                        <span className="text-[11px] text-muted-foreground">
                            Est. Gateway Fees
                        </span>
                        <div className="text-sm font-semibold text-rose-500 sm:text-base">
                            -{formatMoney(data.fees_estimated, currency)}
                        </div>
                    </div>
                    <div>
                        <span className="text-[11px] text-muted-foreground">
                            Net Settled
                        </span>
                        <div className="text-sm font-bold text-emerald-600 dark:text-emerald-400 sm:text-base">
                            {formatMoney(data.net_volume, currency)}
                        </div>
                    </div>
                </div>

                <div className="rounded-lg border border-sidebar-border/40 bg-card p-3">
                    <div className="flex items-center justify-between">
                        <div className="flex items-center gap-2">
                            <Building2 className="size-4 text-muted-foreground" />
                            <div>
                                <span className="text-xs font-medium text-foreground">
                                    {data.payout_bank ?? "No payout bank set"}
                                </span>
                                {data.payout_account && (
                                    <div className="font-mono text-[11px] text-muted-foreground">
                                        {data.payout_account} ({data.payout_method})
                                    </div>
                                )}
                            </div>
                        </div>

                        <Badge
                            variant={data.has_payout_configured ? "secondary" : "destructive"}
                            className="text-[10px]"
                        >
                            {data.has_payout_configured ? "Active" : "Unconfigured"}
                        </Badge>
                    </div>
                </div>

                {data.outstanding_refunds_count > 0 && (
                    <div className="flex items-center justify-between rounded-lg border border-amber-500/30 bg-amber-500/10 p-2.5 text-xs text-amber-700 dark:text-amber-400">
                        <div className="flex items-center gap-2">
                            <AlertCircle className="size-4 shrink-0" />
                            <span>
                                {data.outstanding_refunds_count} refund{data.outstanding_refunds_count === 1 ? "" : "s"} pending review
                            </span>
                        </div>
                        <span className="font-semibold">
                            {formatMoney(data.outstanding_refunds_amount, currency)}
                        </span>
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
