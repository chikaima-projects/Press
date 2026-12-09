import { cn } from '@/lib/utils';
import { BlockHeading, BlockShell } from '../block-shell';
import { SiteImage } from '../image';
import { Buttons } from '../links';
import type { BlockProps } from './types';

export default function HeroBlock({ block, nested, first }: BlockProps<'hero'>) {
    const { variant, heading, subheading, image, buttons } = block.data;
    const settings = { ...block.settings, alignment: block.settings.alignment ?? (variant === 'split' ? 'left' : 'center') };
    const centered = settings.alignment === 'center';
    const level = first ? 'h1' : 'h2';

    const text = (
        <div className={cn('max-w-3xl', centered && 'mx-auto', settings.alignment === 'right' && 'ml-auto')}>
            <BlockHeading as={level} className="text-4xl md:text-6xl">
                {heading}
            </BlockHeading>
            {subheading && <p className="text-site-text-muted mt-6 text-lg leading-relaxed text-pretty md:text-xl">{subheading}</p>}
            <Buttons buttons={buttons} className={cn('mt-8', centered && 'justify-center', settings.alignment === 'right' && 'justify-end')} />
        </div>
    );

    if (variant === 'background_image' && image) {
        return (
            <BlockShell
                settings={{ ...settings, background: settings.background ?? 'dark' }}
                nested={nested}
                defaultPadding="xl"
                className="relative isolate overflow-hidden"
            >
                <SiteImage image={{ ...image, alt: '' }} priority={first} className="absolute inset-0 -z-10 size-full object-cover" />
                <div className="absolute inset-0 -z-10 bg-black/55" aria-hidden="true" />
                <div className="site-inverse text-white">{text}</div>
            </BlockShell>
        );
    }

    if (variant === 'split' && image) {
        return (
            <BlockShell settings={settings} nested={nested} defaultPadding="lg">
                <div className="grid items-center gap-12 md:grid-cols-2">
                    {text}
                    <SiteImage
                        image={image}
                        priority={first}
                        sizes="(min-width: 768px) 50vw, 100vw"
                        className="rounded-site w-full object-cover shadow-xl"
                    />
                </div>
            </BlockShell>
        );
    }

    return (
        <BlockShell settings={settings} nested={nested} defaultPadding="xl">
            {text}
        </BlockShell>
    );
}
