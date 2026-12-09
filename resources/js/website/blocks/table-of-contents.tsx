import { cn } from '@/lib/utils';
import { BlockShell } from '../block-shell';
import { FOCUS_RING } from '../links';
import type { BlockProps } from './types';

export default function TableOfContentsBlock({ block, nested }: BlockProps<'table_of_contents'>) {
    const { heading, headings } = block.data;
    const title = heading || 'On this page';

    return (
        <BlockShell settings={block.settings} nested={nested} defaultWidth="narrow" defaultPadding="sm">
            <nav aria-label={title} className="rounded-site border-site-border border px-6 py-5 text-left">
                <p className="mb-3 text-sm font-semibold">{title}</p>
                <ol className="space-y-1.5 text-sm">
                    {headings.map((item) => (
                        <li key={item.id} className={cn(item.level > 2 && 'pl-4')}>
                            <a href={`#${item.id}`} className={cn('text-site-text-muted hover:text-site-primary rounded-sm', FOCUS_RING)}>
                                {item.text}
                            </a>
                        </li>
                    ))}
                </ol>
            </nav>
        </BlockShell>
    );
}
