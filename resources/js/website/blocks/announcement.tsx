import { cn } from '@/lib/utils';
import { ArrowRight, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { useBlockAttributes } from '../block-shell';
import { renamedIcons, siteIcons } from '../icons';
import { FOCUS_RING, SmartLink } from '../links';
import type { BlockProps } from './types';

const TONES = {
    brand: 'bg-site-primary text-site-primary-contrast',
    info: 'bg-sky-100 text-sky-950 dark:bg-sky-950 dark:text-sky-100',
    success: 'bg-emerald-100 text-emerald-950 dark:bg-emerald-950 dark:text-emerald-100',
    warning: 'bg-amber-100 text-amber-950 dark:bg-amber-950 dark:text-amber-100',
};

/** Stays closed for this visitor until the text changes. */
function storageKey(id: string, text: string) {
    let hash = 0;
    for (let i = 0; i < text.length; i++) {
        hash = (hash * 31 + text.charCodeAt(i)) | 0;
    }

    return `cp-announcement:${id}:${hash}`;
}

export default function AnnouncementBlock({ block }: BlockProps<'announcement'>) {
    const { text, tone, icon, link, dismissible } = block.data;
    const [closed, setClosed] = useState(false);
    const { className: customClass, ...attributes } = useBlockAttributes(block.settings);
    const key = storageKey(block.id, text);
    const Icon = icon ? siteIcons[renamedIcons[icon] ?? icon] : null;

    useEffect(() => {
        try {
            setClosed(dismissible && window.localStorage.getItem(key) === '1');
        } catch {
            // Storage blocked: show it every time.
        }
    }, [dismissible, key]);

    if (closed) {
        return null;
    }

    const close = () => {
        setClosed(true);
        try {
            window.localStorage.setItem(key, '1');
        } catch {
            // Storage blocked: closed for this page view only.
        }
    };

    const visibility = { all: '', desktop: 'hidden md:block', mobile: 'md:hidden' }[block.settings.visibility ?? 'all'];

    return (
        <aside {...attributes} aria-label="Announcement" className={cn(TONES[tone], visibility, customClass)}>
            <div className="max-w-site mx-auto flex items-center gap-3 px-6 py-3 text-sm">
                <p className="flex flex-1 flex-wrap items-center justify-center gap-x-3 gap-y-1 text-center">
                    {Icon && <Icon className="size-4 shrink-0" aria-hidden="true" />}
                    <span className="font-medium">{text}</span>
                    {link && (
                        <SmartLink
                            href={link.url}
                            className={cn('inline-flex items-center gap-1 rounded-sm font-semibold underline underline-offset-2', FOCUS_RING)}
                        >
                            {link.label}
                            <ArrowRight className="size-3.5" aria-hidden="true" />
                        </SmartLink>
                    )}
                </p>
                {dismissible && (
                    <button
                        type="button"
                        onClick={close}
                        className={cn('-mr-2 inline-flex size-9 shrink-0 items-center justify-center rounded-full hover:bg-black/10', FOCUS_RING)}
                    >
                        <X className="size-4" aria-hidden="true" />
                        <span className="sr-only">Close announcement</span>
                    </button>
                )}
            </div>
        </aside>
    );
}
