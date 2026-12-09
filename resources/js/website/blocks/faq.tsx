import { ChevronDown } from 'lucide-react';
import { BlockHeading, BlockShell } from '../block-shell';
import type { BlockProps } from './types';

/**
 * Native <details> elements: keyboard and screen-reader accessible, and
 * the answers are in the HTML for search engines without any JavaScript.
 */
export default function FaqBlock({ block, nested }: BlockProps<'faq'>) {
    const { heading, items } = block.data;

    return (
        <BlockShell settings={block.settings} nested={nested} defaultWidth="narrow">
            {heading && <BlockHeading className="mb-8">{heading}</BlockHeading>}
            <div className="divide-site-border border-site-border divide-y border-y text-left">
                {items.map((item, index) => (
                    <details key={index} className="group">
                        <summary className="focus-visible:outline-site-primary flex cursor-pointer list-none items-center justify-between gap-4 py-5 font-semibold focus-visible:outline-2 [&::-webkit-details-marker]:hidden">
                            {item.question}
                            <ChevronDown className="text-site-text-muted size-5 shrink-0 transition group-open:rotate-180" aria-hidden="true" />
                        </summary>
                        <p className="text-site-text-muted pb-5 leading-relaxed whitespace-pre-line">{item.answer}</p>
                    </details>
                ))}
            </div>
        </BlockShell>
    );
}
