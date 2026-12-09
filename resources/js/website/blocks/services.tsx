import { cn } from '@/lib/utils';
import { BlockShell } from '../block-shell';
import { renamedIcons, siteIcons } from '../icons';
import { ArrowLink, BlockIntro, GRID_COLUMNS } from './intro';
import type { BlockProps } from './types';

export default function ServicesBlock({ block, nested }: BlockProps<'services'>) {
    const { heading, intro, columns, items } = block.data;

    return (
        <BlockShell settings={block.settings} nested={nested}>
            <BlockIntro heading={heading} intro={intro} centered={block.settings.alignment === 'center'} />
            <ul className={cn('grid gap-6', GRID_COLUMNS[columns])}>
                {items.map((item, index) => {
                    const Icon = item.icon ? siteIcons[renamedIcons[item.icon] ?? item.icon] : null;

                    return (
                        <li key={index} className="site-card flex flex-col text-left">
                            <div className="flex items-start justify-between gap-4">
                                {Icon && (
                                    <span className="rounded-site bg-site-primary/10 text-site-primary inline-flex size-11 shrink-0 items-center justify-center">
                                        <Icon className="size-5" aria-hidden="true" />
                                    </span>
                                )}
                                {item.price && (
                                    <span className="text-site-primary ml-auto text-sm font-semibold whitespace-nowrap">{item.price}</span>
                                )}
                            </div>
                            <h3 className={cn('font-site-heading text-lg font-semibold', (Icon || item.price) && 'mt-5')}>{item.title}</h3>
                            {item.description && <p className="text-site-text-muted mt-2 leading-relaxed">{item.description}</p>}
                            {item.link && (
                                <ArrowLink href={item.link.url} className="mt-auto pt-4">
                                    {item.link.label}
                                </ArrowLink>
                            )}
                        </li>
                    );
                })}
            </ul>
        </BlockShell>
    );
}
