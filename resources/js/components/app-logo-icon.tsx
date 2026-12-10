import { cn } from '@/lib/utils';
import { type SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import type { ComponentPropsWithoutRef } from 'react';

type AppLogoIconProps = ComponentPropsWithoutRef<'img'>;

const DEFAULT_LOGO = '/logos/logo.png';

function address(logo: string | null | undefined): string | null {
    const value = logo?.trim();

    if (!value) {
        return null;
    }

    return value.startsWith('http://') || value.startsWith('https://') || value.startsWith('/') ? value : `/${value}`;
}

/**
 * The site's logo. When Site Settings has a logo for dark mode, that one is
 * shown instead while dark mode is on.
 */
export default function AppLogoIcon({ className, alt, ...props }: AppLogoIconProps) {
    const { site } = usePage<SharedData>().props;
    const light = address(site.logo) ?? DEFAULT_LOGO;
    const dark = address(site.logo_dark);
    const classes = className ?? 'h-full w-full object-contain';

    const image = (src: string, extra?: string, fallback = DEFAULT_LOGO) => (
        <img
            src={src}
            alt={alt ?? site.name}
            className={cn(classes, extra)}
            onError={(event) => {
                if (!event.currentTarget.src.endsWith(fallback)) {
                    event.currentTarget.src = fallback;
                }
            }}
            {...props}
        />
    );

    if (!dark) {
        return image(light);
    }

    return (
        <>
            {image(light, 'dark:hidden')}
            {image(dark, 'hidden dark:block', light)}
        </>
    );
}
