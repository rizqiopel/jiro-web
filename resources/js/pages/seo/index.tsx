import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    ExternalLink,
    Globe,
    RefreshCw,
    SearchCheck,
    Send,
} from 'lucide-react';
import { useState } from 'react';
import { DataTable, type TableColumn } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useI18n, type TranslationKey } from '@/lib/i18n';
import { index, submitUrls } from '@/routes/seo';
import { update as updateSeoSettings } from '@/routes/seo/settings';
import type { Paginated } from '@/types/cms';

type SubmissionRow = {
    id: number;
    url: string;
    provider: 'indexnow' | 'bing_webmaster';
    trigger: 'auto' | 'manual';
    status: 'success' | 'failed' | 'skipped';
    http_code: number | null;
    message: string | null;
    created_at: string;
    submitter?: { id: number; name: string } | null;
};

type ContentOpportunity = {
    entry_id: number;
    type: string;
    title: string;
    public_url: string;
    edit_url: string;
    gaps: string[];
    last_indexed_at: string | null;
};

type GscQueryRow = {
    query: string;
    clicks: number;
    impressions: number;
    ctr: number;
    position: number;
};

type Props = {
    seoSettings: {
        default_title_suffix: string;
        default_meta_description: string;
        gsc_verification_code: string;
        bing_verification_code: string;
        yandex_verification_code: string;
        gsc_property_url: string;
        allow_ai_crawlers: boolean;
        auto_ping_on_publish: boolean;
    };
    credentialStatus: Record<string, boolean>;
    revision: number;
    discoveryUrls: {
        robots: string;
        sitemap: string;
        llms: string;
        llms_full: string;
        indexnow_key_file: string | null;
    };
    submissions: Paginated<SubmissionRow>;
    contentOpportunities: ContentOpportunity[];
    gscReport: {
        connected: boolean;
        property_url: string | null;
        rows: GscQueryRow[];
        error: string | null;
    };
    publishedEntries: {
        id: number;
        type: string;
        title: string;
        url: string;
        last_indexed_at: string | null;
    }[];
    can: {
        manage: boolean;
        publish: boolean;
    };
};

const GAP_LABELS: Record<string, TranslationKey> = {
    missing_meta_description: 'Missing meta description',
    missing_tldr: 'Missing TL;DR summary',
    missing_faqs: 'Missing FAQ schema items',
    missing_featured_image: 'Missing featured image',
    not_indexed_yet: 'Not submitted to IndexNow yet',
};

export default function SeoConsole({
    seoSettings,
    credentialStatus,
    revision,
    discoveryUrls,
    submissions,
    contentOpportunities,
    gscReport,
    publishedEntries,
    can,
}: Props) {
    const { t, locale } = useI18n();
    const [tab, setTab] = useState<'indexing' | 'opportunities' | 'settings'>(
        'indexing',
    );
    const [pending, setPending] = useState(false);

    const submitForm = useForm({
        entry_id: '',
        urls: '',
    });

    const settingsForm = useForm({
        revision,
        default_title_suffix: seoSettings.default_title_suffix,
        default_meta_description: seoSettings.default_meta_description,
        gsc_verification_code: seoSettings.gsc_verification_code,
        bing_verification_code: seoSettings.bing_verification_code,
        yandex_verification_code: seoSettings.yandex_verification_code,
        gsc_property_url: seoSettings.gsc_property_url,
        allow_ai_crawlers: seoSettings.allow_ai_crawlers,
        auto_ping_on_publish: seoSettings.auto_ping_on_publish,
        indexnow_key: '',
        generate_indexnow_key: false,
        bing_api_key: '',
        gsc_service_account_json: '',
        clear_credentials: [] as string[],
    });

    const visit = (url: string) =>
        router.get(
            url,
            {},
            {
                preserveScroll: true,
                preserveState: false,
                onStart: () => setPending(true),
                onFinish: () => setPending(false),
            },
        );

    const toggleClear = (key: string) => {
        const list = settingsForm.data.clear_credentials;
        settingsForm.setData(
            'clear_credentials',
            list.includes(key)
                ? list.filter((item) => item !== key)
                : [...list, key],
        );
    };

    const submissionColumns: TableColumn<SubmissionRow>[] = [
        {
            key: 'url',
            header: 'URL',
            cell: (row) => (
                <div className="max-w-md space-y-1">
                    <p className="font-mono text-xs break-all">{row.url}</p>
                    {row.message && (
                        <p className="text-xs text-muted-foreground">
                            {row.message}
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'provider',
            header: t('Engine'),
            cell: (row) => (
                <Badge variant="outline">
                    {row.provider === 'indexnow'
                        ? 'IndexNow'
                        : 'Bing Webmaster'}
                </Badge>
            ),
        },
        {
            key: 'trigger',
            header: t('Trigger'),
            cell: (row) => (
                <span className="text-xs capitalize">{row.trigger}</span>
            ),
        },
        {
            key: 'status',
            header: t('Status'),
            cell: (row) => (
                <Badge
                    variant={
                        row.status === 'success'
                            ? 'success'
                            : row.status === 'skipped'
                              ? 'secondary'
                              : 'destructive'
                    }
                >
                    {row.status.toUpperCase()}
                    {row.http_code ? ` (${row.http_code})` : ''}
                </Badge>
            ),
        },
        {
            key: 'created_at',
            header: t('Time'),
            cell: (row) =>
                new Date(row.created_at).toLocaleString(
                    locale === 'id' ? 'id-ID' : 'en-US',
                ),
        },
    ];

    return (
        <>
            <Head title={t('SEO & Instant Indexing')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('SEO & Instant Indexing')}
                    description={t(
                        'Manage search metadata defaults, AI crawler policies, llms.txt discovery, Search Console opportunities, and IndexNow submissions.',
                    )}
                />

                {/* Live Discovery Endpoints */}
                <Card>
                    <CardContent className="flex flex-wrap items-center justify-between gap-3">
                        <div className="space-y-0.5">
                            <h2 className="text-sm font-semibold">
                                {t('Public Discovery & AI Endpoints')}
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                {t(
                                    'Live machine-readable endpoints served directly by Laravel SSR.',
                                )}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button variant="outline" size="sm" asChild>
                                <a
                                    href={discoveryUrls.robots}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    /robots.txt
                                    <ExternalLink className="size-3.5" />
                                </a>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <a
                                    href={discoveryUrls.sitemap}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    /sitemap-live.xml
                                    <ExternalLink className="size-3.5" />
                                </a>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <a
                                    href={discoveryUrls.llms}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    /llms.txt
                                    <ExternalLink className="size-3.5" />
                                </a>
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <a
                                    href={discoveryUrls.llms_full}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    /llms-full.txt
                                    <ExternalLink className="size-3.5" />
                                </a>
                            </Button>
                            {discoveryUrls.indexnow_key_file && (
                                <Button variant="outline" size="sm" asChild>
                                    <a
                                        href={discoveryUrls.indexnow_key_file}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        IndexNow Key (.txt)
                                        <ExternalLink className="size-3.5" />
                                    </a>
                                </Button>
                            )}
                        </div>
                    </CardContent>
                </Card>

                <div
                    role="tablist"
                    aria-label={t('SEO sections')}
                    className="flex flex-wrap gap-2 border-b pb-3"
                >
                    <Button
                        type="button"
                        role="tab"
                        aria-selected={tab === 'indexing'}
                        variant={tab === 'indexing' ? 'default' : 'outline'}
                        onClick={() => setTab('indexing')}
                    >
                        {t('Instant Indexing')}
                    </Button>
                    <Button
                        type="button"
                        role="tab"
                        aria-selected={tab === 'opportunities'}
                        variant={
                            tab === 'opportunities' ? 'default' : 'outline'
                        }
                        onClick={() => setTab('opportunities')}
                    >
                        {t('Opportunities')} ({contentOpportunities.length})
                    </Button>
                    <Button
                        type="button"
                        role="tab"
                        aria-selected={tab === 'settings'}
                        variant={tab === 'settings' ? 'default' : 'outline'}
                        onClick={() => setTab('settings')}
                    >
                        {t('SEO & Crawler Settings')}
                    </Button>
                </div>

                {tab === 'indexing' && (
                    <div className="space-y-6">
                        <Card>
                            <CardContent className="space-y-4">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 className="font-semibold">
                                            {t(
                                                'Manual IndexNow & Bing Submission',
                                            )}
                                        </h2>
                                        <p className="text-xs text-muted-foreground">
                                            {t(
                                                'Notify IndexNow and Bing Webmaster immediately when content is published or updated.',
                                            )}
                                        </p>
                                    </div>
                                    <div className="flex gap-2">
                                        <Badge
                                            variant={
                                                credentialStatus.indexnow_key
                                                    ? 'success'
                                                    : 'secondary'
                                            }
                                        >
                                            IndexNow:{' '}
                                            {t(
                                                credentialStatus.indexnow_key
                                                    ? 'Configured'
                                                    : 'Not set',
                                            )}
                                        </Badge>
                                        <Badge
                                            variant={
                                                credentialStatus.bing_api_key
                                                    ? 'success'
                                                    : 'secondary'
                                            }
                                        >
                                            Bing:{' '}
                                            {t(
                                                credentialStatus.bing_api_key
                                                    ? 'Configured'
                                                    : 'Not set',
                                            )}
                                        </Badge>
                                    </div>
                                </div>

                                {!can.publish ? (
                                    <p className="rounded-lg border bg-muted/40 p-3 text-sm text-muted-foreground">
                                        {t(
                                            'Manual URL submission requires the entry:publish permission.',
                                        )}
                                    </p>
                                ) : (
                                    <form
                                        className="space-y-4"
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            submitForm.post(submitUrls().url, {
                                                preserveScroll: true,
                                                onSuccess: () =>
                                                    submitForm.reset(),
                                            });
                                        }}
                                    >
                                        <div className="grid gap-2">
                                            <Label htmlFor="seo-entry-select">
                                                {t('Published entry')} (
                                                {t('Optional')})
                                            </Label>
                                            <NativeSelect
                                                id="seo-entry-select"
                                                className="w-full"
                                                value={submitForm.data.entry_id}
                                                onChange={(e) =>
                                                    submitForm.setData(
                                                        'entry_id',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                <option value="">
                                                    {t(
                                                        'Select a published post or page',
                                                    )}
                                                </option>
                                                {publishedEntries.map(
                                                    (item) => (
                                                        <option
                                                            key={item.id}
                                                            value={item.id}
                                                        >
                                                            [{item.type}]{' '}
                                                            {item.title}
                                                        </option>
                                                    ),
                                                )}
                                            </NativeSelect>
                                            <InputError
                                                message={
                                                    submitForm.errors.entry_id
                                                }
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="seo-manual-urls">
                                                {t(
                                                    'Or enter site URLs (one per line)',
                                                )}
                                            </Label>
                                            <textarea
                                                id="seo-manual-urls"
                                                rows={3}
                                                placeholder="/blog/judul-artikel"
                                                value={submitForm.data.urls}
                                                onChange={(e) =>
                                                    submitForm.setData(
                                                        'urls',
                                                        e.target.value,
                                                    )
                                                }
                                                className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 font-mono text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                            />
                                            <InputError
                                                message={submitForm.errors.urls}
                                            />
                                        </div>

                                        <Button
                                            type="submit"
                                            disabled={submitForm.processing}
                                        >
                                            {submitForm.processing ? (
                                                <Spinner />
                                            ) : (
                                                <Send className="size-4" />
                                            )}
                                            {t('Submit URLs now')}
                                        </Button>
                                    </form>
                                )}
                            </CardContent>
                        </Card>

                        <DataTable
                            rows={submissions}
                            columns={submissionColumns}
                            pending={pending}
                            caption={t('Indexing Submission History')}
                            onNavigate={visit}
                            empty={
                                <EmptyState
                                    icon={Globe}
                                    title={t('No indexing submissions yet')}
                                    description={t(
                                        'Automatic and manual IndexNow or Bing Webmaster submissions will be logged here.',
                                    )}
                                />
                            }
                        />
                    </div>
                )}

                {tab === 'opportunities' && (
                    <div className="space-y-6">
                        <Card>
                            <CardContent className="space-y-4">
                                <div>
                                    <h2 className="font-semibold">
                                        {t(
                                            'On-Site AIO, GEO & SEO Content Opportunities',
                                        )}
                                    </h2>
                                    <p className="text-xs text-muted-foreground">
                                        {t(
                                            'Published content missing direct-answer summaries, FAQ schema, meta descriptions, or IndexNow pings.',
                                        )}
                                    </p>
                                </div>

                                {contentOpportunities.length > 0 ? (
                                    <ul className="divide-y">
                                        {contentOpportunities.map((item) => (
                                            <li
                                                key={item.entry_id}
                                                className="flex flex-wrap items-center justify-between gap-3 py-3"
                                            >
                                                <div className="min-w-0 flex-1 space-y-1.5">
                                                    <p className="font-medium">
                                                        [{item.type}]{' '}
                                                        {item.title}
                                                    </p>
                                                    <div className="flex flex-wrap gap-1.5">
                                                        {item.gaps.map(
                                                            (gap) => (
                                                                <Badge
                                                                    key={gap}
                                                                    variant="secondary"
                                                                >
                                                                    {t(
                                                                        GAP_LABELS[
                                                                            gap
                                                                        ] ??
                                                                            'Missing meta description',
                                                                    )}
                                                                </Badge>
                                                            ),
                                                        )}
                                                    </div>
                                                </div>
                                                <div className="flex gap-2">
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        asChild
                                                    >
                                                        <Link
                                                            href={item.edit_url}
                                                        >
                                                            {t('Edit')}
                                                        </Link>
                                                    </Button>
                                                </div>
                                            </li>
                                        ))}
                                    </ul>
                                ) : (
                                    <div className="flex items-center gap-2 rounded-lg border bg-muted/30 p-4 text-sm">
                                        <CheckCircle2 className="size-4 text-primary" />
                                        <span>
                                            {t(
                                                'All published entries have complete SEO descriptions, AIO blocks, and indexing status.',
                                            )}
                                        </span>
                                    </div>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardContent className="space-y-4">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 className="font-semibold">
                                            {t(
                                                'Google Search Console Query Opportunities',
                                            )}
                                        </h2>
                                        <p className="text-xs text-muted-foreground">
                                            {gscReport.connected
                                                ? `${t('Property')}: ${gscReport.property_url}`
                                                : t(
                                                      'Connect a Search Console Property URL and Service Account JSON in SEO Settings to inspect live query impressions.',
                                                  )}
                                        </p>
                                    </div>
                                    {gscReport.connected && (
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={pending}
                                            onClick={() =>
                                                visit(
                                                    index({
                                                        query: { fetch_gsc: 1 },
                                                    }).url,
                                                )
                                            }
                                        >
                                            {pending ? (
                                                <Spinner />
                                            ) : (
                                                <RefreshCw className="size-4" />
                                            )}
                                            {t('Fetch Search Console queries')}
                                        </Button>
                                    )}
                                </div>

                                {gscReport.error && (
                                    <div
                                        role="alert"
                                        className="rounded-lg border border-destructive-border bg-destructive-subtle p-3 text-sm text-destructive-text"
                                    >
                                        {gscReport.error}
                                    </div>
                                )}

                                {gscReport.rows.length > 0 ? (
                                    <div className="overflow-x-auto rounded-lg border">
                                        <table className="w-full min-w-[520px] text-sm">
                                            <thead className="border-b bg-muted/40">
                                                <tr>
                                                    <th className="px-3 py-2 text-left">
                                                        {t('Search query')}
                                                    </th>
                                                    <th className="px-3 py-2 text-right">
                                                        {t('Impressions')}
                                                    </th>
                                                    <th className="px-3 py-2 text-right">
                                                        {t('Clicks')}
                                                    </th>
                                                    <th className="px-3 py-2 text-right">
                                                        CTR
                                                    </th>
                                                    <th className="px-3 py-2 text-right">
                                                        {t('Avg. position')}
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {gscReport.rows.map((r) => (
                                                    <tr
                                                        key={r.query}
                                                        className="border-b last:border-0"
                                                    >
                                                        <td className="px-3 py-2 font-medium">
                                                            {r.query}
                                                        </td>
                                                        <td className="px-3 py-2 text-right">
                                                            {r.impressions}
                                                        </td>
                                                        <td className="px-3 py-2 text-right">
                                                            {r.clicks}
                                                        </td>
                                                        <td className="px-3 py-2 text-right">
                                                            {r.ctr}%
                                                        </td>
                                                        <td className="px-3 py-2 text-right">
                                                            {r.position}
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                ) : (
                                    <EmptyState
                                        icon={SearchCheck}
                                        title={
                                            gscReport.connected
                                                ? t(
                                                      'Click Fetch Search Console queries to load live 28-day search analytics.',
                                                  )
                                                : t(
                                                      'Search Console API is not connected yet',
                                                  )
                                        }
                                        action={
                                            !gscReport.connected ? (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setTab('settings')
                                                    }
                                                >
                                                    {t(
                                                        'Open SEO & Crawler Settings',
                                                    )}
                                                </Button>
                                            ) : undefined
                                        }
                                    />
                                )}
                            </CardContent>
                        </Card>
                    </div>
                )}

                {tab === 'settings' && (
                    <form
                        onSubmit={(e) => {
                            e.preventDefault();
                            settingsForm.put(updateSeoSettings().url, {
                                preserveScroll: true,
                            });
                        }}
                        className="max-w-4xl space-y-6"
                    >
                        <InputError message={settingsForm.errors.revision} />

                        <Card>
                            <CardContent className="space-y-4">
                                <h2 className="font-semibold">
                                    {t('Search Metadata & AI Crawler Policy')}
                                </h2>

                                <div className="grid gap-2">
                                    <Label htmlFor="default_title_suffix">
                                        {t('Default title suffix')}
                                    </Label>
                                    <Input
                                        id="default_title_suffix"
                                        maxLength={80}
                                        placeholder="Jiro Web"
                                        value={
                                            settingsForm.data
                                                .default_title_suffix
                                        }
                                        onChange={(e) =>
                                            settingsForm.setData(
                                                'default_title_suffix',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="default_meta_description">
                                        {t('Default meta description')}
                                    </Label>
                                    <textarea
                                        id="default_meta_description"
                                        rows={3}
                                        maxLength={320}
                                        value={
                                            settingsForm.data
                                                .default_meta_description
                                        }
                                        onChange={(e) =>
                                            settingsForm.setData(
                                                'default_meta_description',
                                                e.target.value,
                                            )
                                        }
                                        className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                    />
                                </div>

                                <label className="flex items-center gap-2.5 text-sm">
                                    <Checkbox
                                        checked={
                                            settingsForm.data.allow_ai_crawlers
                                        }
                                        onCheckedChange={(checked) =>
                                            settingsForm.setData(
                                                'allow_ai_crawlers',
                                                checked === true,
                                            )
                                        }
                                    />
                                    <span>
                                        {t(
                                            'Allow AI Answer Engine crawlers (GPTBot, ClaudeBot, PerplexityBot, Google-Extended) in /robots.txt',
                                        )}
                                    </span>
                                </label>

                                <label className="flex items-center gap-2.5 text-sm">
                                    <Checkbox
                                        checked={
                                            settingsForm.data
                                                .auto_ping_on_publish
                                        }
                                        onCheckedChange={(checked) =>
                                            settingsForm.setData(
                                                'auto_ping_on_publish',
                                                checked === true,
                                            )
                                        }
                                    />
                                    <span>
                                        {t(
                                            'Automatically notify IndexNow & Bing Webmaster when an entry is published',
                                        )}
                                    </span>
                                </label>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardContent className="space-y-4">
                                <h2 className="font-semibold">
                                    {t('Webmaster Verification Codes')}
                                </h2>
                                <div className="grid gap-4 sm:grid-cols-3">
                                    <div className="grid gap-2">
                                        <Label htmlFor="gsc_verification_code">
                                            Google Search Console
                                        </Label>
                                        <Input
                                            id="gsc_verification_code"
                                            maxLength={160}
                                            value={
                                                settingsForm.data
                                                    .gsc_verification_code
                                            }
                                            onChange={(e) =>
                                                settingsForm.setData(
                                                    'gsc_verification_code',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="bing_verification_code">
                                            Bing (msvalidate.01)
                                        </Label>
                                        <Input
                                            id="bing_verification_code"
                                            maxLength={160}
                                            value={
                                                settingsForm.data
                                                    .bing_verification_code
                                            }
                                            onChange={(e) =>
                                                settingsForm.setData(
                                                    'bing_verification_code',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="yandex_verification_code">
                                            Yandex
                                        </Label>
                                        <Input
                                            id="yandex_verification_code"
                                            maxLength={160}
                                            value={
                                                settingsForm.data
                                                    .yandex_verification_code
                                            }
                                            onChange={(e) =>
                                                settingsForm.setData(
                                                    'yandex_verification_code',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardContent className="space-y-4">
                                <h2 className="font-semibold">
                                    {t(
                                        'IndexNow, Bing Webmaster & Search Console API Credentials',
                                    )}
                                </h2>

                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="space-y-2 rounded-lg border p-3">
                                        <div className="flex items-center justify-between gap-2">
                                            <Label htmlFor="indexnow_key">
                                                IndexNow Key
                                            </Label>
                                            <Badge
                                                variant={
                                                    credentialStatus.indexnow_key
                                                        ? 'success'
                                                        : 'secondary'
                                                }
                                            >
                                                {t(
                                                    credentialStatus.indexnow_key
                                                        ? 'Configured'
                                                        : 'Not set',
                                                )}
                                            </Badge>
                                        </div>
                                        <Input
                                            id="indexnow_key"
                                            placeholder={
                                                credentialStatus.indexnow_key
                                                    ? '••••••••••••'
                                                    : '16-64 hex/alphanumeric key'
                                            }
                                            value={
                                                settingsForm.data.indexnow_key
                                            }
                                            onChange={(e) =>
                                                settingsForm.setData(
                                                    'indexnow_key',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={
                                                settingsForm.errors.indexnow_key
                                            }
                                        />
                                        <label className="flex items-center gap-2 text-xs text-muted-foreground">
                                            <Checkbox
                                                checked={
                                                    settingsForm.data
                                                        .generate_indexnow_key
                                                }
                                                onCheckedChange={(c) =>
                                                    settingsForm.setData(
                                                        'generate_indexnow_key',
                                                        c === true,
                                                    )
                                                }
                                            />
                                            <span>
                                                {t(
                                                    'Auto-generate a fresh IndexNow key on save',
                                                )}
                                            </span>
                                        </label>
                                    </div>

                                    <div className="space-y-2 rounded-lg border p-3">
                                        <div className="flex items-center justify-between gap-2">
                                            <Label htmlFor="bing_api_key">
                                                Bing Webmaster API Key
                                            </Label>
                                            <Badge
                                                variant={
                                                    credentialStatus.bing_api_key
                                                        ? 'success'
                                                        : 'secondary'
                                                }
                                            >
                                                {t(
                                                    credentialStatus.bing_api_key
                                                        ? 'Configured'
                                                        : 'Not set',
                                                )}
                                            </Badge>
                                        </div>
                                        <Input
                                            id="bing_api_key"
                                            type="password"
                                            autoComplete="new-password"
                                            placeholder={
                                                credentialStatus.bing_api_key
                                                    ? '••••••••••••'
                                                    : t('Enter API key')
                                            }
                                            value={
                                                settingsForm.data.bing_api_key
                                            }
                                            onChange={(e) =>
                                                settingsForm.setData(
                                                    'bing_api_key',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="gsc_property_url">
                                        {t(
                                            'Search Console Property URL (e.g. https://example.org/ or sc-domain:example.org)',
                                        )}
                                    </Label>
                                    <Input
                                        id="gsc_property_url"
                                        placeholder="https://example.org/"
                                        value={
                                            settingsForm.data.gsc_property_url
                                        }
                                        onChange={(e) =>
                                            settingsForm.setData(
                                                'gsc_property_url',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>

                                <div className="space-y-2">
                                    <div className="flex items-center justify-between gap-2">
                                        <Label htmlFor="gsc_service_account_json">
                                            {t(
                                                'Search Console Service Account JSON (encrypted)',
                                            )}
                                        </Label>
                                        <Badge
                                            variant={
                                                credentialStatus.gsc_service_account_json
                                                    ? 'success'
                                                    : 'secondary'
                                            }
                                        >
                                            {t(
                                                credentialStatus.gsc_service_account_json
                                                    ? 'Configured'
                                                    : 'Not set',
                                            )}
                                        </Badge>
                                    </div>
                                    <textarea
                                        id="gsc_service_account_json"
                                        rows={4}
                                        placeholder={
                                            credentialStatus.gsc_service_account_json
                                                ? t(
                                                      'Encrypted credentials stored. Paste new JSON only to replace.',
                                                  )
                                                : '{"client_email":"...","private_key":"..."}'
                                        }
                                        value={
                                            settingsForm.data
                                                .gsc_service_account_json
                                        }
                                        onChange={(e) =>
                                            settingsForm.setData(
                                                'gsc_service_account_json',
                                                e.target.value,
                                            )
                                        }
                                        className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 font-mono text-xs outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                    />
                                    {credentialStatus.gsc_service_account_json && (
                                        <label className="flex items-center gap-2 text-xs text-muted-foreground">
                                            <Checkbox
                                                checked={settingsForm.data.clear_credentials.includes(
                                                    'gsc_service_account_json',
                                                )}
                                                onCheckedChange={() =>
                                                    toggleClear(
                                                        'gsc_service_account_json',
                                                    )
                                                }
                                            />
                                            <span>
                                                {t('Remove stored key on save')}
                                            </span>
                                        </label>
                                    )}
                                </div>
                            </CardContent>
                        </Card>

                        <Button
                            type="submit"
                            disabled={settingsForm.processing}
                        >
                            {settingsForm.processing && <Spinner />}
                            {t('Save changes')}
                        </Button>
                    </form>
                )}
            </main>
        </>
    );
}

SeoConsole.layout = {
    breadcrumbs: [{ title: 'SEO & Instant Indexing', href: index() }],
};
