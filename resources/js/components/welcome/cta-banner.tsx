import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import type { StartSelling } from '@/components/welcome/hero-section';

interface CtaBannerProps {
    startSelling: StartSelling;
}

export function CtaBanner({ startSelling }: CtaBannerProps) {
    return (
        <Card size="sm" className="bg-primary text-primary-foreground ring-0">
            <CardContent className="flex flex-wrap items-center justify-between gap-4">
                <p className="text-lg font-semibold">
                    Ready to open your shop?
                </p>
                <Button size="lg" variant="secondary" asChild>
                    <Link href={startSelling.href}>
                        {startSelling.label}
                        <ArrowRight className="ml-2 size-4" />
                    </Link>
                </Button>
            </CardContent>
        </Card>
    );
}
