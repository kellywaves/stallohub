import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * A page's main actions pinned to the bottom of the screen on phones, within thumb reach.
 * Nested pages have no tab bar, so it sits at the very bottom. A spacer the bar's height keeps
 * the end of the page from hiding behind it. Put it inside a <form> to use submit buttons.
 */
export function MobileActionBar({
    children,
    className,
}: {
    children: ReactNode;
    className?: string;
}) {
    return (
        <>
            <div
                aria-hidden
                className="h-[calc(4.5rem+env(safe-area-inset-bottom))] shrink-0 md:hidden"
            />
            <div className="fixed inset-x-0 bottom-0 z-40 border-t bg-background/95 px-4 pt-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] backdrop-blur md:hidden">
                <div className={cn('flex items-center gap-2', className)}>
                    {children}
                </div>
            </div>
        </>
    );
}
