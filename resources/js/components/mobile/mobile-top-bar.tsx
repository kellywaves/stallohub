import { Link } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { BreadcrumbItem } from '@/types';

/**
 * Phone-only header: the page title, and on nested pages a back arrow. The layout works both
 * out from the breadcrumbs (title = last, back = the one before it).
 */
export function MobileTopBar({
    title,
    back,
}: {
    title?: string;
    back?: BreadcrumbItem;
}) {
    return (
        <header className="sticky top-0 z-30 flex h-14 shrink-0 items-center gap-1 border-b bg-background/95 px-2 backdrop-blur md:hidden">
            {back?.href ? (
                <Button
                    variant="ghost"
                    size="icon"
                    asChild
                    aria-label={`Back to ${back.title}`}
                >
                    <Link href={back.href}>
                        <ChevronLeft className="size-5" />
                    </Link>
                </Button>
            ) : (
                <span className="w-2" />
            )}
            <h1 className="truncate text-base font-semibold">{title}</h1>
        </header>
    );
}
