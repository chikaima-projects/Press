import { cn } from '@/lib/utils';
import type { SocialLink } from '@/types/website';
import { FOCUS_RING } from '../links';
import { socialNetwork } from '../social';

/** Icon links to social profiles; each opens in a new tab. */
export function SocialIcons({
    links,
    label,
    className,
    size = 'md',
}: {
    links: SocialLink[];
    label: string;
    className?: string;
    size?: 'sm' | 'md';
}) {
    return (
        <ul className={cn('flex flex-wrap gap-1', className)} aria-label={label}>
            {links.map((link, index) => {
                const network = socialNetwork(link.network);
                const Icon = network.icon;

                return (
                    <li key={index}>
                        <a
                            href={link.url}
                            target="_blank"
                            rel="noopener"
                            className={cn(
                                'text-site-text-muted hover:text-site-primary hover:bg-site-muted inline-flex items-center justify-center rounded-full transition',
                                size === 'sm' ? 'size-9' : 'size-11',
                                FOCUS_RING,
                            )}
                        >
                            <Icon className={size === 'sm' ? 'size-4' : 'size-5'} aria-hidden="true" />
                            <span className="sr-only">{network.label} (opens in a new tab)</span>
                        </a>
                    </li>
                );
            })}
        </ul>
    );
}
