import { cn } from '@/lib/utils';
import { ArrowRight } from 'lucide-react';
import { BlockHeading } from '../block-shell';
import { FOCUS_RING, SmartLink } from '../links';

/** Optional heading and intro text above a block's content. */
export function BlockIntro({ heading, intro, centered = false }: { heading: string | null; intro?: string | null; centered?: boolean }) {
    if (!heading && !intro) {
        return null;
    }

    return (
        <div className={cn('mb-12 max-w-2xl', centered && 'mx-auto')}>
            {heading && <BlockHeading>{heading}</BlockHeading>}
            {intro && <p className="text-site-text-muted mt-4 text-lg leading-relaxed">{intro}</p>}
        </div>
    );
}

/**
 * Heading level for the titles of a block's items: one level below the
 * block's own heading, or h2 when the block has none, so the outline never
 * skips a level.
 */
export function itemHeadingTag(heading: string | null | undefined): 'h2' | 'h3' {
    return heading ? 'h3' : 'h2';
}

export const GRID_COLUMNS = { 2: 'sm:grid-cols-2', 3: 'sm:grid-cols-2 lg:grid-cols-3', 4: 'sm:grid-cols-2 lg:grid-cols-4' } as const;

/** A text link with an arrow, for "Learn more" style links. */
export function ArrowLink({ href, children, className }: { href: string; children: string; className?: string }) {
    return (
        <SmartLink
            href={href}
            className={cn('text-site-primary inline-flex items-center gap-1 text-sm font-semibold hover:underline', FOCUS_RING, className)}
        >
            {children}
            <ArrowRight className="size-4" aria-hidden="true" />
        </SmartLink>
    );
}
