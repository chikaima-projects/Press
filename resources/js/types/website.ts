/*
 * Public website data contracts. They mirror the arrays built by
 * App\Services\Website\BlockPresenter and ContentPresenter; keep both sides
 * in sync.
 */

export interface PublicImage {
    id: number;
    url: string;
    alt: string;
    width: number | null;
    height: number | null;
}

export interface PublicFile {
    id: number;
    url: string;
    name: string;
    extension: string;
    size: string;
    is_image: boolean;
    description: string | null;
}

export interface PublicButton {
    label: string;
    url: string;
    style: 'primary' | 'secondary' | 'outline';
}

export interface BlockSettings {
    anchor?: string;
    alignment?: 'left' | 'center' | 'right';
    background?: 'none' | 'surface' | 'muted' | 'primary' | 'secondary' | 'accent' | 'dark';
    text_color?: 'default' | 'muted' | 'primary' | 'inverse';
    padding?: 'none' | 'sm' | 'md' | 'lg' | 'xl';
    width?: 'narrow' | 'default' | 'wide' | 'full';
    visibility?: 'all' | 'desktop' | 'mobile';
}

export interface BlockDataMap {
    hero: {
        variant: 'centered' | 'split' | 'background_image';
        heading: string;
        subheading: string | null;
        image: PublicImage | null;
        buttons: PublicButton[];
    };
    rich_text: { html: string };
    image: { image: PublicImage; caption: string | null; alignment: 'left' | 'center' | 'right' | 'wide' | 'full' };
    section: { variant: 'single' | 'two_equal' | 'two_asymmetric' | 'three'; columns: { blocks: PublicBlock[] }[] };
    gallery: {
        heading: string | null;
        columns: 2 | 3 | 4;
        lightbox: boolean;
        images: { image: PublicImage; caption: string | null }[];
    };
    image_text: {
        image: PublicImage | null;
        image_position: 'left' | 'right';
        eyebrow: string | null;
        heading: string;
        text: string | null;
        buttons: PublicButton[];
    };
    feature_grid: {
        heading: string | null;
        intro: string | null;
        columns: 2 | 3 | 4;
        items: { icon: string | null; title: string; description: string | null; link: { label: string; url: string } | null }[];
    };
    call_to_action: { variant: 'centered' | 'split'; heading: string; text: string | null; buttons: PublicButton[] };
    faq: { heading: string | null; items: { question: string; answer: string }[] };
    testimonials: {
        variant: 'grid' | 'featured';
        heading: string | null;
        items: { quote: string; name: string; position: string | null; company: string | null; image: PublicImage | null }[];
    };
    video: {
        provider: 'youtube' | 'vimeo';
        embed_url: string;
        watch_url: string;
        title: string;
        caption: string | null;
        aspect_ratio: '16:9' | '4:3' | '1:1' | '9:16';
    };
    spacer: { size: 'xs' | 'sm' | 'md' | 'lg' | 'xl'; divider: 'none' | 'line' | 'dashed' | 'dotted' };
    files: { heading: string | null; files: PublicFile[] };
    form: { heading: string | null; intro: string | null; form: PublicForm };
    reusable_section: { blocks: PublicBlock[] };
    unsupported: Record<string, never>;
}

export type BlockType = keyof BlockDataMap;

export type PublicBlock<T extends BlockType = BlockType> = {
    [K in T]: { id: string; type: K; data: BlockDataMap[K]; settings: BlockSettings };
}[T];

export type PageTemplate = 'default' | 'landing' | 'full_width' | 'narrow' | 'sidebar' | 'blank';

export interface PublicPage {
    id: number;
    title: string;
    url: string;
    template: PageTemplate;
    show_header: boolean;
    show_footer: boolean;
    featured_image: PublicImage | null;
    blocks: PublicBlock[];
}

export interface PublicTerm {
    name: string;
    slug: string;
    url: string;
}

export interface PostSummary {
    id: number;
    title: string;
    slug: string;
    url: string;
    excerpt: string | null;
    featured: boolean;
    featured_image: PublicImage | null;
    reading_time_minutes: number;
    published_at: string | null;
    updated_at: string | null;
    author: { name: string } | null;
    categories: PublicTerm[];
    tags: PublicTerm[];
}

export interface TocHeading {
    id: string;
    text: string;
    level: number;
}

export interface PublicPost extends PostSummary {
    blocks: PublicBlock[];
    toc: TocHeading[];
}

export interface PostPage {
    data: PostSummary[];
    current_page: number;
    last_page: number;
    total: number;
    prev_url: string | null;
    next_url: string | null;
}

/* Website forms (App\Services\Website\BlockPresenter::form). */

export interface PublicFormField {
    key: string;
    type: 'text' | 'email' | 'tel' | 'textarea' | 'select' | 'checkbox' | 'consent';
    label: string;
    required: boolean;
    placeholder: string | null;
    help: string | null;
    options: string[];
    max_length: number | null;
}

export interface PublicForm {
    id: number;
    kind: 'contact' | 'enquiry' | 'newsletter';
    action: string;
    fields: PublicFormField[];
    submit_label: string;
    token: string;
    captcha_site_key: string | null;
}

/* Site search (App\Http\Controllers\Website\SearchController). */

export interface SearchHit {
    id: string;
    type: string;
    title: string;
    url: string;
    snippet: string | null;
    published_at: string | null;
}

export interface SearchPage {
    data: SearchHit[];
    current_page: number;
    last_page: number;
    total: number;
    prev_url: string | null;
    next_url: string | null;
}

export interface BlogArchive {
    kind: 'index' | 'category' | 'tag';
    title: string;
    description: string | null;
    featured: PostSummary[];
}

/* Website design: header, footer and menus (App\Services\Design\Navigation). */

export interface NavLink {
    label: string;
    /** Empty for a parent whose own destination is gone: it only groups its children. */
    url: string;
    new_tab: boolean;
    children?: NavLink[];
}

export interface SiteCta {
    label: string;
    url: string;
}

export interface SiteHeader {
    layout: 'logo_left' | 'centered' | 'split' | 'minimal';
    sticky: boolean;
    menu: NavLink[];
    announcement: { text: string; link: SiteCta | null } | null;
    primary_cta: SiteCta | null;
    secondary_cta: SiteCta | null;
    show_login: boolean;
    show_register: boolean;
    show_theme_toggle: boolean;
    show_search: boolean;
    mobile_navigation: 'dropdown' | 'fullscreen';
}

export interface SiteFooter {
    columns: { heading: string | null; items: NavLink[] }[];
    show_logo: boolean;
    description: string | null;
    contact: { email?: string; phone?: string; address?: string };
    social: { network: string; url: string }[];
    copyright: string | null;
    legal: NavLink[];
    show_powered_by: boolean;
}

export interface SiteDesign {
    header: SiteHeader;
    footer: SiteFooter;
}

/** Shown while a visitor previews an unpublished website design. */
export interface DesignPreviewBanner {
    label: string;
    mode: 'draft' | 'link';
    exit_url: string;
}
