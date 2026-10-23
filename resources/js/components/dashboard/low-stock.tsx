import { Link } from "@inertiajs/react";
import { AlertCircle, ArrowUpRight, CheckCircle2 } from "lucide-react";
import { Badge } from "@/components/ui/badge";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { index as inventoryIndex } from "@/routes/inventory";
import { edit as productsEdit } from "@/routes/products";
import type { LowStockItem } from "@/types/dashboard";

interface LowStockProps {
    items: LowStockItem[];
}

export function LowStock({ items }: LowStockProps) {
    return (
        <Card className="h-full border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader className="flex flex-row items-center justify-between pb-3">
                <div>
                    <div className="flex items-center gap-1.5">
                        <AlertCircle className="size-4 text-rose-500" />
                        <CardTitle className="text-base font-semibold">
                            Low Stock Alert
                        </CardTitle>
                    </div>
                    <CardDescription className="text-xs">
                        Tracked items with &le; 5 units remaining
                    </CardDescription>
                </div>
                <Link
                    href={inventoryIndex.url()}
                    className="flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                >
                    <span>Inventory</span>
                    <ArrowUpRight className="size-3.5" />
                </Link>
            </CardHeader>
            <CardContent className="pt-0">
                {items.length === 0 ? (
                    <div className="flex h-36 flex-col items-center justify-center gap-1 text-xs text-muted-foreground">
                        <CheckCircle2 className="size-5 text-emerald-500" />
                        <span className="font-medium text-foreground">
                            Inventory healthy
                        </span>
                        <span>No items currently under the low-stock threshold.</span>
                    </div>
                ) : (
                    <div className="space-y-3">
                        {items.map((item) => {
                            const isOutOfStock = item.stock_quantity <= 0;
                            return (
                                <div
                                    key={item.id}
                                    className="flex items-center justify-between gap-3 border-b border-sidebar-border/40 pb-2.5 last:border-none last:pb-0"
                                >
                                    <div className="space-y-0.5">
                                        <Link
                                            href={productsEdit.url({ product: item.product_id })}
                                            className="text-xs font-medium text-foreground hover:text-primary hover:underline"
                                        >
                                            {item.product_name}
                                        </Link>
                                        <div className="flex items-center gap-1.5 text-[11px] text-muted-foreground">
                                            <span>{item.variation_name}</span>
                                            {item.sku && <span>&bull; {item.sku}</span>}
                                        </div>
                                    </div>

                                    <div className="flex items-center gap-2">
                                        <Badge
                                            variant={isOutOfStock ? "destructive" : "outline"}
                                            className={
                                                isOutOfStock
                                                    ? ""
                                                    : "border-amber-500/40 text-amber-600 dark:text-amber-400"
                                            }
                                        >
                                            {isOutOfStock
                                                ? "Out of stock"
                                                : `${item.stock_quantity} left`}
                                        </Badge>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
