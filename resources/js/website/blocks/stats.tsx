import { cn } from '@/lib/utils';
import { useEffect, useRef, useState } from 'react';
import { BlockShell } from '../block-shell';
import { BlockIntro } from './intro';
import type { BlockProps } from './types';

type Item = BlockProps<'stats'>['block']['data']['items'][number];

const DURATION = 1200;

function format(value: number, decimals: number) {
    return new Intl.NumberFormat('en', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }).format(value);
}

/**
 * Counts up from zero the first time the number scrolls into view. The
 * server-rendered value is the final one, so it is correct without
 * JavaScript; screen readers always get the final value.
 */
function Counter({ item, animate }: { item: Item; animate: boolean }) {
    const ref = useRef<HTMLSpanElement>(null);
    const [shown, setShown] = useState(item.value);

    useEffect(() => {
        const element = ref.current;

        if (!animate || !element || window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
            return;
        }

        // Already on screen: leave the final value rather than flashing zero.
        if (element.getBoundingClientRect().top < window.innerHeight) {
            return;
        }

        setShown(0);
        let frame = 0;

        const observer = new IntersectionObserver(
            ([entry]) => {
                if (!entry.isIntersecting) {
                    return;
                }

                observer.disconnect();
                const start = performance.now();
                const tick = (now: number) => {
                    const progress = Math.min(1, (now - start) / DURATION);
                    setShown(item.value * (1 - Math.pow(1 - progress, 3)));

                    if (progress < 1) {
                        frame = requestAnimationFrame(tick);
                    }
                };
                frame = requestAnimationFrame(tick);
            },
            { threshold: 0.4 },
        );

        observer.observe(element);

        return () => {
            observer.disconnect();
            cancelAnimationFrame(frame);
        };
    }, [animate, item.value]);

    const final = `${item.prefix ?? ''}${format(item.value, item.decimals)}${item.suffix ?? ''}`;

    return (
        <span ref={ref} className="font-site-heading block text-4xl font-bold tracking-tight tabular-nums md:text-5xl">
            <span aria-hidden="true">
                {item.prefix}
                {format(shown, item.decimals)}
                {item.suffix}
            </span>
            <span className="sr-only">{final}</span>
        </span>
    );
}

export default function StatsBlock({ block, nested }: BlockProps<'stats'>) {
    const { heading, intro, animate, items } = block.data;
    const centered = block.settings.alignment === 'center';

    return (
        <BlockShell settings={block.settings} nested={nested}>
            <BlockIntro heading={heading} intro={intro} centered={centered} />
            <dl className={cn('grid gap-8 sm:grid-cols-2', items.length >= 4 ? 'lg:grid-cols-4' : items.length === 3 && 'lg:grid-cols-3')}>
                {items.map((item, index) => (
                    <div key={index} className="flex flex-col-reverse gap-2">
                        <dt>
                            <span className="block font-semibold">{item.label}</span>
                            {item.description && <span className="text-site-text-muted mt-1 block text-sm">{item.description}</span>}
                        </dt>
                        <dd className="text-site-primary">
                            <Counter item={item} animate={animate} />
                        </dd>
                    </div>
                ))}
            </dl>
        </BlockShell>
    );
}
