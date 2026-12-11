import { cn } from '@/lib/utils';
import type { SharedData } from '@/types';
import type { PostComments, PostSummary, PublicPost } from '@/types/website';
import Comments from '@/website/comments';
import { SiteImage } from '@/website/image';
import { FOCUS_RING } from '@/website/links';
import { PageRenderer } from '@/website/page-renderer';
import PostCard, { formatDate, PostMeta } from '@/website/post-card';
import PublicLayout from '@/website/public-layout';
import { Link, usePage } from '@inertiajs/react';

function ShareLinks({ url, title }: { url: string; title: string }) {
    const u = encodeURIComponent(url);
    const t = encodeURIComponent(title);
    const links = [
        { label: 'X', href: `https://x.com/intent/post?url=${u}&text=${t}` },
        { label: 'LinkedIn', href: `https://www.linkedin.com/sharing/share-offsite/?url=${u}` },
        { label: 'Facebook', href: `https://www.facebook.com/sharer/sharer.php?u=${u}` },
        { label: 'Email', href: `mailto:?subject=${t}&body=${u}` },
    ];

    return (
        <div className="flex flex-wrap items-center gap-2 text-sm">
            <span className="font-semibold">Share:</span>
            {links.map((link) => (
                <a
                    key={link.label}
                    href={link.href}
                    target={link.label === 'Email' ? undefined : '_blank'}
                    rel="noopener noreferrer"
                    className={cn('border-site-border text-site-text-muted hover:text-site-text rounded-full border px-3 py-1', FOCUS_RING)}
                >
                    {link.label}
                </a>
            ))}
        </div>
    );
}

export default function WebsitePost({
    post,
    related,
    comments,
    preview,
    document_title,
}: {
    post: PublicPost;
    related: PostSummary[];
    comments?: PostComments | null;
    preview: boolean;
    document_title: string;
}) {
    const { site } = usePage<SharedData>().props;
    const timeZone = site?.timezone || 'UTC';

    return (
        <PublicLayout title={document_title} preview={preview} cssId={post.css_id} cssClass={post.css_class}>
            <article>
                <header className="max-w-site-content mx-auto px-6 pt-14 md:pt-20">
                    <nav aria-label="Breadcrumb" className="text-site-text-muted mb-6 text-sm">
                        <Link href="/blog" className="hover:text-site-text">
                            Blog
                        </Link>
                        {post.categories[0] && (
                            <>
                                <span aria-hidden="true"> / </span>
                                <Link href={post.categories[0].url} className="hover:text-site-text">
                                    {post.categories[0].name}
                                </Link>
                            </>
                        )}
                    </nav>
                    <h1 className="font-site-heading text-4xl font-bold tracking-tight text-balance md:text-5xl">{post.title}</h1>
                    {post.excerpt && <p className="text-site-text-muted mt-5 text-xl leading-relaxed">{post.excerpt}</p>}
                    <PostMeta post={post} timeZone={timeZone} className="mt-6" />
                    {post.updated_at && (
                        <p className="text-site-text-muted mt-1 text-sm">
                            Updated <time dateTime={post.updated_at}>{formatDate(post.updated_at, timeZone)}</time>
                        </p>
                    )}
                </header>

                {post.featured_image && (
                    <div className="mx-auto mt-10 max-w-5xl px-6">
                        <SiteImage image={post.featured_image} priority className="rounded-site w-full object-cover" />
                    </div>
                )}

                {post.toc.length > 1 && (
                    <nav aria-label="Table of contents" className="rounded-site border-site-border mx-auto mt-10 max-w-3xl border px-6 py-5">
                        <p className="mb-3 text-sm font-semibold">In this article</p>
                        <ol className="space-y-1.5 text-sm">
                            {post.toc.map((heading) => (
                                <li key={heading.id} style={{ paddingLeft: `${(heading.level - 2) * 1}rem` }}>
                                    <a href={`#${heading.id}`} className="text-site-text-muted hover:text-site-primary">
                                        {heading.text}
                                    </a>
                                </li>
                            ))}
                        </ol>
                    </nav>
                )}

                <div className="py-6">
                    <PageRenderer blocks={post.blocks} preview={preview} />
                </div>

                <footer className="border-site-border max-w-site-content mx-auto space-y-6 border-t px-6 pt-8 pb-16">
                    {post.tags.length > 0 && (
                        <ul className="flex flex-wrap gap-2" aria-label="Tags">
                            {post.tags.map((tag) => (
                                <li key={tag.slug}>
                                    <Link href={tag.url} className="bg-site-muted hover:text-site-primary rounded-full px-3 py-1 text-sm">
                                        #{tag.name}
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                    {!preview && <ShareLinks url={post.url} title={post.title} />}
                </footer>
            </article>

            {!preview && comments && <Comments comments={comments} timeZone={timeZone} />}

            {related.length > 0 && (
                <aside aria-labelledby="related-heading" className="border-site-border bg-site-surface py-site-section border-t">
                    <div className="max-w-site mx-auto px-6">
                        <h2 id="related-heading" className="font-site-heading mb-8 text-2xl font-bold">
                            Related posts
                        </h2>
                        <div className="grid gap-10 md:grid-cols-3">
                            {related.map((item) => (
                                <PostCard key={item.id} post={item} timeZone={timeZone} />
                            ))}
                        </div>
                    </div>
                </aside>
            )}
        </PublicLayout>
    );
}
