import { router } from '@inertiajs/react';
import {
    SHOP_COVER_FALLBACK,
    SHOP_LOGO_FALLBACK,
} from '@/components/shop-branding';
import type { Shop } from './types';

/**
 * What <Link> does for a plain anchor: a normal click becomes an Inertia visit, while
 * modifier or middle clicks keep the browser's default so the store can open in a new tab.
 */
function visitWithInertia(event: MouseEvent, href: string): void {
    if (
        event.defaultPrevented ||
        event.button !== 0 ||
        event.metaKey ||
        event.ctrlKey ||
        event.shiftKey ||
        event.altKey
    ) {
        return;
    }

    event.preventDefault();
    router.visit(href);
}

/**
 * The card a shop pin opens. It is built from DOM nodes with textContent, never HTML strings,
 * because shop names and descriptions are written by merchants.
 */
export function shopPopupContent(shop: Shop): HTMLElement {
    const root = document.createElement('div');
    root.className = 'w-56 overflow-hidden text-sm text-neutral-900';

    root.append(popupCover(shop));

    const body = document.createElement('div');
    body.className = 'grid gap-1 p-3';

    const header = document.createElement('div');
    header.className = 'flex items-center gap-2';

    header.append(popupLogo(shop));

    const name = document.createElement('p');
    name.className = 'font-semibold leading-tight';
    name.textContent = shop.name;
    header.append(name);
    body.append(header);

    const meta = [shop.type_label, shop.city].filter(Boolean).join(' · ');

    if (meta) {
        const details = document.createElement('p');
        details.className = 'text-xs text-neutral-500';
        details.textContent = meta;
        body.append(details);
    }

    const link = document.createElement('a');
    link.href = shop.store_url;
    link.className =
        'mt-1 bg-violet-600 px-3 py-1.5 text-center text-xs font-medium text-white hover:bg-violet-700';
    link.textContent = 'Visit store →';
    link.addEventListener('click', (event) =>
        visitWithInertia(event, link.href),
    );
    body.append(link);

    root.append(body);

    return root;
}

/**
 * An image that swaps to `fallback` when it has no source or fails to load. The popup sits on a
 * white card, so the light StalloHub logo is always the right one here.
 */
function popupImage(
    url: string | null,
    fallback: string,
    className: string,
): HTMLImageElement {
    const image = document.createElement('img');
    image.alt = '';
    image.className = className;
    image.src = url ?? fallback;

    if (url) {
        image.addEventListener('error', () => (image.src = fallback), {
            once: true,
        });
    }

    return image;
}

function popupCover(shop: Shop): HTMLElement {
    return popupImage(
        shop.cover_url,
        SHOP_COVER_FALLBACK,
        'aspect-[3/1] w-full object-cover',
    );
}

function popupLogo(shop: Shop): HTMLElement {
    return popupImage(
        shop.logo_url,
        SHOP_LOGO_FALLBACK,
        'size-8 shrink-0 border object-contain',
    );
}
