import { router } from '@inertiajs/react';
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

    if (shop.cover_url) {
        const cover = document.createElement('img');
        cover.src = shop.cover_url;
        cover.alt = '';
        cover.className = 'aspect-[3/1] w-full object-cover';
        root.append(cover);
    }

    const body = document.createElement('div');
    body.className = 'grid gap-1 p-3';

    const header = document.createElement('div');
    header.className = 'flex items-center gap-2';

    if (shop.logo_url) {
        const logo = document.createElement('img');
        logo.src = shop.logo_url;
        logo.alt = '';
        logo.className = 'size-8 shrink-0 border object-contain';
        header.append(logo);
    }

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
