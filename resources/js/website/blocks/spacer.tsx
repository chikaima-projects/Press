import { cn } from '@/lib/utils';
import { BlockShell } from '../block-shell';
import type { BlockProps } from './types';

const SIZES = { xs: 'h-4', sm: 'h-8', md: 'h-16', lg: 'h-24', xl: 'h-36' };
const DIVIDERS = { none: '', line: 'border-solid', dashed: 'border-dashed', dotted: 'border-dotted' };

export default function SpacerBlock({ block, nested }: BlockProps<'spacer'>) {
    const { size, divider } = block.data;

    return (
        <BlockShell settings={block.settings} nested={nested} defaultPadding="none">
            <div className={cn('flex items-center', SIZES[size])} aria-hidden={divider === 'none' ? true : undefined}>
                {divider !== 'none' && <hr className={cn('border-site-border w-full border-t', DIVIDERS[divider])} />}
            </div>
        </BlockShell>
    );
}
