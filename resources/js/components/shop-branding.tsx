import { useCallback, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

/** Shown for shops that have no cover yet, or whose cover cannot load. */
export const SHOP_COVER_FALLBACK = '/images/shop-cover-fallback.jpg';

/** The StalloHub logo stands in for a missing shop logo (light version; dark mode swaps it). */
export const SHOP_LOGO_FALLBACK = '/logo/Stallohub.png';

/**
 * Whether the image at `url` should give way to the fallback: there is none, or it failed to load.
 * The check on mount catches images that already failed before React hydrated the page, when
 * onError would have fired with nobody listening.
 */
function useImageFailed(url: string | null) {
    const [failedUrl, setFailedUrl] = useState<string | null>(null);

    const ref = useCallback(
        (image: HTMLImageElement | null) => {
            if (image?.complete && image.naturalWidth === 0) {
                setFailedUrl(url);
            }
        },
        [url],
    );

    return {
        failed: url === null || failedUrl === url,
        imageProps: { ref, onError: () => setFailedUrl(url) },
    };
}

/**
 * The shop's cover, or the StalloHub shopping photo when there is none or it fails to load.
 */
export function ShopCover({
    url,
    className,
    loading,
}: {
    url: string | null;
    className?: string;
    loading?: 'lazy' | 'eager';
}) {
    const { failed, imageProps } = useImageFailed(url);

    return (
        <img
            {...(failed ? {} : imageProps)}
            src={failed ? SHOP_COVER_FALLBACK : url!}
            alt=""
            loading={loading}
            className={cn('object-cover', className)}
        />
    );
}

/**
 * The shop's logo, or the StalloHub logo (light or dark to match the theme). Fills its sized parent.
 */
export function ShopLogo({
    url,
    alt = '',
    fit = 'contain',
    loading,
}: {
    url: string | null;
    alt?: string;
    fit?: 'contain' | 'cover';
    loading?: 'lazy' | 'eager';
}) {
    const { failed, imageProps } = useImageFailed(url);

    if (failed) {
        return (
            <AppLogoIcon
                alt={alt}
                loading={loading}
                className="size-full p-1"
            />
        );
    }

    return (
        <img
            {...imageProps}
            src={url!}
            alt={alt}
            loading={loading}
            className={cn(
                'size-full',
                fit === 'cover' ? 'object-cover' : 'object-contain',
            )}
        />
    );
}
