import { useSyncExternalStore } from 'react';

const subscribe = () => () => {};

/**
 * False on the server and during hydration, true once the page runs in the browser. Use it to
 * keep lazy, browser-only components (such as Mapbox) out of SSR, whose renderToString cannot
 * wait for Suspense.
 */
export function useIsClient(): boolean {
    return useSyncExternalStore(
        subscribe,
        () => true,
        () => false,
    );
}
