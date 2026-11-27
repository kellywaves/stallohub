import { Head, Link } from '@inertiajs/react';
import { Store } from 'lucide-react';
import PublicHeader from '@/components/public-header';
import SiteFooter from '@/components/site-footer';
import { Button } from '@/components/ui/button';
import { index as shopsIndex } from '@/routes/shops';

/**
 * Shown, with a 404 status, when a shopper follows a link to a store that is not live right now.
 * It deliberately gives no reason, so a paused store's overdue fee stays private.
 */
export default function StoreUnavailable() {
    return (
        <>
            <Head title="Store unavailable" />

            <div className="flex min-h-svh flex-col bg-muted/40">
                <div className="border-b bg-background">
                    <PublicHeader />
                </div>

                <main className="mx-auto grid w-full max-w-md flex-1 content-center justify-items-center gap-4 px-4 py-16 text-center">
                    <span className="flex size-12 items-center justify-center bg-primary/10 text-primary">
                        <Store className="size-6" />
                    </span>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        This store isn't available right now
                    </h1>
                    <p className="text-muted-foreground">
                        It may be back soon. In the meantime, you can browse
                        other shops on StalloHub.
                    </p>
                    <Button asChild>
                        <Link href={shopsIndex()}>Browse shops</Link>
                    </Button>
                </main>

                <SiteFooter />
            </div>
        </>
    );
}
