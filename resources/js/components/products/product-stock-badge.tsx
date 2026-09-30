import type { ProductListItem } from '@/components/products/types';
import { Badge } from '@/components/ui/badge';

export default function ProductStockBadge({
    product,
}: {
    product: Pick<ProductListItem, 'track_stock' | 'stock_total'>;
}) {
    if (!product.track_stock) {
        return (
            <span className="text-xs text-muted-foreground">Not tracked</span>
        );
    }

    return (
        <Badge variant={product.stock_total > 0 ? 'secondary' : 'destructive'}>
            {product.stock_total > 0
                ? `${product.stock_total} in stock`
                : 'Out of stock'}
        </Badge>
    );
}
