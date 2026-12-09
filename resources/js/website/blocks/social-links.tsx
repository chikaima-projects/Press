import { cn } from '@/lib/utils';
import { BlockHeading, BlockShell } from '../block-shell';
import { FOCUS_RING } from '../links';
import { socialNetwork } from '../social';
import { SocialIcons } from './social-icons';
import type { BlockProps } from './types';

export default function SocialLinksBlock({ block, nested }: BlockProps<'social_links'>) {
    const { variant, heading, links } = block.data;
    const align = block.settings.alignment === 'center' ? 'justify-center' : block.settings.alignment === 'right' ? 'justify-end' : '';

    return (
        <BlockShell settings={block.settings} nested={nested}>
            {heading && <BlockHeading className="mb-6 text-2xl md:text-3xl">{heading}</BlockHeading>}
            {variant === 'icons' ? (
                <SocialIcons links={links} label={heading || 'Social media'} className={align} />
            ) : (
                <ul className={cn('flex flex-wrap gap-3', align)} aria-label={heading || 'Social media'}>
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
                                        'rounded-site-button border-site-border hover:bg-site-muted inline-flex min-h-11 items-center gap-2 border px-4 text-sm font-semibold transition',
                                        FOCUS_RING,
                                    )}
                                >
                                    <Icon className="size-4" aria-hidden="true" />
                                    {network.label}
                                    <span className="sr-only"> (opens in a new tab)</span>
                                </a>
                            </li>
                        );
                    })}
                </ul>
            )}
        </BlockShell>
    );
}
