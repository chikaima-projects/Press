import { cn } from '@/lib/utils';
import { BlockShell } from '../block-shell';
import { BlockList } from '../page-renderer';
import type { BlockProps } from './types';

const LAYOUTS = {
    single: '',
    two_equal: 'md:grid-cols-2',
    two_asymmetric: 'md:grid-cols-[2fr_1fr]',
    three: 'md:grid-cols-3',
};

export default function SectionBlock({ block }: BlockProps<'section'>) {
    return (
        <BlockShell settings={block.settings}>
            <div className={cn('grid gap-8 md:gap-12', LAYOUTS[block.data.variant])}>
                {block.data.columns.map((column, index) => (
                    <div key={index} className="flex min-w-0 flex-col gap-6">
                        <BlockList blocks={column.blocks} nested />
                    </div>
                ))}
            </div>
        </BlockShell>
    );
}
