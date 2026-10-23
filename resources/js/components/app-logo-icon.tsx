import type { ImgHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

export default function AppLogoIcon({
    alt = 'Stallohub',
    className,
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/logo/Stallohub.png"
            alt={alt}
            className={cn('object-contain', className)}
            {...props}
        />
    );
}
