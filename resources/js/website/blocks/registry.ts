import type { BlockType } from '@/types/website';
import type { ComponentType } from 'react';
import CallToActionBlock from './call-to-action';
import FaqBlock from './faq';
import FeatureGridBlock from './feature-grid';
import FilesBlock from './files';
import FormBlock from './form';
import GalleryBlock from './gallery';
import HeroBlock from './hero';
import ImageBlock from './image';
import ImageTextBlock from './image-text';
import ReusableSectionBlock from './reusable-section';
import RichTextBlock from './rich-text';
import SectionBlock from './section';
import SpacerBlock from './spacer';
import TestimonialsBlock from './testimonials';
import type { BlockProps } from './types';
import VideoBlock from './video';

/**
 * Frontend renderer for every block type the server registers
 * (AppServiceProvider::BLOCK_TYPES). BlockRegistryParityTest fails when the
 * two lists differ, so add new types on both sides.
 */
export const blockComponents: { [K in Exclude<BlockType, 'unsupported'>]: ComponentType<BlockProps<K>> } = {
    hero: HeroBlock,
    rich_text: RichTextBlock,
    image: ImageBlock,
    section: SectionBlock,
    gallery: GalleryBlock,
    image_text: ImageTextBlock,
    feature_grid: FeatureGridBlock,
    call_to_action: CallToActionBlock,
    faq: FaqBlock,
    testimonials: TestimonialsBlock,
    video: VideoBlock,
    spacer: SpacerBlock,
    files: FilesBlock,
    form: FormBlock,
    reusable_section: ReusableSectionBlock,
};
