import { cn } from '@/lib/utils';
import type { BlockSettings } from '@/types/website';
import { createContext, useContext, type ReactNode } from 'react';

const BACKGROUNDS: Record<NonNullable<BlockSettings['background']>, string> = {
    none: '',
    surface: 'bg-site-surface',
    muted: 'bg-site-muted',
    primary: 'site-inverse bg-site-primary text-site-primary-contrast',
    secondary: 'site-inverse bg-site-secondary text-site-secondary-contrast',
    accent: 'site-inverse bg-site-accent text-site-accent-contrast',
    dark: 'site-inverse bg-site-dark text-white',
};

const TEXT_COLORS: Record<NonNullable<BlockSettings['text_color']>, string> = {
    default: '',
    muted: 'text-site-text-muted',
    primary: 'text-site-primary',
    inverse: 'site-inverse text-white',
};

const PADDING: Record<NonNullable<BlockSettings['padding']>, string> = {
    none: 'py-0',
    sm: 'py-[calc(var(--spacing-site-section)*0.5)]',
    md: 'py-site-section',
    lg: 'py-[calc(var(--spacing-site-section)*1.4)]',
    xl: 'py-[calc(var(--spacing-site-section)*1.9)]',
};

const WIDTHS: Record<NonNullable<BlockSettings['width']>, string> = {
    narrow: 'max-w-site-content',
    default: 'max-w-site',
    wide: 'max-w-site-wide',
    full: 'max-w-none',
};

const ALIGNMENT: Record<NonNullable<BlockSettings['alignment']>, string> = {
    left: 'text-left',
    center: 'text-center',
    right: 'text-right',
};

const VISIBILITY: Record<NonNullable<BlockSettings['visibility']>, string> = {
    all: '',
    desktop: 'hidden md:block',
    mobile: 'md:hidden',
};

/** The block being rendered, set by BlockList for every block (nested ones too). */
export const BlockIdentity = createContext<{ id: string; type: string } | null>(null);

/**
 * Hooks for links and the site's custom CSS on a block's outer element: the
 * editor's HTML id (or "block-{id}", stable across saves), data-block and
 * data-block-type, and the editor's CSS classes (add them to className).
 */
export function useBlockAttributes(settings: BlockSettings) {
    const identity = useContext(BlockIdentity);

    return {
        id: settings.anchor || (identity ? `block-${identity.id}` : undefined),
        'data-block': identity?.id,
        'data-block-type': identity?.type,
        className: settings.css_class || undefined,
    };
}

/**
 * Applies a block's shared presentation settings (design tokens only) and
 * the page container. Blocks nested in a section column skip the container
 * and outer spacing.
 */
export function BlockShell({
    settings,
    nested = false,
    defaultPadding = 'md',
    defaultWidth = 'default',
    className,
    children,
}: {
    settings: BlockSettings;
    nested?: boolean;
    defaultPadding?: NonNullable<BlockSettings['padding']>;
    defaultWidth?: NonNullable<BlockSettings['width']>;
    className?: string;
    children: ReactNode;
}) {
    const width = settings.width ?? defaultWidth;
    const hasBackground = !!settings.background && settings.background !== 'none';
    // A coloured background already picks a readable text colour for itself;
    // a text colour on top could make the text unreadable (white on a light
    // primary in dark mode, for example).
    const coloured = ['primary', 'secondary', 'accent', 'dark'].includes(settings.background ?? 'none');
    const { className: customClass, ...attributes } = useBlockAttributes(settings);

    return (
        <section
            {...attributes}
            className={cn(
                'scroll-mt-24',
                BACKGROUNDS[settings.background ?? 'none'],
                coloured ? '' : TEXT_COLORS[settings.text_color ?? 'default'],
                ALIGNMENT[settings.alignment ?? 'left'],
                VISIBILITY[settings.visibility ?? 'all'],
                nested ? (hasBackground ? 'rounded-site p-site-card' : '') : PADDING[settings.padding ?? defaultPadding],
                className,
                customClass,
            )}
        >
            {nested ? children : <div className={cn('mx-auto', WIDTHS[width], width === 'full' ? '' : 'px-6')}>{children}</div>}
        </section>
    );
}

export function BlockHeading({ children, className, as: Tag = 'h2' }: { children: ReactNode; className?: string; as?: 'h1' | 'h2' | 'h3' }) {
    return <Tag className={cn('font-site-heading text-3xl font-bold tracking-tight text-balance md:text-4xl', className)}>{children}</Tag>;
}
