import type { ImgHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

export default function AppLogoIcon({
    className,
    ...props
}: ImgHTMLAttributes<HTMLImageElement>) {
    return (
        <img
            src="/logo-perpustakaan.png"
            alt="Logo Perpustakaan"
            width={80}
            height={80}
            decoding="async"
            className={cn('h-20 w-20 object-contain', className)}
            {...props}
        />
    );
}
