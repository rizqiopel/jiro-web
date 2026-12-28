export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type MediaVariant = {
    path: string;
    width: number;
    height: number;
    mime_type: string;
};

export type MediaItem = {
    id: number;
    disk: string;
    directory: string;
    filename: string;
    original_name: string;
    path: string;
    mime_type: string;
    extension: string;
    size: number;
    width: number | null;
    height: number | null;
    variants: Record<string, MediaVariant> | null;
    alt_text: string | null;
    caption: string | null;
    source: 'upload' | 'pexels' | 'unsplash' | 'pixabay' | 'ai';
    source_url: string | null;
    attribution: string | null;
    url: string;
    thumb_url: string | null;
    is_image: boolean;
    uploader?: { id: number; name: string } | null;
    created_at: string;
};

export type StockProviderMap = {
    pexels: boolean;
    unsplash: boolean;
    pixabay: boolean;
};

export type StockPhotoResult = {
    id: string;
    provider: 'pexels' | 'unsplash' | 'pixabay';
    preview_url: string;
    download_url: string;
    width: number;
    height: number;
    alt: string;
    photographer: string;
    source_url: string;
};

export type TaxonomyItem = {
    id: number;
    type: 'category' | 'tag';
    name: string;
    slug: string;
    description: string | null;
    parent_id: number | null;
    parent?: { id: number; name: string } | null;
    meta_title: string | null;
    meta_description: string | null;
    entries_count?: number;
};

export type ComparisonTableData = {
    caption?: string | null;
    headers: string[];
    rows: string[][];
};

export type FaqItem = {
    question: string;
    answer: string;
};

export type SourceItem = {
    title: string;
    url: string;
    publisher?: string;
};

export type EntryStatus = 'draft' | 'scheduled' | 'published';

export type EntryItem = {
    id: number;
    type: 'post' | 'page';
    title: string;
    slug: string;
    excerpt: string | null;
    tldr: string | null;
    content_markdown: string | null;
    comparison_table: ComparisonTableData | null;
    faqs: FaqItem[] | null;
    sources: SourceItem[] | null;
    page_template: 'default' | 'full-width' | 'contact';
    status: EntryStatus;
    is_pinned: boolean;
    published_at: string | null;
    published_at_local?: string;
    primary_category_id: number | null;
    primary_category?: { id: number; name: string; slug: string } | null;
    category_ids?: number[];
    tag_ids?: number[];
    featured_media_id: number | null;
    featured_media?: MediaItem | null;
    og_media_id: number | null;
    og_media?: MediaItem | null;
    meta_title: string | null;
    meta_description: string | null;
    canonical_url: string | null;
    schema_type: string | null;
    noindex: boolean;
    author?: { id: number; name: string } | null;
    public_url?: string;
    created_at: string;
    updated_at: string;
};

export type MenuChildItem = {
    id?: number;
    label: string;
    type: 'entry' | 'internal' | 'external';
    url: string;
    entry_id: number | null;
    open_in_new_tab: boolean;
    is_active: boolean;
};

export type MenuRootItem = MenuChildItem & {
    children: MenuChildItem[];
};
