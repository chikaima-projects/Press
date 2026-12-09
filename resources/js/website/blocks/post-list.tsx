import { cn } from '@/lib/utils';
import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { BlockShell } from '../block-shell';
import PostCard from '../post-card';
import { ArrowLink, BlockIntro } from './intro';
import type { BlockProps } from './types';

export default function PostListBlock({ block, nested }: BlockProps<'post_list'>) {
    const { variant, heading, intro, posts, more } = block.data;
    const { site } = usePage<SharedData>().props;
    const timeZone = site?.timezone || 'UTC';

    return (
        <BlockShell settings={block.settings} nested={nested}>
            <BlockIntro heading={heading} intro={intro} />
            <div className={cn(variant === 'grid' ? 'grid gap-x-8 gap-y-12 sm:grid-cols-2 lg:grid-cols-3' : 'max-w-site-content space-y-10')}>
                {posts.map((post) => (
                    <PostCard key={post.id} post={post} layout={variant} timeZone={timeZone} />
                ))}
            </div>
            {more && (
                <ArrowLink href={more.url} className="mt-10">
                    {more.label}
                </ArrowLink>
            )}
        </BlockShell>
    );
}
