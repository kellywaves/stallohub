import { useEffect, useRef, useState } from 'react';
import type { ImageName, ImagePreviews } from './types';

/**
 * Temporary URLs to preview the picked images. Each is released when replaced or when the
 * page closes.
 */
export function useImagePreviews() {
    const [previews, setPreviews] = useState<ImagePreviews>({
        logo: null,
        cover: null,
    });
    const latest = useRef(previews);

    useEffect(() => {
        latest.current = previews;
    }, [previews]);

    useEffect(
        () => () =>
            Object.values(latest.current).forEach(
                (url) => url && URL.revokeObjectURL(url),
            ),
        [],
    );

    const preview = (name: ImageName, file: File | null) =>
        setPreviews((current) => {
            if (current[name]) {
                URL.revokeObjectURL(current[name]);
            }

            return {
                ...current,
                [name]: file ? URL.createObjectURL(file) : null,
            };
        });

    return [previews, preview] as const;
}
