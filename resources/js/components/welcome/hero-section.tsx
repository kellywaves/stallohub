import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import StorePreview from '@/components/storefront/store-preview';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { index as shopsIndex } from '@/routes/shops';

/** Where the main call to action leads, and what it says. */
export type StartSelling = { href: string; label: string };

interface HeroSectionProps {
    startSelling: StartSelling;
}

export function HeroSection({ startSelling }: HeroSectionProps) {
    return (
        <section className="mx-auto grid max-w-6xl gap-8 px-4 pt-10 pb-16 lg:grid-cols-2 lg:items-center lg:pt-20">
            <div className="grid gap-6">
                <Badge variant="secondary">
                    For small businesses in Ghana and beyond
                </Badge>
                <h1 className="text-4xl leading-tight font-bold tracking-tight sm:text-5xl">
                    Your shop online.
                    <br />
                    <span className="text-primary">
                        Sell on WhatsApp, Instagram & Facebook.
                    </span>
                </h1>
                <p className="max-w-xl text-lg text-muted-foreground">
                    Get your own store link, take mobile money and card
                    payments, and manage every order from one dashboard. No
                    website needed.
                </p>
                <div className="flex flex-wrap gap-3">
                    <Button size="lg" asChild>
                        <Link href={startSelling.href}>
                            {startSelling.label}
                            <ArrowRight className="ml-2 size-4" />
                        </Link>
                    </Button>
                    <Button size="lg" variant="outline" asChild>
                        <Link href={shopsIndex()}>Browse shops</Link>
                    </Button>
                </div>
            </div>

            <StorePreview />
        </section>
    );
}
