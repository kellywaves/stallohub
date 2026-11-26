import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

/**
 * A page's main actions pinned above the phone tab bar. A spacer the bar's height keeps the end
 * of the page from hiding behind it. Put it inside a <form> to use submit buttons.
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
            <div className="fixed inset-x-0 bottom-[calc(4rem+env(safe-area-inset-bottom))] z-40 border-t bg-background/95 px-4 pt-3 pb-3 backdrop-blur md:hidden">
                <div className={cn('flex items-center gap-2', className)}>
                    {children}
                </div>
            </div>
        </>
    );
}
