import { cn } from '@/lib/utils';
import { BlockHeading, BlockShell } from '../block-shell';
import { Buttons } from '../links';
import type { BlockProps } from './types';

export default function CallToActionBlock({ block, nested }: BlockProps<'call_to_action'>) {
    const { variant, heading, text, buttons } = block.data;
    const split = variant === 'split';

    return (
        <BlockShell settings={{ ...block.settings, background: block.settings.background ?? 'muted' }} nested={nested}>
            <div className={cn(split ? 'flex flex-col gap-8 md:flex-row md:items-center md:justify-between' : 'mx-auto max-w-2xl text-center')}>
                <div className={cn(split && 'max-w-2xl')}>
                    <BlockHeading>{heading}</BlockHeading>
                    {text && <p className="text-site-text-muted mt-4 text-lg leading-relaxed">{text}</p>}
                </div>
                <Buttons buttons={buttons} className={cn(split ? 'shrink-0' : 'mt-8 justify-center')} />
            </div>
        </BlockShell>
    );
}
