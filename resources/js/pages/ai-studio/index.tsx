import { Head, Link, router } from '@inertiajs/react';
import { ImageIcon, Link2, PenTool, Rss } from 'lucide-react';
import { useState } from 'react';
import { MediaPickerDialog } from '@/components/cms/media-picker-dialog';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useI18n } from '@/lib/i18n';
import { index, saveDraft } from '@/routes/ai-studio';
import { fetchRss, generateDraft, internalLinks } from '@/routes/api/cms/ai';
import { edit as siteSettingsEdit } from '@/routes/site-settings';
import type {
    ComparisonTableData,
    FaqItem,
    MediaItem,
    SourceItem,
    StockProviderMap,
} from '@/types/cms';

function readXsrfToken(): string {
    if (typeof document === 'undefined') return '';
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

type RssFeedItem = {
    title: string;
    link: string;
    summary: string;
    published_at: string;
};

type GeneratedDraft = {
    title: string;
    slug: string;
    excerpt: string;
    tldr: string;
    content_markdown: string;
    comparison_table: ComparisonTableData | null;
    faqs: FaqItem[];
    sources: SourceItem[];
    meta_title: string;
    meta_description: string;
    cover_prompt: string;
};

type Props = {
    textProviders: { gemini: boolean; openai: boolean; anthropic: boolean };
    imageProviders: { gemini: boolean; openai: boolean };
    stockProviders: StockProviderMap;
    internalCatalogCount: number;
    categories: { id: number; name: string }[];
    can: {
        createEntry: boolean;
        uploadMedia: boolean;
        manageSettings: boolean;
    };
};

export default function AiStudioPage({
    textProviders,
    internalCatalogCount,
    categories,
    can,
}: Props) {
    const { t } = useI18n();

    const defaultProvider: 'gemini' | 'openai' | 'anthropic' =
        textProviders.gemini
            ? 'gemini'
            : textProviders.openai
              ? 'openai'
              : textProviders.anthropic
                ? 'anthropic'
                : 'gemini';

    const [provider, setProvider] = useState<'gemini' | 'openai' | 'anthropic'>(
        defaultProvider,
    );
    const [sourceType, setSourceType] = useState<'topic' | 'url' | 'rss'>(
        'topic',
    );
    const [topic, setTopic] = useState('');
    const [sourceUrl, setSourceUrl] = useState('');
    const [language, setLanguage] = useState<'id' | 'en'>('id');
    const [tone, setTone] = useState<
        'editorial' | 'informative' | 'institutional' | 'practical'
    >('editorial');
    const [includeInternalLinks, setIncludeInternalLinks] = useState(true);

    const [rssItems, setRssItems] = useState<RssFeedItem[]>([]);
    const [selectedRssIndex, setSelectedRssIndex] = useState<number>(0);
    const [rssLoading, setRssLoading] = useState(false);

    const [generating, setGenerating] = useState(false);
    const [linking, setLinking] = useState(false);
    const [saving, setSaving] = useState(false);
    const [errorMessage, setErrorMessage] = useState<string | null>(null);
    const [statusNote, setStatusNote] = useState<string | null>(null);

    const [draft, setDraft] = useState<GeneratedDraft | null>(null);
    const [entryType, setEntryType] = useState<'post' | 'page'>('post');
    const [categoryId, setCategoryId] = useState('');
    const [coverMedia, setCoverMedia] = useState<MediaItem | null>(null);
    const [pickerOpen, setPickerOpen] = useState(false);
    const [pickerTab, setPickerTab] = useState<
        'library' | 'upload' | 'stock' | 'ai'
    >('ai');

    const anyProviderConfigured =
        textProviders.gemini || textProviders.openai || textProviders.anthropic;

    const handleFetchRss = async () => {
        if (!sourceUrl.trim()) return;
        setRssLoading(true);
        setErrorMessage(null);
        try {
            const res = await fetch(fetchRss().url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': readXsrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({ feed_url: sourceUrl.trim() }),
            });
            const data = (await res.json()) as {
                items?: RssFeedItem[];
                message?: string;
            };
            if (!res.ok || !data.items) {
                throw new Error(data.message ?? t('Failed to read RSS feed.'));
            }
            setRssItems(data.items);
            setSelectedRssIndex(0);
        } catch (err) {
            setErrorMessage(
                err instanceof Error
                    ? err.message
                    : t('Failed to read RSS feed.'),
            );
        } finally {
            setRssLoading(false);
        }
    };

    const handleGenerate = async (event: React.FormEvent) => {
        event.preventDefault();
        setGenerating(true);
        setErrorMessage(null);
        setStatusNote(null);

        const pickedRss =
            sourceType === 'rss' && rssItems[selectedRssIndex]
                ? rssItems[selectedRssIndex]
                : null;

        try {
            const res = await fetch(generateDraft().url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': readXsrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    provider,
                    source_type: sourceType,
                    topic: topic.trim() || null,
                    source_url: sourceUrl.trim() || null,
                    rss_item_title: pickedRss?.title ?? null,
                    rss_item_link: pickedRss?.link ?? null,
                    rss_item_summary: pickedRss?.summary ?? null,
                    language,
                    tone,
                    include_internal_links: includeInternalLinks,
                }),
            });
            const payload = (await res.json()) as {
                draft?: GeneratedDraft;
                message?: string;
            };
            if (!res.ok || !payload.draft) {
                throw new Error(
                    payload.message ?? t('Draft generation failed.'),
                );
            }
            setDraft(payload.draft);
        } catch (err) {
            setErrorMessage(
                err instanceof Error
                    ? err.message
                    : t('Draft generation failed.'),
            );
        } finally {
            setGenerating(false);
        }
    };

    const handleApplyInternalLinks = async () => {
        if (!draft || !draft.content_markdown.trim()) return;
        setLinking(true);
        setErrorMessage(null);
        setStatusNote(null);
        try {
            const res = await fetch(internalLinks().url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': readXsrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    content_markdown: draft.content_markdown,
                    provider,
                }),
            });
            const data = (await res.json()) as {
                content_markdown?: string;
                applied_links?: { title: string; url: string }[];
                message?: string;
            };
            if (!res.ok || typeof data.content_markdown !== 'string') {
                throw new Error(data.message ?? t('Internal linking failed.'));
            }
            setDraft({ ...draft, content_markdown: data.content_markdown });
            const count = data.applied_links?.length ?? 0;
            setStatusNote(
                count > 0
                    ? `${count} ${t('internal links inserted.')}`
                    : t('No matching unlinked internal titles found.'),
            );
        } catch (err) {
            setErrorMessage(
                err instanceof Error
                    ? err.message
                    : t('Internal linking failed.'),
            );
        } finally {
            setLinking(false);
        }
    };

    const handleSaveToEntries = () => {
        if (!draft) return;
        setSaving(true);
        router.post(
            saveDraft().url,
            {
                entry_type: entryType,
                title: draft.title,
                slug: draft.slug,
                excerpt: draft.excerpt,
                tldr: draft.tldr,
                content_markdown: draft.content_markdown,
                comparison_table: draft.comparison_table,
                faqs: draft.faqs,
                sources: draft.sources,
                primary_category_id: categoryId ? Number(categoryId) : null,
                featured_media_id: coverMedia?.id ?? null,
                meta_title: draft.meta_title,
                meta_description: draft.meta_description,
            },
            {
                onFinish: () => setSaving(false),
            },
        );
    };

    return (
        <>
            <Head title={t('AI Content Studio')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('AI Content Studio')}
                    description={t(
                        'Generate structured SEO, AIO, and LLMO drafts from a topic, reference URL, or RSS feed using Gemini, OpenAI, or Anthropic.',
                    )}
                />

                {!anyProviderConfigured && (
                    <Card>
                        <CardContent className="flex flex-wrap items-center justify-between gap-4">
                            <div className="space-y-1">
                                <p className="font-semibold">
                                    {t('No AI model API key is configured yet')}
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {t(
                                        'Configure a Google Gemini, OpenAI, or Anthropic API key in Public Site Settings before generating drafts.',
                                    )}
                                </p>
                            </div>
                            {can.manageSettings && (
                                <Button variant="outline" size="sm" asChild>
                                    <Link href={siteSettingsEdit()}>
                                        {t('Open Public Site Settings')}
                                    </Link>
                                </Button>
                            )}
                        </CardContent>
                    </Card>
                )}

                {errorMessage && (
                    <div
                        role="alert"
                        className="rounded-lg border border-destructive-border bg-destructive-subtle p-3 text-sm text-destructive-text"
                    >
                        {errorMessage}
                    </div>
                )}

                <div className="grid gap-6 lg:grid-cols-[380px_minmax(0,1fr)]">
                    {/* Left Column: Brief & Source Configuration */}
                    <Card className="h-fit">
                        <CardContent>
                            <form
                                onSubmit={handleGenerate}
                                className="space-y-4"
                            >
                                <div className="grid gap-2">
                                    <Label htmlFor="ai-provider">
                                        {t('Model provider')}
                                    </Label>
                                    <NativeSelect
                                        id="ai-provider"
                                        className="w-full"
                                        value={provider}
                                        onChange={(e) =>
                                            setProvider(
                                                e.target.value as
                                                    | 'gemini'
                                                    | 'openai'
                                                    | 'anthropic',
                                            )
                                        }
                                    >
                                        <option value="gemini">
                                            Google Gemini{' '}
                                            {textProviders.gemini
                                                ? `(${t('Ready')})`
                                                : `(${t('No key')})`}
                                        </option>
                                        <option value="openai">
                                            OpenAI{' '}
                                            {textProviders.openai
                                                ? `(${t('Ready')})`
                                                : `(${t('No key')})`}
                                        </option>
                                        <option value="anthropic">
                                            Anthropic Claude{' '}
                                            {textProviders.anthropic
                                                ? `(${t('Ready')})`
                                                : `(${t('No key')})`}
                                        </option>
                                    </NativeSelect>
                                </div>

                                <div
                                    role="tablist"
                                    aria-label={t('Input source')}
                                    className="grid grid-cols-3 gap-1.5"
                                >
                                    {(
                                        [
                                            ['topic', t('Topic')],
                                            ['url', 'URL'],
                                            ['rss', 'RSS Feed'],
                                        ] as const
                                    ).map(([key, labelText]) => (
                                        <Button
                                            key={key}
                                            type="button"
                                            role="tab"
                                            size="sm"
                                            aria-selected={sourceType === key}
                                            variant={
                                                sourceType === key
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                            onClick={() => setSourceType(key)}
                                        >
                                            {labelText}
                                        </Button>
                                    ))}
                                </div>

                                {(sourceType === 'url' ||
                                    sourceType === 'rss') && (
                                    <div className="grid gap-2">
                                        <Label htmlFor="ai-source-url">
                                            {sourceType === 'rss'
                                                ? t('RSS or Atom Feed URL')
                                                : t('Reference Page URL')}
                                        </Label>
                                        <div className="flex gap-2">
                                            <Input
                                                id="ai-source-url"
                                                type="url"
                                                required
                                                placeholder="https://..."
                                                value={sourceUrl}
                                                onChange={(e) =>
                                                    setSourceUrl(e.target.value)
                                                }
                                            />
                                            {sourceType === 'rss' && (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    disabled={
                                                        rssLoading ||
                                                        !sourceUrl.trim()
                                                    }
                                                    onClick={() =>
                                                        void handleFetchRss()
                                                    }
                                                >
                                                    {rssLoading ? (
                                                        <Spinner />
                                                    ) : (
                                                        <Rss className="size-4" />
                                                    )}
                                                    {t('Load')}
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                )}

                                {sourceType === 'rss' &&
                                    rssItems.length > 0 && (
                                        <div className="grid gap-2">
                                            <Label htmlFor="ai-rss-item">
                                                {t('Select feed item')}
                                            </Label>
                                            <NativeSelect
                                                id="ai-rss-item"
                                                className="w-full"
                                                value={String(selectedRssIndex)}
                                                onChange={(e) =>
                                                    setSelectedRssIndex(
                                                        Number(e.target.value),
                                                    )
                                                }
                                            >
                                                {rssItems.map((item, idx) => (
                                                    <option
                                                        key={idx}
                                                        value={idx}
                                                    >
                                                        {item.title}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                        </div>
                                    )}

                                <div className="grid gap-2">
                                    <Label htmlFor="ai-topic">
                                        {sourceType === 'topic'
                                            ? t('Topic & editorial brief')
                                            : t(
                                                  'Additional editorial instructions (optional)',
                                              )}
                                    </Label>
                                    <textarea
                                        id="ai-topic"
                                        rows={4}
                                        required={sourceType === 'topic'}
                                        maxLength={4000}
                                        placeholder={t(
                                            'Describe the target audience, angle, and specific questions to cover...',
                                        )}
                                        value={topic}
                                        onChange={(e) =>
                                            setTopic(e.target.value)
                                        }
                                        className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                    />
                                </div>

                                <div className="grid grid-cols-2 gap-3">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="ai-lang">
                                            {t('Language')}
                                        </Label>
                                        <NativeSelect
                                            id="ai-lang"
                                            value={language}
                                            onChange={(e) =>
                                                setLanguage(
                                                    e.target.value as
                                                        | 'id'
                                                        | 'en',
                                                )
                                            }
                                        >
                                            <option value="id">
                                                Bahasa Indonesia
                                            </option>
                                            <option value="en">English</option>
                                        </NativeSelect>
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="ai-tone">
                                            {t('Writing tone')}
                                        </Label>
                                        <NativeSelect
                                            id="ai-tone"
                                            value={tone}
                                            onChange={(e) =>
                                                setTone(
                                                    e.target.value as
                                                        | 'editorial'
                                                        | 'informative'
                                                        | 'institutional'
                                                        | 'practical',
                                                )
                                            }
                                        >
                                            <option value="editorial">
                                                {t('Editorial')}
                                            </option>
                                            <option value="informative">
                                                {t('Informative')}
                                            </option>
                                            <option value="institutional">
                                                {t('Institutional')}
                                            </option>
                                            <option value="practical">
                                                {t('Practical guide')}
                                            </option>
                                        </NativeSelect>
                                    </div>
                                </div>

                                <label className="flex items-center gap-2 text-xs text-muted-foreground">
                                    <Checkbox
                                        checked={includeInternalLinks}
                                        onCheckedChange={(c) =>
                                            setIncludeInternalLinks(c === true)
                                        }
                                    />
                                    <span>
                                        {t(
                                            'Include verified internal links from published catalog',
                                        )}{' '}
                                        ({internalCatalogCount})
                                    </span>
                                </label>

                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={generating}
                                >
                                    {generating ? (
                                        <Spinner />
                                    ) : (
                                        <PenTool className="size-4" />
                                    )}
                                    {t('Generate structured draft')}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    {/* Right Column: Review & Refine Generated AIO Draft */}
                    <div className="min-w-0 space-y-6">
                        {draft ? (
                            <Card>
                                <CardContent className="space-y-5">
                                    <div className="flex flex-wrap items-center justify-between gap-3 border-b pb-4">
                                        <div>
                                            <h2 className="font-semibold">
                                                {t('Generated AIO Draft')}
                                            </h2>
                                            <p className="text-xs text-muted-foreground">
                                                {t(
                                                    'Review fields, attach a cover image, and save to Posts or Pages as a draft.',
                                                )}
                                            </p>
                                        </div>
                                        <div className="flex flex-wrap gap-2">
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                disabled={linking}
                                                onClick={() =>
                                                    void handleApplyInternalLinks()
                                                }
                                            >
                                                {linking ? (
                                                    <Spinner />
                                                ) : (
                                                    <Link2 className="size-3.5" />
                                                )}
                                                {t('Auto internal links')}
                                            </Button>
                                            {can.createEntry && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    disabled={saving}
                                                    onClick={
                                                        handleSaveToEntries
                                                    }
                                                >
                                                    {saving && <Spinner />}
                                                    {t(
                                                        'Save as draft & open editor',
                                                    )}
                                                </Button>
                                            )}
                                        </div>
                                    </div>

                                    {statusNote && (
                                        <p
                                            role="status"
                                            className="text-xs text-muted-foreground"
                                        >
                                            {statusNote}
                                        </p>
                                    )}

                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="draft-type">
                                                {t('Save destination')}
                                            </Label>
                                            <NativeSelect
                                                id="draft-type"
                                                value={entryType}
                                                onChange={(e) =>
                                                    setEntryType(
                                                        e.target.value as
                                                            | 'post'
                                                            | 'page',
                                                    )
                                                }
                                            >
                                                <option value="post">
                                                    {t('Posts')}
                                                </option>
                                                <option value="page">
                                                    {t('Pages')}
                                                </option>
                                            </NativeSelect>
                                        </div>
                                        {entryType === 'post' && (
                                            <div className="grid gap-1.5">
                                                <Label htmlFor="draft-cat">
                                                    {t('Primary category')}
                                                </Label>
                                                <NativeSelect
                                                    id="draft-cat"
                                                    value={categoryId}
                                                    onChange={(e) =>
                                                        setCategoryId(
                                                            e.target.value,
                                                        )
                                                    }
                                                >
                                                    <option value="">
                                                        {t('None')}
                                                    </option>
                                                    {categories.map((cat) => (
                                                        <option
                                                            key={cat.id}
                                                            value={cat.id}
                                                        >
                                                            {cat.name}
                                                        </option>
                                                    ))}
                                                </NativeSelect>
                                            </div>
                                        )}
                                    </div>

                                    {/* Cover Image Section (AI Cover or Stock Photo -> /api/cms/images) */}
                                    <div className="space-y-3 rounded-lg border p-3.5">
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span className="text-sm font-medium">
                                                {t('Featured Image')}
                                            </span>
                                            {can.uploadMedia && (
                                                <div className="flex flex-wrap gap-2">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => {
                                                            setPickerTab(
                                                                'stock',
                                                            );
                                                            setPickerOpen(true);
                                                        }}
                                                    >
                                                        <ImageIcon className="size-3.5" />
                                                        {t('Stock Photos')}
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => {
                                                            setPickerTab('ai');
                                                            setPickerOpen(true);
                                                        }}
                                                    >
                                                        <PenTool className="size-3.5" />
                                                        {t('Generate AI Cover')}
                                                    </Button>
                                                </div>
                                            )}
                                        </div>

                                        {coverMedia ? (
                                            <div className="flex items-center gap-3">
                                                <img
                                                    src={
                                                        coverMedia.thumb_url ??
                                                        coverMedia.url
                                                    }
                                                    alt={
                                                        coverMedia.alt_text ??
                                                        coverMedia.original_name
                                                    }
                                                    width={160}
                                                    height={90}
                                                    className="aspect-video w-36 rounded-md border object-cover"
                                                />
                                                <div className="min-w-0 flex-1 space-y-1 text-xs">
                                                    <p className="truncate font-medium">
                                                        {
                                                            coverMedia.original_name
                                                        }
                                                    </p>
                                                    <Badge variant="secondary">
                                                        {coverMedia.source}
                                                    </Badge>
                                                </div>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() =>
                                                        setCoverMedia(null)
                                                    }
                                                >
                                                    {t('Remove')}
                                                </Button>
                                            </div>
                                        ) : (
                                            <p className="text-xs text-muted-foreground">
                                                {t('Suggested cover prompt')}:{' '}
                                                {draft.cover_prompt}
                                            </p>
                                        )}
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="draft-title">
                                            {t('Title')}
                                        </Label>
                                        <Input
                                            id="draft-title"
                                            value={draft.title}
                                            onChange={(e) =>
                                                setDraft({
                                                    ...draft,
                                                    title: e.target.value,
                                                })
                                            }
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="draft-tldr">
                                            {t('Quick Answer Summary (TL;DR)')}
                                        </Label>
                                        <textarea
                                            id="draft-tldr"
                                            rows={3}
                                            value={draft.tldr}
                                            onChange={(e) =>
                                                setDraft({
                                                    ...draft,
                                                    tldr: e.target.value,
                                                })
                                            }
                                            className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                        />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="draft-body">
                                            {t('Content Body (Markdown)')}
                                        </Label>
                                        <textarea
                                            id="draft-body"
                                            rows={14}
                                            value={draft.content_markdown}
                                            onChange={(e) =>
                                                setDraft({
                                                    ...draft,
                                                    content_markdown:
                                                        e.target.value,
                                                })
                                            }
                                            className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 font-mono text-sm leading-relaxed outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                        />
                                    </div>

                                    <div className="flex flex-wrap gap-2 text-xs">
                                        <Badge variant="outline">
                                            FAQs: {draft.faqs.length}
                                        </Badge>
                                        <Badge variant="outline">
                                            {t('Structured Comparison Table')}:{' '}
                                            {draft.comparison_table
                                                ? `${draft.comparison_table.rows.length} ${t('Row')}`
                                                : t('None')}
                                        </Badge>
                                        <Badge variant="outline">
                                            {t('Citations & Sources')}:{' '}
                                            {draft.sources.length}
                                        </Badge>
                                    </div>
                                </CardContent>
                            </Card>
                        ) : (
                            <Card>
                                <CardContent className="py-16 text-center">
                                    <PenTool className="mx-auto size-8 text-muted-foreground" />
                                    <h2 className="mt-3 font-semibold">
                                        {t(
                                            'Ready to compose a structured draft',
                                        )}
                                    </h2>
                                    <p className="mx-auto mt-1 max-w-md text-sm text-muted-foreground">
                                        {t(
                                            'Choose a topic, reference URL, or RSS feed on the left to generate a draft with TL;DR, Markdown body, comparison table, FAQs, and citations.',
                                        )}
                                    </p>
                                </CardContent>
                            </Card>
                        )}
                    </div>
                </div>

                <MediaPickerDialog
                    open={pickerOpen}
                    onOpenChange={setPickerOpen}
                    allowedType="image"
                    canUpload={can.uploadMedia}
                    initialTab={pickerTab}
                    initialAiPrompt={draft?.cover_prompt ?? ''}
                    onSelect={(media) => setCoverMedia(media)}
                />
            </main>
        </>
    );
}

AiStudioPage.layout = {
    breadcrumbs: [{ title: 'AI Content Studio', href: index() }],
};
