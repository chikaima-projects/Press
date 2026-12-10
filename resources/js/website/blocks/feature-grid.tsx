import { cn } from '@/lib/utils';
import { ArrowRight } from 'lucide-react';
import { BlockHeading, BlockShell } from '../block-shell';
import { renamedIcons, siteIcons } from '../icons';
import { FOCUS_RING, SmartLink } from '../links';
import { itemHeadingTag } from './intro';
import type { BlockProps } from './types';

const COLUMNS = { 2: 'sm:grid-cols-2', 3: 'sm:grid-cols-2 lg:grid-cols-3', 4: 'sm:grid-cols-2 lg:grid-cols-4' };

export default function FeatureGridBlock({ block, nested }: BlockProps<'feature_grid'>) {
    const { heading, intro, columns, items } = block.data;
    const Title = itemHeadingTag(heading);
    const centered = block.settings.alignment === 'center';

    return (
        <BlockShell settings={block.settings} nested={nested}>
            {(heading || intro) && (
                <div className={cn('mb-12 max-w-2xl', centered && 'mx-auto')}>
                    {heading && <BlockHeading>{heading}</BlockHeading>}
                    {intro && <p className="text-site-text-muted mt-4 text-lg leading-relaxed">{intro}</p>}
                </div>
            )}
            <ul className={cn('grid gap-6', COLUMNS[columns])}>
                {items.map((item, index) => {
                    const Icon = item.icon ? siteIcons[renamedIcons[item.icon] ?? item.icon] : null;

                    return (
                        <li key={index} className="site-card flex flex-col text-left">
                            {Icon && (
                                <span className="rounded-site bg-site-primary/10 text-site-primary mb-5 inline-flex size-11 items-center justify-center">
                                    <Icon className="size-5" aria-hidden="true" />
                                </span>
                            )}
                            <Title className="font-site-heading text-lg font-semibold">{item.title}</Title>
                            {item.description && <p className="text-site-text-muted mt-2 leading-relaxed">{item.description}</p>}
                            {item.link && (
                                <SmartLink
                                    href={item.link.url}
                                    className={cn(
                                        'text-site-primary mt-auto inline-flex items-center gap-1 pt-4 text-sm font-semibold hover:underline',
                                        FOCUS_RING,
                                    )}
                                >
                                    {item.link.label}
                                    <ArrowRight className="size-4" aria-hidden="true" />
                                </SmartLink>
                            )}
                        </li>
                    );
                })}
            </ul>
        </BlockShell>
    );
}
