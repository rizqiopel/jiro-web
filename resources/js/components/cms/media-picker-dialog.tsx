import { Link, usePage } from '@inertiajs/react';
import { FileText, ImageIcon, PenTool, Search, Upload } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/native-select';
import { Spinner } from '@/components/ui/spinner';
import { useI18n } from '@/lib/i18n';
import { cn } from '@/lib/utils';
import {
    index as apiImagesIndex,
    store as apiImagesStore,
} from '@/routes/api/cms/images';
import { stockPhotos as apiStockPhotos } from '@/routes/api/cms';
import { edit as siteSettingsEdit } from '@/routes/site-settings';
import type {
    MediaItem,
    Paginated,
    StockPhotoResult,
    StockProviderMap,
} from '@/types/cms';

function readXsrfToken(): string {
    if (typeof document === 'undefined') return '';
    const match = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    onSelect: (media: MediaItem) => void;
    allowedType?: 'image' | 'pdf' | 'all';
    canUpload?: boolean;
    initialTab?: 'library' | 'upload' | 'stock' | 'ai';
    initialAiPrompt?: string;
};

export function MediaPickerDialog({
    open,
    onOpenChange,
    onSelect,
    allowedType = 'image',
    canUpload = true,
    initialTab = 'library',
    initialAiPrompt = '',
}: Props) {
    const { auth } = usePage().props;
    const canGenerateAi = auth.permissions.includes('ai.generate');
    const { t } = useI18n();
    const [tab, setTab] = useState<'library' | 'upload' | 'stock' | 'ai'>(
        initialTab,
    );
    const [items, setItems] = useState<Paginated<MediaItem> | null>(null);
    const [loading, setLoading] = useState(false);
    const [errorMessage, setErrorMessage] = useState<string | null>(null);
    const [search, setSearch] = useState('');
    const [page, setPage] = useState(1);

    // Upload state
    const [uploadFile, setUploadFile] = useState<File | null>(null);
    const [uploadAlt, setUploadAlt] = useState('');
    const [uploading, setUploading] = useState(false);

    // Stock photo state
    const [providers, setProviders] = useState<StockProviderMap>({
        pexels: false,
        unsplash: false,
        pixabay: false,
    });
    const [stockProvider, setStockProvider] = useState<
        'pexels' | 'unsplash' | 'pixabay'
    >('pexels');
    const [stockQuery, setStockQuery] = useState('');
    const [stockResults, setStockResults] = useState<StockPhotoResult[]>([]);
    const [stockLoading, setStockLoading] = useState(false);
    const [importingId, setImportingId] = useState<string | null>(null);

    // AI cover image state
    const [aiImageProviders, setAiImageProviders] = useState<{
        gemini: boolean;
        openai: boolean;
    }>({ gemini: false, openai: false });
    const [aiProvider, setAiProvider] = useState<'gemini' | 'openai'>('gemini');
    const [aiPrompt, setAiPrompt] = useState(initialAiPrompt);
    const [aiAlt, setAiAlt] = useState('');
    const [aiGenerating, setAiGenerating] = useState(false);

    useEffect(() => {
        if (open) {
            setTab(initialTab);
            if (initialAiPrompt) {
                setAiPrompt(initialAiPrompt);
            }
        }
    }, [open, initialTab, initialAiPrompt]);

    useEffect(() => {
        if (!open || tab !== 'library') return;

        let cancelled = false;
        const loadLibrary = async () => {
            setLoading(true);
            setErrorMessage(null);
            try {
                const url = apiImagesIndex({
                    query: {
                        type: allowedType,
                        search: search.trim() || undefined,
                        page,
                    },
                }).url;
                const res = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });
                if (!res.ok) {
                    throw new Error(t('Failed to load media library.'));
                }
                const data = (await res.json()) as {
                    media: Paginated<MediaItem>;
                    stockProviders: StockProviderMap;
                    aiImageProviders?: { gemini: boolean; openai: boolean };
                };
                if (!cancelled) {
                    setItems(data.media);
                    setProviders(data.stockProviders);
                    if (data.aiImageProviders) {
                        setAiImageProviders(data.aiImageProviders);
                        if (
                            !data.aiImageProviders.gemini &&
                            data.aiImageProviders.openai
                        ) {
                            setAiProvider('openai');
                        }
                    }
                }
            } catch (err) {
                if (!cancelled) {
                    setErrorMessage(
                        err instanceof Error
                            ? err.message
                            : t('Failed to load media library.'),
                    );
                }
            } finally {
                if (!cancelled) setLoading(false);
            }
        };

        void loadLibrary();

        return () => {
            cancelled = true;
        };
    }, [open, tab, allowedType, search, page, t]);

    const handleUpload = async (event: React.FormEvent) => {
        event.preventDefault();
        if (!uploadFile) return;

        setUploading(true);
        setErrorMessage(null);
        try {
            const formData = new FormData();
            formData.append('file', uploadFile);
            if (uploadAlt.trim()) {
                formData.append('alt_text', uploadAlt.trim());
            }

            const res = await fetch(apiImagesStore().url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': readXsrfToken(),
                },
                credentials: 'same-origin',
                body: formData,
            });
            const payload = (await res.json()) as {
                media?: MediaItem;
                message?: string;
            };
            if (!res.ok || !payload.media) {
                throw new Error(payload.message ?? t('Upload failed.'));
            }
            setUploadFile(null);
            setUploadAlt('');
            onSelect(payload.media);
            onOpenChange(false);
        } catch (err) {
            setErrorMessage(
                err instanceof Error ? err.message : t('Upload failed.'),
            );
        } finally {
            setUploading(false);
        }
    };

    const handleStockSearch = async (event: React.FormEvent) => {
        event.preventDefault();
        if (stockQuery.trim().length < 2) return;

        setStockLoading(true);
        setErrorMessage(null);
        try {
            const url = apiStockPhotos({
                query: { provider: stockProvider, q: stockQuery.trim() },
            }).url;
            const res = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const payload = (await res.json()) as {
                items?: StockPhotoResult[];
                message?: string;
            };
            if (!res.ok) {
                throw new Error(
                    payload.message ?? t('Stock photo search failed.'),
                );
            }
            setStockResults(payload.items ?? []);
        } catch (err) {
            setErrorMessage(
                err instanceof Error
                    ? err.message
                    : t('Stock photo search failed.'),
            );
        } finally {
            setStockLoading(false);
        }
    };

    const handleStockImport = async (photo: StockPhotoResult) => {
        setImportingId(photo.id);
        setErrorMessage(null);
        try {
            const res = await fetch(apiImagesStore().url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': readXsrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    provider: photo.provider,
                    download_url: photo.download_url,
                    alt_text: photo.alt,
                    photographer: photo.photographer,
                    source_url: photo.source_url || null,
                }),
            });
            const payload = (await res.json()) as {
                media?: MediaItem;
                message?: string;
            };
            if (!res.ok || !payload.media) {
                throw new Error(
                    payload.message ?? t('Failed to import stock photo.'),
                );
            }
            onSelect(payload.media);
            onOpenChange(false);
        } catch (err) {
            setErrorMessage(
                err instanceof Error
                    ? err.message
                    : t('Failed to import stock photo.'),
            );
        } finally {
            setImportingId(null);
        }
    };

    const anyStockConfigured =
        providers.pexels || providers.unsplash || providers.pixabay;
    const anyAiImageConfigured =
        aiImageProviders.gemini || aiImageProviders.openai;

    const handleAiCoverGenerate = async (event: React.FormEvent) => {
        event.preventDefault();
        if (aiPrompt.trim().length < 4) return;

        setAiGenerating(true);
        setErrorMessage(null);
        try {
            const res = await fetch(apiImagesStore().url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-XSRF-TOKEN': readXsrfToken(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    mode: 'ai_generate',
                    ai_provider: aiProvider,
                    prompt: aiPrompt.trim(),
                    alt_text: aiAlt.trim() || null,
                }),
            });
            const payload = (await res.json()) as {
                media?: MediaItem;
                message?: string;
            };
            if (!res.ok || !payload.media) {
                throw new Error(
                    payload.message ?? t('Failed to generate cover image.'),
                );
            }
            onSelect(payload.media);
            onOpenChange(false);
        } catch (err) {
            setErrorMessage(
                err instanceof Error
                    ? err.message
                    : t('Failed to generate cover image.'),
            );
        } finally {
            setAiGenerating(false);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90svh] max-w-3xl overflow-y-auto">
                <DialogTitle>{t('Select media')}</DialogTitle>
                <DialogDescription>
                    {t(
                        'Choose an existing file from your media library, upload a new file, or import a stock photo.',
                    )}
                </DialogDescription>

                <div
                    role="tablist"
                    aria-label={t('Media source')}
                    className="flex flex-wrap gap-2 border-b pb-3"
                >
                    <Button
                        type="button"
                        role="tab"
                        aria-selected={tab === 'library'}
                        variant={tab === 'library' ? 'default' : 'outline'}
                        size="sm"
                        onClick={() => setTab('library')}
                    >
                        {t('Media Library')}
                    </Button>
                    {canUpload && (
                        <Button
                            type="button"
                            role="tab"
                            aria-selected={tab === 'upload'}
                            variant={tab === 'upload' ? 'default' : 'outline'}
                            size="sm"
                            onClick={() => setTab('upload')}
                        >
                            <Upload className="size-4" />
                            {t('Upload file')}
                        </Button>
                    )}
                    {canUpload && allowedType !== 'pdf' && (
                        <Button
                            type="button"
                            role="tab"
                            aria-selected={tab === 'stock'}
                            variant={tab === 'stock' ? 'default' : 'outline'}
                            size="sm"
                            onClick={() => setTab('stock')}
                        >
                            <ImageIcon className="size-4" />
                            {t('Stock Photos')}
                        </Button>
                    )}
                    {canUpload && canGenerateAi && allowedType !== 'pdf' && (
                        <Button
                            type="button"
                            role="tab"
                            aria-selected={tab === 'ai'}
                            variant={tab === 'ai' ? 'default' : 'outline'}
                            size="sm"
                            onClick={() => setTab('ai')}
                        >
                            <PenTool className="size-4" />
                            {t('AI Cover')}
                        </Button>
                    )}
                </div>

                {errorMessage && (
                    <div
                        role="alert"
                        className="rounded-lg border border-destructive-border bg-destructive-subtle px-3 py-2 text-sm text-destructive-text"
                    >
                        {errorMessage}
                    </div>
                )}

                {tab === 'library' && (
                    <div className="space-y-4">
                        <div className="flex gap-2">
                            <Input
                                aria-label={t('Search media')}
                                placeholder={t(
                                    'Search by file name or alt text',
                                )}
                                value={search}
                                onChange={(e) => {
                                    setSearch(e.target.value);
                                    setPage(1);
                                }}
                            />
                        </div>

                        {loading ? (
                            <div
                                role="status"
                                className="flex items-center justify-center gap-2 py-12 text-sm text-muted-foreground"
                            >
                                <Spinner />
                                {t('Loading media...')}
                            </div>
                        ) : items && items.data.length > 0 ? (
                            <div className="space-y-4">
                                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                                    {items.data.map((item) => (
                                        <button
                                            key={item.id}
                                            type="button"
                                            onClick={() => {
                                                onSelect(item);
                                                onOpenChange(false);
                                            }}
                                            className={cn(
                                                'group flex flex-col overflow-hidden rounded-lg border bg-card text-left transition-colors hover:border-primary',
                                            )}
                                        >
                                            <div className="flex aspect-video w-full items-center justify-center overflow-hidden bg-muted">
                                                {item.is_image ? (
                                                    <img
                                                        src={
                                                            item.thumb_url ??
                                                            item.url
                                                        }
                                                        alt={
                                                            item.alt_text ??
                                                            item.original_name
                                                        }
                                                        width={320}
                                                        height={180}
                                                        className="size-full object-cover"
                                                    />
                                                ) : (
                                                    <FileText className="size-8 text-muted-foreground" />
                                                )}
                                            </div>
                                            <div className="p-2">
                                                <p className="truncate text-xs font-medium">
                                                    {item.original_name}
                                                </p>
                                                <p className="text-[11px] text-muted-foreground uppercase">
                                                    {item.extension}
                                                </p>
                                            </div>
                                        </button>
                                    ))}
                                </div>

                                <div className="flex items-center justify-between gap-2 text-xs text-muted-foreground">
                                    <span>
                                        {t('Page')} {items.current_page} /{' '}
                                        {items.last_page}
                                    </span>
                                    <div className="flex gap-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={items.current_page <= 1}
                                            onClick={() =>
                                                setPage((p) =>
                                                    Math.max(1, p - 1),
                                                )
                                            }
                                        >
                                            {t('Previous')}
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            disabled={
                                                items.current_page >=
                                                items.last_page
                                            }
                                            onClick={() =>
                                                setPage((p) => p + 1)
                                            }
                                        >
                                            {t('Next')}
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        ) : (
                            <div className="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground">
                                <p>{t('No media files found.')}</p>
                                {canUpload && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        className="mt-3"
                                        onClick={() => setTab('upload')}
                                    >
                                        {t('Upload your first file')}
                                    </Button>
                                )}
                            </div>
                        )}
                    </div>
                )}

                {tab === 'upload' && canUpload && (
                    <form onSubmit={handleUpload} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="picker-upload-file">
                                {t(
                                    'File (JPG, PNG, WebP, GIF, or PDF up to 10 MB)',
                                )}
                            </Label>
                            <Input
                                id="picker-upload-file"
                                type="file"
                                accept={
                                    allowedType === 'image'
                                        ? '.jpg,.jpeg,.png,.webp,.gif'
                                        : allowedType === 'pdf'
                                          ? '.pdf'
                                          : '.jpg,.jpeg,.png,.webp,.gif,.pdf'
                                }
                                required
                                onChange={(e) =>
                                    setUploadFile(e.target.files?.[0] ?? null)
                                }
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="picker-upload-alt">
                                {t('Alt text')} ({t('Optional')})
                            </Label>
                            <Input
                                id="picker-upload-alt"
                                value={uploadAlt}
                                maxLength={255}
                                onChange={(e) => setUploadAlt(e.target.value)}
                                placeholder={t(
                                    'Describe the image for screen readers and search engines',
                                )}
                            />
                        </div>
                        <Button
                            type="submit"
                            disabled={uploading || !uploadFile}
                        >
                            {uploading && <Spinner />}
                            {t('Upload and select')}
                        </Button>
                    </form>
                )}

                {tab === 'stock' && canUpload && (
                    <div className="space-y-4">
                        {!anyStockConfigured && (
                            <div className="rounded-lg border bg-muted/40 p-4 text-sm">
                                <p className="font-medium">
                                    {t(
                                        'Stock photo API keys are not configured yet',
                                    )}
                                </p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {t(
                                        'Add a Pexels, Unsplash, or Pixabay API key in Public Site Settings to search stock photos.',
                                    )}
                                </p>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    asChild
                                    className="mt-3"
                                >
                                    <Link href={siteSettingsEdit()}>
                                        {t('Open Public Site Settings')}
                                    </Link>
                                </Button>
                            </div>
                        )}

                        <form
                            onSubmit={handleStockSearch}
                            className="flex flex-wrap gap-2"
                        >
                            <NativeSelect
                                aria-label={t('Provider')}
                                value={stockProvider}
                                onChange={(e) =>
                                    setStockProvider(
                                        e.target.value as
                                            | 'pexels'
                                            | 'unsplash'
                                            | 'pixabay',
                                    )
                                }
                            >
                                <option value="pexels">Pexels</option>
                                <option value="unsplash">Unsplash</option>
                                <option value="pixabay">Pixabay</option>
                            </NativeSelect>
                            <Input
                                aria-label={t('Search stock photos')}
                                className="min-w-48 flex-1"
                                placeholder={t('Enter photo keyword...')}
                                value={stockQuery}
                                onChange={(e) => setStockQuery(e.target.value)}
                            />
                            <Button
                                type="submit"
                                variant="outline"
                                disabled={
                                    stockLoading || stockQuery.trim().length < 2
                                }
                            >
                                {stockLoading ? (
                                    <Spinner />
                                ) : (
                                    <Search className="size-4" />
                                )}
                                {t('Search')}
                            </Button>
                        </form>

                        {stockResults.length > 0 ? (
                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3">
                                {stockResults.map((photo) => (
                                    <div
                                        key={`${photo.provider}-${photo.id}`}
                                        className="flex flex-col justify-between overflow-hidden rounded-lg border bg-card"
                                    >
                                        <div className="aspect-video overflow-hidden bg-muted">
                                            <img
                                                src={photo.preview_url}
                                                alt={photo.alt}
                                                width={320}
                                                height={180}
                                                className="size-full object-cover"
                                            />
                                        </div>
                                        <div className="space-y-2 p-2.5">
                                            <p className="truncate text-xs text-muted-foreground">
                                                {photo.photographer}
                                            </p>
                                            <Button
                                                type="button"
                                                size="sm"
                                                className="w-full"
                                                disabled={importingId !== null}
                                                onClick={() =>
                                                    void handleStockImport(
                                                        photo,
                                                    )
                                                }
                                            >
                                                {importingId === photo.id && (
                                                    <Spinner />
                                                )}
                                                {t('Import and select')}
                                            </Button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <p className="py-6 text-center text-xs text-muted-foreground">
                                {t(
                                    'Search Pexels, Unsplash, or Pixabay to import royalty-free photos directly into your uploads folder.',
                                )}
                            </p>
                        )}
                    </div>
                )}

                {tab === 'ai' && canUpload && canGenerateAi && (
                    <form
                        onSubmit={handleAiCoverGenerate}
                        className="space-y-4"
                    >
                        {!anyAiImageConfigured && (
                            <div className="rounded-lg border bg-muted/40 p-4 text-sm">
                                <p className="font-medium">
                                    {t(
                                        'Gemini or OpenAI API key is required for cover generation',
                                    )}
                                </p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    {t(
                                        'Add a Google Gemini or OpenAI API key in Public Site Settings.',
                                    )}
                                </p>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    asChild
                                    className="mt-3"
                                >
                                    <Link href={siteSettingsEdit()}>
                                        {t('Open Public Site Settings')}
                                    </Link>
                                </Button>
                            </div>
                        )}

                        <div className="grid gap-2">
                            <Label htmlFor="picker-ai-provider">
                                {t('Image model provider')}
                            </Label>
                            <NativeSelect
                                id="picker-ai-provider"
                                className="w-full"
                                value={aiProvider}
                                onChange={(e) =>
                                    setAiProvider(
                                        e.target.value as 'gemini' | 'openai',
                                    )
                                }
                            >
                                <option value="gemini">
                                    Google Gemini (Imagen 3)
                                </option>
                                <option value="openai">
                                    OpenAI (DALL-E 3)
                                </option>
                            </NativeSelect>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="picker-ai-prompt">
                                {t('Cover image prompt')}
                            </Label>
                            <textarea
                                id="picker-ai-prompt"
                                rows={3}
                                required
                                maxLength={1000}
                                placeholder={t(
                                    'Describe the cover visual scene, lighting, and subject without text overlay...',
                                )}
                                value={aiPrompt}
                                onChange={(e) => setAiPrompt(e.target.value)}
                                className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="picker-ai-alt">
                                {t('Alt text')} ({t('Optional')})
                            </Label>
                            <Input
                                id="picker-ai-alt"
                                maxLength={255}
                                value={aiAlt}
                                onChange={(e) => setAiAlt(e.target.value)}
                            />
                        </div>

                        <Button
                            type="submit"
                            disabled={
                                aiGenerating || aiPrompt.trim().length < 4
                            }
                        >
                            {aiGenerating && <Spinner />}
                            {t('Generate cover and save')}
                        </Button>
                    </form>
                )}

                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        {t('Close')}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
