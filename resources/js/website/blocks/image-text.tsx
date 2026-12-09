import { cn } from '@/lib/utils';
import { BlockHeading, BlockShell } from '../block-shell';
import { SiteImage } from '../image';
import { Buttons } from '../links';
import type { BlockProps } from './types';

export default function ImageTextBlock({ block, nested, first }: BlockProps<'image_text'>) {
    const { image, image_position, eyebrow, heading, text, buttons } = block.data;

    return (
        <BlockShell settings={block.settings} nested={nested}>
            <div className="grid items-center gap-10 md:grid-cols-2 md:gap-16">
                {image && (
                    <SiteImage
                        image={image}
                        sizes="(min-width: 768px) 50vw, 100vw"
                        className={cn('rounded-site w-full object-cover', image_position === 'right' && 'md:order-last')}
                    />
                )}
                <div className={cn(!image && 'md:col-span-2')}>
                    {eyebrow && <p className="text-site-primary mb-3 text-sm font-semibold tracking-wide uppercase">{eyebrow}</p>}
                    <BlockHeading as={first ? 'h1' : 'h2'}>{heading}</BlockHeading>
                    {text && <p className="text-site-text-muted mt-5 text-lg leading-relaxed whitespace-pre-line">{text}</p>}
                    <Buttons buttons={buttons} className="mt-8" />
                </div>
            </div>
        </BlockShell>
    );
}
