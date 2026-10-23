import { useMemo } from "react";
import { Area, AreaChart, CartesianGrid, XAxis, YAxis } from "recharts";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import {
    ChartContainer,
    ChartTooltip,
    ChartTooltipContent,
    type ChartConfig,
} from "@/components/ui/chart";
import { formatMoney } from "@/lib/money";
import type { RevenueTrendPoint } from "@/types/dashboard";

interface RevenueChartProps {
    data: RevenueTrendPoint[];
    currency?: string;
    title?: string;
    description?: string;
}

const chartConfig = {
    revenue: {
        label: "Revenue",
        color: "var(--chart-1, #3b82f6)",
    },
    orders: {
        label: "Paid Orders",
        color: "var(--chart-2, #10b981)",
    },
} satisfies ChartConfig;

export function RevenueChart({
    data,
    currency = "GHS",
    title = "Revenue Performance",
    description = "Paid orders revenue over the selected period",
}: RevenueChartProps) {
    const totalRevenue = useMemo(() => {
        return data.reduce((acc, point) => acc + (point.revenue || 0), 0);
    }, [data]);

    const totalOrders = useMemo(() => {
        return data.reduce((acc, point) => acc + (point.orders || 0), 0);
    }, [data]);

    return (
        <Card className="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader className="flex flex-col gap-2 pb-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <CardTitle className="text-base font-semibold">
                        {title}
                    </CardTitle>
                    <CardDescription className="text-xs">
                        {description}
                    </CardDescription>
                </div>
                <div className="flex items-center gap-4 text-xs">
                    <div>
                        <span className="text-muted-foreground">Total: </span>
                        <span className="font-semibold text-foreground">
                            {formatMoney(totalRevenue, currency)}
                        </span>
                    </div>
                    <div>
                        <span className="text-muted-foreground">Orders: </span>
                        <span className="font-semibold text-foreground">
                            {totalOrders}
                        </span>
                    </div>
                </div>
            </CardHeader>
            <CardContent className="pt-4">
                {data.length === 0 ? (
                    <div className="flex h-64 items-center justify-center text-sm text-muted-foreground">
                        No revenue recorded in this period.
                    </div>
                ) : (
                    <ChartContainer
                        config={chartConfig}
                        className="aspect-auto h-64 w-full"
                    >
                        <AreaChart
                            data={data}
                            margin={{ top: 10, right: 10, left: -20, bottom: 0 }}
                        >
                            <defs>
                                <linearGradient
                                    id="fillRevenue"
                                    x1="0"
                                    y1="0"
                                    x2="0"
                                    y2="1"
                                >
                                    <stop
                                        offset="5%"
                                        stopColor="var(--color-revenue, #3b82f6)"
                                        stopOpacity={0.4}
                                    />
                                    <stop
                                        offset="95%"
                                        stopColor="var(--color-revenue, #3b82f6)"
                                        stopOpacity={0.02}
                                    />
                                </linearGradient>
                            </defs>
                            <CartesianGrid
                                vertical={false}
                                strokeDasharray="3 3"
                                className="stroke-muted/40"
                            />
                            <XAxis
                                dataKey="label"
                                tickLine={false}
                                axisLine={false}
                                tickMargin={8}
                                minTickGap={20}
                                className="text-[11px] text-muted-foreground"
                            />
                            <YAxis
                                tickLine={false}
                                axisLine={false}
                                tickMargin={8}
                                tickFormatter={(value) => `${value}`}
                                className="text-[11px] text-muted-foreground"
                            />
                            <ChartTooltip
                                cursor={false}
                                content={
                                    <ChartTooltipContent
                                        indicator="line"
                                        formatter={(value, name) => {
                                            if (name === "revenue") {
                                                return (
                                                    <div className="flex items-center gap-1.5 font-medium">
                                                        <span>Revenue:</span>
                                                        <span className="font-mono">
                                                            {formatMoney(
                                                                value as number,
                                                                currency,
                                                            )}
                                                        </span>
                                                    </div>
                                                );
                                            }
                                            return (
                                                <div className="flex items-center gap-1.5 font-medium">
                                                    <span>Orders:</span>
                                                    <span className="font-mono">
                                                        {value}
                                                    </span>
                                                </div>
                                            );
                                        }}
                                    />
                                }
                            />
                            <Area
                                dataKey="revenue"
                                type="monotone"
                                fill="url(#fillRevenue)"
                                fillOpacity={0.4}
                                stroke="var(--color-revenue, #3b82f6)"
                                strokeWidth={2}
                            />
                        </AreaChart>
                    </ChartContainer>
                )}
            </CardContent>
        </Card>
    );
}
