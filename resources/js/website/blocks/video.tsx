import { cn } from '@/lib/utils';
import { Play } from 'lucide-react';
import { useState } from 'react';
import { BlockShell } from '../block-shell';
import { FOCUS_RING } from '../links';
import type { BlockProps } from './types';

const RATIOS = {
    '16:9': 'aspect-video',
    '4:3': 'aspect-[4/3]',
    '1:1': 'aspect-square max-w-xl mx-auto',
    '9:16': 'aspect-[9/16] max-w-sm mx-auto',
};

/**
 * Nothing is requested from YouTube or Vimeo until the visitor presses
 * play; the embeds use the providers' privacy-enhanced modes.
 */
export default function VideoBlock({ block, nested }: BlockProps<'video'>) {
    const { provider, embed_url, watch_url, title, caption, aspect_ratio } = block.data;
    const [playing, setPlaying] = useState(false);
    const providerName = provider === 'youtube' ? 'YouTube' : 'Vimeo';

    return (
        <BlockShell settings={block.settings} nested={nested} defaultWidth="narrow">
            <figure>
                <div className={cn('rounded-site bg-site-dark relative w-full overflow-hidden', RATIOS[aspect_ratio])}>
                    {playing ? (
                        <iframe
                            src={`${embed_url}&autoplay=1`}
                            title={title}
                            className="absolute inset-0 size-full"
                            allow="autoplay; fullscreen; picture-in-picture; encrypted-media"
                            allowFullScreen
                            referrerPolicy="strict-origin-when-cross-origin"
                        />
                    ) : (
                        <button
                            type="button"
                            onClick={() => setPlaying(true)}
                            className={cn(
                                'group absolute inset-0 flex size-full flex-col items-center justify-center gap-4 p-6 text-white',
                                FOCUS_RING,
                            )}
                        >
                            <span className="bg-site-primary text-site-primary-contrast flex size-16 items-center justify-center rounded-full shadow-lg transition group-hover:scale-105">
                                <Play className="ml-1 size-7" aria-hidden="true" />
                            </span>
                            <span className="text-lg font-semibold text-balance">
                                <span className="sr-only">Play video: </span>
                                {title}
                            </span>
                            <span className="text-xs text-white/70">Loads from {providerName} when you press play</span>
                        </button>
                    )}
                </div>
                <figcaption className="text-site-text-muted mt-3 flex flex-wrap justify-between gap-2 text-sm">
                    <span>{caption}</span>
                    <a href={watch_url} rel="noopener" target="_blank" className="hover:text-site-text underline underline-offset-4">
                        Watch on {providerName}
                    </a>
                </figcaption>
            </figure>
        </BlockShell>
    );
}
