import type { PublicImage } from '@/types/website';

export function SiteImage({
    image,
    className,
    sizes,
    priority = false,
}: {
    image: PublicImage;
    className?: string;
    sizes?: string;
    priority?: boolean;
}) {
    return (
        <img
            src={image.url}
            alt={image.alt}
            width={image.width ?? undefined}
            height={image.height ?? undefined}
            sizes={sizes}
            loading={priority ? 'eager' : 'lazy'}
            fetchPriority={priority ? 'high' : undefined}
            decoding="async"
            className={className}
        />
    );
}
