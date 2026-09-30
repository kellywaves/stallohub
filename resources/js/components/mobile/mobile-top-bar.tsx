import { Link } from '@inertiajs/react';
import { ChevronLeft } from 'lucide-react';
import { Button } from '@/components/ui/button';
import type { BreadcrumbItem } from '@/types';

/**
 * Phone-only header. The title is the last breadcrumb; on nested pages a back arrow leads to
 * the breadcrumb before it, so pages get it just by declaring their breadcrumbs.
 */
export function MobileTopBar({
    breadcrumbs,
}: {
    breadcrumbs: BreadcrumbItem[];
}) {
    const current = breadcrumbs.at(-1);
    const parent = breadcrumbs.length > 1 ? breadcrumbs.at(-2) : undefined;

    return (
        <header className="sticky top-0 z-30 flex h-14 shrink-0 items-center gap-1 border-b bg-background/95 px-2 backdrop-blur md:hidden">
            {parent?.href ? (
                <Button
                    variant="ghost"
                    size="icon"
                    asChild
                    aria-label={`Back to ${parent.title}`}
                >
                    <Link href={parent.href}>
                        <ChevronLeft className="size-5" />
                    </Link>
                </Button>
            ) : (
                <span className="w-2" />
            )}
            <h1 className="truncate text-base font-semibold">
                {current?.title}
            </h1>
        </header>
    );
}
