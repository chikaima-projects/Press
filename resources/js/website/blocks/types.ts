import type { BlockType, PublicBlock } from '@/types/website';

export interface BlockProps<T extends BlockType> {
    block: PublicBlock<T>;
    /** Inside a section column: no page container or outer spacing. */
    nested: boolean;
    /** First block on the page: its main heading becomes the page's h1. */
    first: boolean;
}
