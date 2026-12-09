import { BlockList } from '../page-renderer';
import type { BlockProps } from './types';

/** A reusable section: its blocks render as if they were on the page. */
export default function ReusableSectionBlock({ block, first }: BlockProps<'reusable_section'>) {
    return <BlockList blocks={block.data.blocks} startsPage={first === true} />;
}
