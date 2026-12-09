import { cn } from '@/lib/utils';
import type { PublicPage } from '@/types/website';
import { PageRenderer } from '@/website/page-renderer';
import PublicLayout from '@/website/public-layout';

/** Blocks that provide their own main heading, so the page title is not repeated. */
const HEADING_BLOCKS = ['hero', 'image_text'];

export default function WebsitePage({ page, preview, document_title }: { page: PublicPage; preview: boolean; document_title: string }) {
    const blank = page.template === 'blank';
    const showTitle = ['default', 'narrow', 'sidebar'].includes(page.template) && !HEADING_BLOCKS.includes(page.blocks[0]?.type ?? '');

    return (
        <PublicLayout title={document_title} showHeader={!blank && page.show_header} showFooter={!blank && page.show_footer} preview={preview}>
            <article className={cn(page.template === 'narrow' && 'max-w-site-content mx-auto')}>
                {showTitle && (
                    <header className="max-w-site mx-auto px-6 pt-14 md:pt-20">
                        <h1 className="font-site-heading text-4xl font-bold tracking-tight text-balance md:text-5xl">{page.title}</h1>
                    </header>
                )}
                <PageRenderer blocks={page.blocks} preview={preview} />
            </article>
        </PublicLayout>
    );
}
