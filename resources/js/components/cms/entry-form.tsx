import { Link, useForm, usePage } from '@inertiajs/react';
import { ExternalLink, ImageIcon, Link2, Plus, Trash2, X } from 'lucide-react';
import { useState } from 'react';
import { MarkdownEditor } from '@/components/cms/markdown-editor';
import { MediaPickerDialog } from '@/components/cms/media-picker-dialog';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useI18n } from '@/lib/i18n';
import { internalLinks as apiInternalLinks } from '@/routes/api/cms/ai';
import type {
    ComparisonTableData,
    EntryItem,
    EntryStatus,
    FaqItem,
    MediaItem,
    SourceItem,
    TaxonomyItem,
} from '@/types/cms';

type Props = {
    mode: 'post' | 'page';
    entry?: EntryItem;
    categories?: TaxonomyItem[];
    tags?: TaxonomyItem[];
    submitUrl: string;
    method: 'post' | 'put';
    cancelUrl: string;
    can: {
        publish: boolean;
        delete: boolean;
        uploadMedia: boolean;
    };
};

export function EntryForm({
    mode,
    entry,
    categories = [],
    tags = [],
    submitUrl,
    method,
    cancelUrl,
    can,
}: Props) {
    const { auth } = usePage().props;
    const canGenerateAi = auth.permissions.includes('ai.generate');
    const { t } = useI18n();
    const [linkingBusy, setLinkingBusy] = useState(false);
    const [linkingNotice, setLinkingNotice] = useState<string | null>(null);

    const [featuredPreview, setFeaturedPreview] = useState<MediaItem | null>(
        entry?.featured_media ?? null,
    );
    const [ogPreview, setOgPreview] = useState<MediaItem | null>(
        entry?.og_media ?? null,
    );
    const [pickerTarget, setPickerTarget] = useState<'featured' | 'og' | null>(
        null,
    );

    const initialTable: ComparisonTableData = entry?.comparison_table ?? {
        caption: '',
        headers: [],
        rows: [],
    };

    const form = useForm({
        title: entry?.title ?? '',
        slug: entry?.slug ?? '',
        excerpt: entry?.excerpt ?? '',
        tldr: entry?.tldr ?? '',
        content_markdown: entry?.content_markdown ?? '',
        comparison_table: initialTable,
        faqs: (entry?.faqs ?? []) as FaqItem[],
        sources: (entry?.sources ?? []) as SourceItem[],
        page_template: entry?.page_template ?? 'default',
        status: (entry?.status ?? 'draft') as EntryStatus,
        is_pinned: entry?.is_pinned ?? false,
        published_at: entry?.published_at_local ?? '',
        primary_category_id: entry?.primary_category_id
            ? String(entry.primary_category_id)
            : '',
        category_ids: entry?.category_ids ?? [],
        tag_ids: entry?.tag_ids ?? [],
        featured_media_id: entry?.featured_media_id ?? null,
        meta_title: entry?.meta_title ?? '',
        meta_description: entry?.meta_description ?? '',
        canonical_url: entry?.canonical_url ?? '',
        og_media_id: entry?.og_media_id ?? null,
        schema_type:
            entry?.schema_type ?? (mode === 'post' ? 'BlogPosting' : 'WebPage'),
        noindex: entry?.noindex ?? false,
    });

    const handleSubmit = (event: React.FormEvent) => {
        event.preventDefault();
        const options = { preserveScroll: true };
        if (method === 'put') {
            form.put(submitUrl, options);
        } else {
            form.post(submitUrl, options);
        }
    };

    const toggleId = (list: number[], id: number): number[] =>
        list.includes(id) ? list.filter((item) => item !== id) : [...list, id];

    // Comparison Table helpers
    const table = form.data.comparison_table;
    const initTable = () => {
        form.setData('comparison_table', {
            caption: '',
            headers: [t('Criteria'), t('Option A'), t('Option B')],
            rows: [['', '', '']],
        });
    };
    const clearTable = () => {
        form.setData('comparison_table', {
            caption: '',
            headers: [],
            rows: [],
        });
    };
    const addColumn = () => {
        if (table.headers.length >= 8) return;
        form.setData('comparison_table', {
            ...table,
            headers: [
                ...table.headers,
                `${t('Column')} ${table.headers.length + 1}`,
            ],
            rows: table.rows.map((r) => [...r, '']),
        });
    };
    const removeColumn = (colIndex: number) => {
        if (table.headers.length <= 2) {
            clearTable();
            return;
        }
        form.setData('comparison_table', {
            ...table,
            headers: table.headers.filter((_, idx) => idx !== colIndex),
            rows: table.rows.map((r) => r.filter((_, idx) => idx !== colIndex)),
        });
    };
    const addRow = () => {
        form.setData('comparison_table', {
            ...table,
            rows: [...table.rows, table.headers.map(() => '')],
        });
    };

    return (
        <form
            onSubmit={handleSubmit}
            className="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]"
        >
            <div className="min-w-0 space-y-6">
                <Card>
                    <CardContent className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="title">{t('Title')}</Label>
                            <Input
                                id="title"
                                name="title"
                                required
                                maxLength={200}
                                value={form.data.title}
                                onChange={(e) =>
                                    form.setData('title', e.target.value)
                                }
                            />
                            <InputError message={form.errors.title} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="slug">
                                {t('URL Slug')}{' '}
                                <span className="text-xs text-muted-foreground">
                                    ({t('Auto-generated if left blank')})
                                </span>
                            </Label>
                            <Input
                                id="slug"
                                name="slug"
                                maxLength={190}
                                value={form.data.slug}
                                placeholder="contoh-judul-artikel"
                                onChange={(e) =>
                                    form.setData('slug', e.target.value)
                                }
                            />
                            <InputError message={form.errors.slug} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="excerpt">
                                {t('Excerpt')} ({t('Optional')})
                            </Label>
                            <textarea
                                id="excerpt"
                                name="excerpt"
                                rows={2}
                                maxLength={1000}
                                value={form.data.excerpt}
                                onChange={(e) =>
                                    form.setData('excerpt', e.target.value)
                                }
                                className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                            />
                            <InputError message={form.errors.excerpt} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="tldr">
                                {t('Quick Answer Summary (TL;DR)')}{' '}
                                <span className="text-xs text-muted-foreground">
                                    ({t('Recommended for AI Overviews & LLMs')})
                                </span>
                            </Label>
                            <textarea
                                id="tldr"
                                name="tldr"
                                rows={3}
                                maxLength={1000}
                                value={form.data.tldr}
                                placeholder={t(
                                    'Summarize the core answer in 2 to 3 direct sentences.',
                                )}
                                onChange={(e) =>
                                    form.setData('tldr', e.target.value)
                                }
                                className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                            />
                            <InputError message={form.errors.tldr} />
                        </div>

                        <div className="grid gap-2">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <Label htmlFor="content_markdown">
                                    {t('Content Body (Markdown)')}
                                </Label>
                                {canGenerateAi && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        disabled={
                                            linkingBusy ||
                                            form.data.content_markdown.trim()
                                                .length < 10
                                        }
                                        onClick={async () => {
                                            setLinkingBusy(true);
                                            setLinkingNotice(null);
                                            try {
                                                const match =
                                                    document.cookie.match(
                                                        /(?:^|;\s*)XSRF-TOKEN=([^;]+)/,
                                                    );
                                                const token = match
                                                    ? decodeURIComponent(
                                                          match[1],
                                                      )
                                                    : '';
                                                const res = await fetch(
                                                    apiInternalLinks().url,
                                                    {
                                                        method: 'POST',
                                                        headers: {
                                                            Accept: 'application/json',
                                                            'Content-Type':
                                                                'application/json',
                                                            'X-XSRF-TOKEN':
                                                                token,
                                                        },
                                                        credentials:
                                                            'same-origin',
                                                        body: JSON.stringify({
                                                            content_markdown:
                                                                form.data
                                                                    .content_markdown,
                                                            exclude_entry_id:
                                                                entry?.id ??
                                                                null,
                                                        }),
                                                    },
                                                );
                                                const data =
                                                    (await res.json()) as {
                                                        content_markdown?: string;
                                                        applied_links?: {
                                                            title: string;
                                                            url: string;
                                                        }[];
                                                        message?: string;
                                                    };
                                                if (
                                                    !res.ok ||
                                                    typeof data.content_markdown !==
                                                        'string'
                                                ) {
                                                    throw new Error(
                                                        data.message ??
                                                            t(
                                                                'Internal linking failed.',
                                                            ),
                                                    );
                                                }
                                                form.setData(
                                                    'content_markdown',
                                                    data.content_markdown,
                                                );
                                                const count =
                                                    data.applied_links
                                                        ?.length ?? 0;
                                                setLinkingNotice(
                                                    count > 0
                                                        ? `${count} ${t('internal links inserted.')}`
                                                        : t(
                                                              'No matching unlinked internal titles found.',
                                                          ),
                                                );
                                            } catch (err) {
                                                setLinkingNotice(
                                                    err instanceof Error
                                                        ? err.message
                                                        : t(
                                                              'Internal linking failed.',
                                                          ),
                                                );
                                            } finally {
                                                setLinkingBusy(false);
                                            }
                                        }}
                                    >
                                        {linkingBusy ? (
                                            <Spinner />
                                        ) : (
                                            <Link2 className="size-3.5" />
                                        )}
                                        {t('Auto internal links')}
                                    </Button>
                                )}
                            </div>
                            {linkingNotice && (
                                <p
                                    role="status"
                                    className="text-xs text-muted-foreground"
                                >
                                    {linkingNotice}
                                </p>
                            )}
                            <MarkdownEditor
                                id="content_markdown"
                                name="content_markdown"
                                value={form.data.content_markdown}
                                onChange={(val) =>
                                    form.setData('content_markdown', val)
                                }
                                canUploadMedia={can.uploadMedia}
                                disabled={form.processing}
                            />
                            <InputError
                                message={form.errors.content_markdown}
                            />
                        </div>
                    </CardContent>
                </Card>

                {/* Structured Comparison Table */}
                <Card>
                    <CardContent className="space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 className="font-semibold">
                                    {t('Structured Comparison Table')}
                                </h2>
                                <p className="text-xs text-muted-foreground">
                                    {t(
                                        'Optional structured data table rendered cleanly in HTML and /llms-full.txt.',
                                    )}
                                </p>
                            </div>
                            {table.headers.length === 0 ? (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={initTable}
                                >
                                    <Plus className="size-4" />
                                    {t('Add table')}
                                </Button>
                            ) : (
                                <div className="flex gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={addColumn}
                                    >
                                        {t('Add column')}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={addRow}
                                    >
                                        {t('Add row')}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={clearTable}
                                    >
                                        {t('Remove table')}
                                    </Button>
                                </div>
                            )}
                        </div>

                        {table.headers.length > 0 && (
                            <div className="space-y-3">
                                <Input
                                    aria-label={t('Table caption')}
                                    placeholder={t('Table caption (optional)')}
                                    value={table.caption ?? ''}
                                    onChange={(e) =>
                                        form.setData('comparison_table', {
                                            ...table,
                                            caption: e.target.value,
                                        })
                                    }
                                />
                                <div className="overflow-x-auto rounded-lg border">
                                    <table className="w-full min-w-[480px] text-sm">
                                        <thead className="border-b bg-muted/40">
                                            <tr>
                                                {table.headers.map(
                                                    (header, colIdx) => (
                                                        <th
                                                            key={colIdx}
                                                            className="p-2"
                                                        >
                                                            <div className="flex items-center gap-1">
                                                                <Input
                                                                    aria-label={`${t('Column')} ${colIdx + 1}`}
                                                                    value={
                                                                        header
                                                                    }
                                                                    onChange={(
                                                                        e,
                                                                    ) => {
                                                                        const nextHeaders =
                                                                            [
                                                                                ...table.headers,
                                                                            ];
                                                                        nextHeaders[
                                                                            colIdx
                                                                        ] =
                                                                            e.target.value;
                                                                        form.setData(
                                                                            'comparison_table',
                                                                            {
                                                                                ...table,
                                                                                headers:
                                                                                    nextHeaders,
                                                                            },
                                                                        );
                                                                    }}
                                                                />
                                                                <Button
                                                                    type="button"
                                                                    variant="ghost"
                                                                    size="icon"
                                                                    aria-label={t(
                                                                        'Delete column',
                                                                    )}
                                                                    onClick={() =>
                                                                        removeColumn(
                                                                            colIdx,
                                                                        )
                                                                    }
                                                                >
                                                                    <X className="size-3.5" />
                                                                </Button>
                                                            </div>
                                                        </th>
                                                    ),
                                                )}
                                                <th className="w-10" />
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {table.rows.map((row, rowIdx) => (
                                                <tr
                                                    key={rowIdx}
                                                    className="border-b last:border-0"
                                                >
                                                    {table.headers.map(
                                                        (_, colIdx) => (
                                                            <td
                                                                key={colIdx}
                                                                className="p-2"
                                                            >
                                                                <Input
                                                                    aria-label={`${t('Row')} ${rowIdx + 1} ${t('Column')} ${colIdx + 1}`}
                                                                    value={
                                                                        row[
                                                                            colIdx
                                                                        ] ?? ''
                                                                    }
                                                                    onChange={(
                                                                        e,
                                                                    ) => {
                                                                        const nextRows =
                                                                            table.rows.map(
                                                                                (
                                                                                    r,
                                                                                    rIdx,
                                                                                ) =>
                                                                                    rIdx ===
                                                                                    rowIdx
                                                                                        ? r.map(
                                                                                              (
                                                                                                  c,
                                                                                                  cIdx,
                                                                                              ) =>
                                                                                                  cIdx ===
                                                                                                  colIdx
                                                                                                      ? e
                                                                                                            .target
                                                                                                            .value
                                                                                                      : c,
                                                                                          )
                                                                                        : r,
                                                                            );
                                                                        form.setData(
                                                                            'comparison_table',
                                                                            {
                                                                                ...table,
                                                                                rows: nextRows,
                                                                            },
                                                                        );
                                                                    }}
                                                                />
                                                            </td>
                                                        ),
                                                    )}
                                                    <td className="p-2">
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="icon"
                                                            aria-label={t(
                                                                'Delete row',
                                                            )}
                                                            onClick={() =>
                                                                form.setData(
                                                                    'comparison_table',
                                                                    {
                                                                        ...table,
                                                                        rows: table.rows.filter(
                                                                            (
                                                                                _,
                                                                                idx,
                                                                            ) =>
                                                                                idx !==
                                                                                rowIdx,
                                                                        ),
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            <Trash2 className="size-4" />
                                                        </Button>
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Structured FAQs */}
                <Card>
                    <CardContent className="space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 className="font-semibold">
                                    {t('Structured FAQs')}
                                </h2>
                                <p className="text-xs text-muted-foreground">
                                    {t(
                                        'Renders an accessible FAQ section and generates FAQPage JSON-LD automatically.',
                                    )}
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    form.setData('faqs', [
                                        ...form.data.faqs,
                                        { question: '', answer: '' },
                                    ])
                                }
                            >
                                <Plus className="size-4" />
                                {t('Add FAQ')}
                            </Button>
                        </div>

                        {form.data.faqs.length > 0 && (
                            <div className="space-y-3">
                                {form.data.faqs.map((faq, idx) => (
                                    <div
                                        key={idx}
                                        className="space-y-2 rounded-lg border p-3"
                                    >
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="text-xs font-medium text-muted-foreground">
                                                FAQ #{idx + 1}
                                            </span>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    form.setData(
                                                        'faqs',
                                                        form.data.faqs.filter(
                                                            (_, i) => i !== idx,
                                                        ),
                                                    )
                                                }
                                            >
                                                <Trash2 className="size-4" />
                                                {t('Delete')}
                                            </Button>
                                        </div>
                                        <Input
                                            aria-label={t('Question')}
                                            placeholder={t('Question')}
                                            value={faq.question}
                                            onChange={(e) => {
                                                const next = [
                                                    ...form.data.faqs,
                                                ];
                                                next[idx] = {
                                                    ...faq,
                                                    question: e.target.value,
                                                };
                                                form.setData('faqs', next);
                                            }}
                                        />
                                        <textarea
                                            aria-label={t('Answer')}
                                            placeholder={t('Answer')}
                                            rows={2}
                                            value={faq.answer}
                                            onChange={(e) => {
                                                const next = [
                                                    ...form.data.faqs,
                                                ];
                                                next[idx] = {
                                                    ...faq,
                                                    answer: e.target.value,
                                                };
                                                form.setData('faqs', next);
                                            }}
                                            className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                        />
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Verified Sources / Citations */}
                <Card>
                    <CardContent className="space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 className="font-semibold">
                                    {t('Citations & Sources')}
                                </h2>
                                <p className="text-xs text-muted-foreground">
                                    {t(
                                        'Reference links cited by generative search engines (GEO).',
                                    )}
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    form.setData('sources', [
                                        ...form.data.sources,
                                        { title: '', url: '', publisher: '' },
                                    ])
                                }
                            >
                                <Plus className="size-4" />
                                {t('Add source')}
                            </Button>
                        </div>

                        {form.data.sources.length > 0 && (
                            <div className="space-y-3">
                                {form.data.sources.map((src, idx) => (
                                    <div
                                        key={idx}
                                        className="grid gap-2 rounded-lg border p-3 sm:grid-cols-[1fr_1fr_auto]"
                                    >
                                        <Input
                                            aria-label={t('Source title')}
                                            placeholder={t('Source title')}
                                            value={src.title}
                                            onChange={(e) => {
                                                const next = [
                                                    ...form.data.sources,
                                                ];
                                                next[idx] = {
                                                    ...src,
                                                    title: e.target.value,
                                                };
                                                form.setData('sources', next);
                                            }}
                                        />
                                        <Input
                                            aria-label="URL"
                                            type="url"
                                            placeholder="https://..."
                                            value={src.url}
                                            onChange={(e) => {
                                                const next = [
                                                    ...form.data.sources,
                                                ];
                                                next[idx] = {
                                                    ...src,
                                                    url: e.target.value,
                                                };
                                                form.setData('sources', next);
                                            }}
                                        />
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            aria-label={t('Delete')}
                                            onClick={() =>
                                                form.setData(
                                                    'sources',
                                                    form.data.sources.filter(
                                                        (_, i) => i !== idx,
                                                    ),
                                                )
                                            }
                                        >
                                            <Trash2 className="size-4" />
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Right Sidebar: Publishing, Media, Taxonomies, SEO */}
            <div className="space-y-6">
                <Card>
                    <CardContent className="space-y-4">
                        <div className="flex items-center justify-between gap-2">
                            <h2 className="font-semibold">
                                {t('Publication')}
                            </h2>
                            {entry?.public_url &&
                                entry.status === 'published' && (
                                    <a
                                        href={entry.public_url}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                                    >
                                        {t('View live')}
                                        <ExternalLink className="size-3.5" />
                                    </a>
                                )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="status">{t('Status')}</Label>
                            <NativeSelect
                                id="status"
                                name="status"
                                className="w-full"
                                value={form.data.status}
                                onChange={(e) =>
                                    form.setData(
                                        'status',
                                        e.target.value as EntryStatus,
                                    )
                                }
                            >
                                <option value="draft">{t('Draft')}</option>
                                {can.publish && (
                                    <>
                                        <option value="published">
                                            {t('Published')}
                                        </option>
                                        <option value="scheduled">
                                            {t('Scheduled')}
                                        </option>
                                    </>
                                )}
                            </NativeSelect>
                            {!can.publish && (
                                <p className="text-xs text-muted-foreground">
                                    {t(
                                        'Your role can save drafts. Publishing requires the entry:publish permission.',
                                    )}
                                </p>
                            )}
                            <InputError message={form.errors.status} />
                        </div>

                        {(form.data.status === 'scheduled' ||
                            form.data.status === 'published') && (
                            <div className="grid gap-2">
                                <Label htmlFor="published_at">
                                    {t('Publish date & time')}
                                </Label>
                                <Input
                                    id="published_at"
                                    name="published_at"
                                    type="datetime-local"
                                    required={form.data.status === 'scheduled'}
                                    value={form.data.published_at}
                                    onChange={(e) =>
                                        form.setData(
                                            'published_at',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={form.errors.published_at}
                                />
                            </div>
                        )}

                        {mode === 'post' && (
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={form.data.is_pinned}
                                    onCheckedChange={(checked) =>
                                        form.setData(
                                            'is_pinned',
                                            checked === true,
                                        )
                                    }
                                />
                                <span>{t('Pin as featured post')}</span>
                            </label>
                        )}

                        {mode === 'page' && (
                            <div className="grid gap-2">
                                <Label htmlFor="page_template">
                                    {t('Page layout template')}
                                </Label>
                                <NativeSelect
                                    id="page_template"
                                    name="page_template"
                                    className="w-full"
                                    value={form.data.page_template}
                                    onChange={(e) =>
                                        form.setData(
                                            'page_template',
                                            e.target
                                                .value as EntryItem['page_template'],
                                        )
                                    }
                                >
                                    <option value="default">
                                        {t('Standard reading width')}
                                    </option>
                                    <option value="full-width">
                                        {t('Wide container')}
                                    </option>
                                    <option value="contact">
                                        {t(
                                            'Contact & Location (includes public contact profile)',
                                        )}
                                    </option>
                                </NativeSelect>
                            </div>
                        )}

                        <div className="flex flex-wrap gap-2 pt-2">
                            <Button
                                type="submit"
                                className="flex-1"
                                disabled={form.processing}
                            >
                                {form.processing && <Spinner />}
                                {t('Save')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                asChild
                                disabled={form.processing}
                            >
                                <Link href={cancelUrl}>{t('Cancel')}</Link>
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                {/* Featured Image */}
                <Card>
                    <CardContent className="space-y-3">
                        <h2 className="font-semibold">{t('Featured Image')}</h2>
                        {featuredPreview ? (
                            <div className="space-y-2">
                                <div className="aspect-video overflow-hidden rounded-lg border bg-muted">
                                    <img
                                        src={
                                            featuredPreview.thumb_url ??
                                            featuredPreview.url
                                        }
                                        alt={
                                            featuredPreview.alt_text ??
                                            featuredPreview.original_name
                                        }
                                        width={320}
                                        height={180}
                                        className="size-full object-cover"
                                    />
                                </div>
                                <div className="flex gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            setPickerTarget('featured')
                                        }
                                    >
                                        {t('Change')}
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => {
                                            setFeaturedPreview(null);
                                            form.setData(
                                                'featured_media_id',
                                                null,
                                            );
                                        }}
                                    >
                                        {t('Remove')}
                                    </Button>
                                </div>
                            </div>
                        ) : (
                            <Button
                                type="button"
                                variant="outline"
                                className="w-full"
                                onClick={() => setPickerTarget('featured')}
                            >
                                <ImageIcon className="size-4" />
                                {t('Choose image')}
                            </Button>
                        )}
                        <InputError message={form.errors.featured_media_id} />
                    </CardContent>
                </Card>

                {/* Categories & Tags for Posts */}
                {mode === 'post' && (
                    <Card>
                        <CardContent className="space-y-4">
                            <h2 className="font-semibold">
                                {t('Categories & Tags')}
                            </h2>

                            <div className="grid gap-2">
                                <Label htmlFor="primary_category_id">
                                    {t('Primary category')}
                                </Label>
                                <NativeSelect
                                    id="primary_category_id"
                                    className="w-full"
                                    value={form.data.primary_category_id}
                                    onChange={(e) =>
                                        form.setData(
                                            'primary_category_id',
                                            e.target.value,
                                        )
                                    }
                                >
                                    <option value="">{t('None')}</option>
                                    {categories.map((cat) => (
                                        <option key={cat.id} value={cat.id}>
                                            {cat.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </div>

                            {categories.length > 0 && (
                                <div className="space-y-1.5">
                                    <p className="text-xs font-medium text-muted-foreground">
                                        {t('Additional categories')}
                                    </p>
                                    <div className="max-h-36 space-y-1.5 overflow-y-auto rounded-md border p-2">
                                        {categories.map((cat) => (
                                            <label
                                                key={cat.id}
                                                className="flex items-center gap-2 text-sm"
                                            >
                                                <Checkbox
                                                    checked={form.data.category_ids.includes(
                                                        cat.id,
                                                    )}
                                                    onCheckedChange={() =>
                                                        form.setData(
                                                            'category_ids',
                                                            toggleId(
                                                                form.data
                                                                    .category_ids,
                                                                cat.id,
                                                            ),
                                                        )
                                                    }
                                                />
                                                <span>{cat.name}</span>
                                            </label>
                                        ))}
                                    </div>
                                </div>
                            )}

                            {tags.length > 0 && (
                                <div className="space-y-1.5">
                                    <p className="text-xs font-medium text-muted-foreground">
                                        {t('Tags')}
                                    </p>
                                    <div className="max-h-36 space-y-1.5 overflow-y-auto rounded-md border p-2">
                                        {tags.map((tag) => (
                                            <label
                                                key={tag.id}
                                                className="flex items-center gap-2 text-sm"
                                            >
                                                <Checkbox
                                                    checked={form.data.tag_ids.includes(
                                                        tag.id,
                                                    )}
                                                    onCheckedChange={() =>
                                                        form.setData(
                                                            'tag_ids',
                                                            toggleId(
                                                                form.data
                                                                    .tag_ids,
                                                                tag.id,
                                                            ),
                                                        )
                                                    }
                                                />
                                                <span>{tag.name}</span>
                                            </label>
                                        ))}
                                    </div>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                )}

                {/* SEO & OpenGraph Metadata */}
                <Card>
                    <CardContent className="space-y-4">
                        <h2 className="font-semibold">{t('SEO & Sharing')}</h2>

                        <div className="grid gap-2">
                            <Label htmlFor="meta_title">
                                {t('Meta title')} ({form.data.meta_title.length}
                                /160)
                            </Label>
                            <Input
                                id="meta_title"
                                maxLength={160}
                                value={form.data.meta_title}
                                onChange={(e) =>
                                    form.setData('meta_title', e.target.value)
                                }
                            />
                            <InputError message={form.errors.meta_title} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="meta_description">
                                {t('Meta description')} (
                                {form.data.meta_description.length}/320)
                            </Label>
                            <textarea
                                id="meta_description"
                                rows={3}
                                maxLength={320}
                                value={form.data.meta_description}
                                onChange={(e) =>
                                    form.setData(
                                        'meta_description',
                                        e.target.value,
                                    )
                                }
                                className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                            />
                            <InputError
                                message={form.errors.meta_description}
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="schema_type">
                                {t('JSON-LD Schema Type')}
                            </Label>
                            <NativeSelect
                                id="schema_type"
                                className="w-full"
                                value={form.data.schema_type}
                                onChange={(e) =>
                                    form.setData('schema_type', e.target.value)
                                }
                            >
                                <option value="BlogPosting">BlogPosting</option>
                                <option value="Article">Article</option>
                                <option value="NewsArticle">NewsArticle</option>
                                <option value="WebPage">WebPage</option>
                                <option value="AboutPage">AboutPage</option>
                                <option value="ContactPage">ContactPage</option>
                                <option value="CreativeWork">
                                    CreativeWork
                                </option>
                            </NativeSelect>
                        </div>

                        <div className="grid gap-2">
                            <Label>{t('OpenGraph Share Image')}</Label>
                            {ogPreview ? (
                                <div className="flex items-center justify-between gap-2 rounded-md border p-2 text-xs">
                                    <span className="truncate">
                                        {ogPreview.original_name}
                                    </span>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => {
                                            setOgPreview(null);
                                            form.setData('og_media_id', null);
                                        }}
                                    >
                                        {t('Clear')}
                                    </Button>
                                </div>
                            ) : (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() => setPickerTarget('og')}
                                >
                                    {t('Select OG image')}
                                </Button>
                            )}
                        </div>

                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={form.data.noindex}
                                onCheckedChange={(checked) =>
                                    form.setData('noindex', checked === true)
                                }
                            />
                            <span>
                                {t('Hide from search engines (noindex)')}
                            </span>
                        </label>
                    </CardContent>
                </Card>
            </div>

            <MediaPickerDialog
                open={pickerTarget !== null}
                onOpenChange={(open) => {
                    if (!open) setPickerTarget(null);
                }}
                allowedType="image"
                canUpload={can.uploadMedia}
                onSelect={(media) => {
                    if (pickerTarget === 'featured') {
                        setFeaturedPreview(media);
                        form.setData('featured_media_id', media.id);
                    } else if (pickerTarget === 'og') {
                        setOgPreview(media);
                        form.setData('og_media_id', media.id);
                    }
                    setPickerTarget(null);
                }}
            />
        </form>
    );
}
