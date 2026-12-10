import { cn } from '@/lib/utils';
import type { SharedData } from '@/types';
import type { BlogArchive, PostPage } from '@/types/website';
import { FOCUS_RING } from '@/website/links';
import PostCard from '@/website/post-card';
import PublicLayout from '@/website/public-layout';
import { Link, usePage } from '@inertiajs/react';

export default function WebsiteBlog({
    archive,
    posts,
    layout,
    document_title,
}: {
    archive: BlogArchive;
    posts: PostPage;
    layout: 'grid' | 'list';
    document_title: string;
}) {
    const { site } = usePage<SharedData>().props;
    const timeZone = site?.timezone || 'UTC';
    const featuredIds = new Set(archive.featured.map((post) => post.id));
    const list = posts.data.filter((post) => !featuredIds.has(post.id));
    const label = archive.kind === 'category' ? 'Category' : archive.kind === 'tag' ? 'Tag' : null;

    return (
        <PublicLayout title={document_title}>
            <div className="max-w-site py-site-section mx-auto px-6">
                <header className="max-w-2xl">
                    {label && <p className="text-site-primary mb-2 text-sm font-semibold tracking-wide uppercase">{label}</p>}
                    <h1 className="font-site-heading text-4xl font-bold tracking-tight md:text-5xl">{archive.title}</h1>
                    {archive.description && <p className="text-site-text-muted mt-4 text-lg">{archive.description}</p>}
                </header>

                {archive.featured.length > 0 && (
                    <section aria-labelledby="featured-heading" className="mt-12">
                        <h2 id="featured-heading" className="sr-only">
                            Featured posts
                        </h2>
                        <div className="grid gap-10 md:grid-cols-3">
                            {archive.featured.map((post) => (
                                <PostCard key={post.id} post={post} timeZone={timeZone} />
                            ))}
                        </div>
                    </section>
                )}

                {list.length === 0 && archive.featured.length === 0 ? (
                    <p className="text-site-text-muted mt-12">No posts yet. Check back soon.</p>
                ) : (
                    <section aria-labelledby="latest-heading">
                        {/* Post titles are h3, so the list needs an h2 above them. */}
                        <h2 id="latest-heading" className="sr-only">
                            Latest posts
                        </h2>
                        <div className={cn('mt-12 grid gap-10', layout === 'grid' ? 'sm:grid-cols-2 lg:grid-cols-3' : 'max-w-site-content')}>
                            {list.map((post) => (
                                <PostCard key={post.id} post={post} layout={layout} timeZone={timeZone} />
                            ))}
                        </div>
                    </section>
                )}

                {posts.last_page > 1 && (
                    <nav aria-label="Pagination" className="border-site-border mt-16 flex items-center justify-between border-t pt-6 text-sm">
                        {posts.prev_url ? (
                            <Link href={posts.prev_url} className={cn('hover:text-site-primary rounded-md font-semibold', FOCUS_RING)}>
                                ← Newer posts
                            </Link>
                        ) : (
                            <span />
                        )}
                        <span className="text-site-text-muted">
                            Page {posts.current_page} of {posts.last_page}
                        </span>
                        {posts.next_url ? (
                            <Link href={posts.next_url} className={cn('hover:text-site-primary rounded-md font-semibold', FOCUS_RING)}>
                                Older posts →
                            </Link>
                        ) : (
                            <span />
                        )}
                    </nav>
                )}
            </div>
        </PublicLayout>
    );
}
