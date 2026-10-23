import { Link } from "@inertiajs/react";
import { ArrowUpRight, Flame, Package } from "lucide-react";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { formatMoney } from "@/lib/money";
import { index as productsIndex } from "@/routes/products";
import type { TopProductItem } from "@/types/dashboard";

interface TopProductsProps {
    products: TopProductItem[];
    currency?: string;
}

export function TopProducts({ products, currency = "GHS" }: TopProductsProps) {
    return (
        <Card className="h-full border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader className="flex flex-row items-center justify-between pb-3">
                <div>
                    <div className="flex items-center gap-1.5">
                        <Flame className="size-4 text-amber-500" />
                        <CardTitle className="text-base font-semibold">
                            Top Products
                        </CardTitle>
                    </div>
                    <CardDescription className="text-xs">
                        Best sellers by units in this period
                    </CardDescription>
                </div>
                <Link
                    href={productsIndex.url()}
                    className="flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                    <span>Catalogue</span>
                    <ArrowUpRight className="size-3.5" />
                </Link>
            </CardHeader>
            <CardContent className="pt-0">
                {products.length === 0 ? (
                    <div className="flex h-36 flex-col items-center justify-center gap-1 text-xs text-muted-foreground">
                        <Package className="size-5 text-muted-foreground/50" />
                        <span>No product sales recorded in this period.</span>
                    </div>
                ) : (
                    <div className="space-y-3">
                        {products.map((item, idx) => (
                            <div
                                key={`${item.product_id}-${item.variation_name || idx}`}
                                className="flex items-center justify-between gap-3 border-b border-sidebar-border/40 pb-2.5 last:border-none last:pb-0"
                            >
                                <div className="flex items-center gap-2.5">
                                    <div className="flex size-6 shrink-0 items-center justify-center rounded-full bg-muted text-[11px] font-bold text-muted-foreground">
                                        {idx + 1}
                                    </div>
                                    <div>
                                        <div className="text-xs font-medium text-foreground">
                                            {item.product_name}
                                        </div>
                                        {item.variation_name && (
                                            <div className="text-[11px] text-muted-foreground">
                                                {item.variation_name}
                                            </div>
                                        )}
                                    </div>
                                </div>

                                <div className="text-right">
                                    <div className="text-xs font-semibold text-foreground">
                                        {item.units_sold} unit{item.units_sold === 1 ? "" : "s"}
                                    </div>
                                    {item.revenue !== null && (
                                        <div className="text-[11px] text-muted-foreground">
                                            {formatMoney(item.revenue, currency)}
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
