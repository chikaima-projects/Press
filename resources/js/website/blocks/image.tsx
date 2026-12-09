import { cn } from '@/lib/utils';
import { BlockShell } from '../block-shell';
import { SiteImage } from '../image';
import type { BlockProps } from './types';

const ALIGNMENT = {
    left: 'mr-auto max-w-xl',
    center: 'mx-auto max-w-site-content',
    right: 'ml-auto max-w-xl',
    wide: 'mx-auto',
    full: '',
};

export default function ImageBlock({ block, nested, first }: BlockProps<'image'>) {
    const { image, caption, alignment } = block.data;
    const full = alignment === 'full';

    return (
        <BlockShell settings={{ ...block.settings, width: full ? 'full' : block.settings.width }} nested={nested} defaultPadding="sm">
            <figure className={ALIGNMENT[alignment]}>
                <SiteImage image={image} priority={first} className={cn('w-full', !full && 'rounded-site')} />
                {caption && <figcaption className={cn('text-site-text-muted mt-3 text-sm', full && 'px-6')}>{caption}</figcaption>}
            </figure>
        </BlockShell>
    );
}
