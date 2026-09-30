import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import type { ComponentProps } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';

type MobileFabProps = {
    icon: LucideIcon;
    label: string;
    /** Opens this page. Leave it out to use the button as a trigger, e.g. for a dialog. */
    href?: NonNullable<InertiaLinkProps['href']>;
} & Omit<ComponentProps<'button'>, 'children'>;

/**
 * A top-level page's main action as a floating button above the tab bar, on phones only.
 * Without `href` it is a plain button, so a DialogTrigger with asChild can wrap it.
 */
export function MobileFab({
    href,
    icon: Icon,
    label,
    className,
    ...buttonProps
}: MobileFabProps) {
    const classes = cn(
        'fixed right-4 bottom-[calc(5rem+env(safe-area-inset-bottom))] z-40 rounded-full shadow-lg md:hidden',
        className,
    );

    if (href === undefined) {
        return (
            <Button size="lg" className={classes} {...buttonProps}>
                <Icon className="size-5" />
                {label}
            </Button>
        );
    }

    return (
        <Button asChild size="lg" className={classes}>
            <Link href={href}>
                <Icon className="size-5" />
                {label}
            </Link>
        </Button>
    );
}
