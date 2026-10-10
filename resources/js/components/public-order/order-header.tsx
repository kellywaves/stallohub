import { ShoppingBag } from 'lucide-react';
import type { OrderBusiness } from '@/components/public-order/types';

export default function OrderHeader({
    business,
    orderNumber,
    trackingCode,
}: {
    business: OrderBusiness;
    orderNumber: number;
    trackingCode?: string | null;
}) {
    return (
        <header className="flex items-center gap-3">
            <div className="flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-xl border bg-background">
                {business.logo_url ? (
                    <img
                        src={business.logo_url}
                        alt=""
                        className="size-full object-cover"
                    />
                ) : (
                    <ShoppingBag className="size-5 text-muted-foreground" />
                )}
            </div>
            <div>
                <h1 className="font-semibold">{business.name}</h1>
                <p className="text-sm text-muted-foreground">
                    Order #{orderNumber}
                    {trackingCode && (
                        <>
                            {' · '}
                            <span className="font-mono">{trackingCode}</span>
                        </>
                    )}
                </p>
            </div>
        </header>
    );
}
