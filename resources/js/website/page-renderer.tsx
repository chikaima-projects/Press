import type { PublicBlock } from '@/types/website';
import { Component, createContext, useContext, type ComponentType, type ReactNode } from 'react';
import { BlockIdentity } from './block-shell';
import { blockComponents } from './blocks/registry';
import type { BlockProps } from './blocks/types';

/** True when rendering a preview link: problem blocks are flagged instead of hidden. */
export const PreviewContext = createContext(false);

/**
 * One broken block must never take the whole page down: render nothing in
 * its place (or a notice in previews).
 */
class BlockBoundary extends Component<{ fallback: ReactNode; children: ReactNode }, { failed: boolean }> {
    state = { failed: false };

    static getDerivedStateFromError() {
        return { failed: true };
    }

    render() {
        return this.state.failed ? this.props.fallback : this.props.children;
    }
}

function UnsupportedBlock({ type }: { type: string }) {
    const preview = useContext(PreviewContext);

    if (!preview) {
        return null;
    }

    return (
        <div
            className="mx-auto my-6 max-w-3xl rounded-lg border-2 border-dashed border-amber-400 bg-amber-50 px-6 py-4 text-sm text-amber-900"
            role="note"
        >
            This “{type}” block could not be displayed and is hidden on the live site. Edit or remove it.
        </div>
    );
}

export function BlockList({ blocks, nested = false, startsPage = !nested }: { blocks: PublicBlock[]; nested?: boolean; startsPage?: boolean }) {
    return (
        <>
            {blocks.map((block, index) => {
                const Renderer = (blockComponents as Record<string, ComponentType<BlockProps<never>>>)[block.type];

                if (!Renderer) {
                    return <UnsupportedBlock key={block.id} type={block.type} />;
                }

                return (
                    <BlockBoundary key={block.id} fallback={<UnsupportedBlock type={block.type} />}>
                        <BlockIdentity.Provider value={{ id: block.id, type: block.type }}>
                            <Renderer block={block as never} nested={nested} first={startsPage && index === 0} />
                        </BlockIdentity.Provider>
                    </BlockBoundary>
                );
            })}
        </>
    );
}

/**
 * Renders a page's validated blocks through the frontend block registry.
 * Shared by the public site and preview links.
 */
export function PageRenderer({ blocks, preview = false }: { blocks: PublicBlock[]; preview?: boolean }) {
    return (
        <PreviewContext.Provider value={preview}>
            <BlockList blocks={blocks} />
        </PreviewContext.Provider>
    );
}
