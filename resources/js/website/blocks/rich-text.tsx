import { BlockShell } from '../block-shell';
import type { BlockProps } from './types';

/**
 * The HTML was built on the server from allow-listed rich text JSON with
 * every value escaped (App\Blocks\RichText\RichTextRenderer); it never
 * contains markup typed by an editor.
 */
export default function RichTextBlock({ block, nested }: BlockProps<'rich_text'>) {
    return (
        <BlockShell settings={block.settings} nested={nested} defaultWidth="narrow" defaultPadding="sm">
            <div className="prose site-prose md:prose-lg max-w-none" dangerouslySetInnerHTML={{ __html: block.data.html }} />
        </BlockShell>
    );
}
