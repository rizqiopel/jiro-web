import { Head, router, useForm, usePage } from '@inertiajs/react';
import { FileText, ImageIcon, Search, Trash2, Upload } from 'lucide-react';
import { useState } from 'react';
import { MediaPickerDialog } from '@/components/cms/media-picker-dialog';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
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
import { Spinner } from '@/components/ui/spinner';
import { useI18n } from '@/lib/i18n';
import { destroy, index, store, update } from '@/routes/media';
import type { MediaItem, Paginated, StockProviderMap } from '@/types/cms';

type Filters = {
    search: string;
    type: string;
    source: string;
};

type Props = {
    media: Paginated<MediaItem>;
    filters: Filters;
    stockProviders: StockProviderMap;
    can: {
        upload: boolean;
        delete: boolean;
        manageIntegrations: boolean;
    };
};

function formatBytes(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
}

export default function MediaIndex({ media, filters, can }: Props) {
    const { t } = useI18n();
    const { errors } = usePage().props;
    const [search, setSearch] = useState(filters.search);
    const [pending, setPending] = useState(false);
    const [uploadOpen, setUploadOpen] = useState(false);
    const [stockOpen, setStockOpen] = useState(false);
    const [editing, setEditing] = useState<MediaItem | null>(null);
    const [deleting, setDeleting] = useState<MediaItem | null>(null);

    const uploadForm = useForm<{
        file: File | null;
        alt_text: string;
        caption: string;
    }>({
        file: null,
        alt_text: '',
        caption: '',
    });

    const editForm = useForm({
        alt_text: '',
        caption: '',
    });

    const deleteForm = useForm({});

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

    const applyFilter = (next: Partial<Filters>) =>
        visit(index({ query: { ...filters, ...next, page: 1 } }).url);

    const openEdit = (item: MediaItem) => {
        setEditing(item);
        editForm.setData({
            alt_text: item.alt_text ?? '',
            caption: item.caption ?? '',
        });
    };

    return (
        <>
            <Head title={t('Media Library')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('Media Library')}
                    description={t(
                        'Upload images and PDF documents directly to public/uploads with automatic WebP thumbnail optimization.',
                    )}
                    actions={
                        can.upload && (
                            <div className="flex flex-wrap gap-2">
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setStockOpen(true)}
                                >
                                    <ImageIcon className="size-4" />
                                    {t('Stock Photos')}
                                </Button>
                                <Button
                                    type="button"
                                    onClick={() => setUploadOpen(true)}
                                >
                                    <Upload className="size-4" />
                                    {t('Upload file')}
                                </Button>
                            </div>
                        )
                    }
                />

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        applyFilter({ search });
                    }}
                    className="flex flex-wrap items-center gap-3"
                >
                    <div className="flex min-w-0 flex-1 basis-64 gap-2">
                        <Input
                            aria-label={t('Search media')}
                            placeholder={t('Search by file name or alt text')}
                            value={search}
                            disabled={pending}
                            onChange={(e) => setSearch(e.target.value)}
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={pending}
                        >
                            <Search className="size-4" />
                            {t('Search')}
                        </Button>
                    </div>
                    <NativeSelect
                        aria-label={t('File type')}
                        value={filters.type}
                        disabled={pending}
                        onChange={(e) => applyFilter({ type: e.target.value })}
                    >
                        <option value="">{t('All types')}</option>
                        <option value="image">{t('Images')}</option>
                        <option value="pdf">PDF</option>
                    </NativeSelect>
                    <NativeSelect
                        aria-label={t('Media source')}
                        value={filters.source}
                        disabled={pending}
                        onChange={(e) =>
                            applyFilter({ source: e.target.value })
                        }
                    >
                        <option value="">{t('All sources')}</option>
                        <option value="upload">{t('Direct upload')}</option>
                        <option value="pexels">Pexels</option>
                        <option value="unsplash">Unsplash</option>
                        <option value="pixabay">Pixabay</option>
                    </NativeSelect>
                    <Button
                        type="button"
                        variant="ghost"
                        disabled={pending}
                        onClick={() => visit(index().url)}
                    >
                        {t('Reset filters')}
                    </Button>
                </form>

                {Object.entries(errors).map(([key, msg]) => (
                    <InputError key={key} message={String(msg)} />
                ))}

                {media.data.length > 0 ? (
                    <div className="space-y-4">
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-4">
                            {media.data.map((item) => (
                                <article
                                    key={item.id}
                                    className="flex flex-col justify-between overflow-hidden rounded-xl border bg-card"
                                >
                                    <div>
                                        <div className="flex aspect-video items-center justify-center overflow-hidden bg-muted">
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
                                                    width={360}
                                                    height={202}
                                                    className="size-full object-cover"
                                                />
                                            ) : (
                                                <div className="flex flex-col items-center gap-1 text-muted-foreground">
                                                    <FileText className="size-10" />
                                                    <span className="text-xs font-semibold uppercase">
                                                        PDF
                                                    </span>
                                                </div>
                                            )}
                                        </div>
                                        <div className="space-y-1.5 p-3.5">
                                            <p className="truncate text-sm font-medium">
                                                {item.original_name}
                                            </p>
                                            <div className="flex flex-wrap items-center gap-1.5 text-xs text-muted-foreground">
                                                <Badge variant="secondary">
                                                    {item.extension.toUpperCase()}
                                                </Badge>
                                                <span>
                                                    {formatBytes(item.size)}
                                                </span>
                                                {item.width && item.height && (
                                                    <span>
                                                        · {item.width}x
                                                        {item.height}
                                                    </span>
                                                )}
                                            </div>
                                            {item.alt_text && (
                                                <p className="truncate text-xs text-muted-foreground">
                                                    Alt: {item.alt_text}
                                                </p>
                                            )}
                                        </div>
                                    </div>

                                    <div className="flex flex-wrap items-center gap-2 border-t p-3">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            asChild
                                        >
                                            <a
                                                href={item.url}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                            >
                                                {t('Open')}
                                            </a>
                                        </Button>
                                        {can.upload && (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="sm"
                                                onClick={() => openEdit(item)}
                                            >
                                                {t('Edit')}
                                            </Button>
                                        )}
                                        {can.delete && (
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                aria-label={`${t('Delete')}: ${item.original_name}`}
                                                onClick={() =>
                                                    setDeleting(item)
                                                }
                                            >
                                                <Trash2 className="size-4 text-destructive-text" />
                                            </Button>
                                        )}
                                    </div>
                                </article>
                            ))}
                        </div>

                        <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
                            <p className="text-muted-foreground">
                                {t('Results')}: {media.from ?? 0}-
                                {media.to ?? 0} / {media.total}
                            </p>
                            <div className="flex gap-2">
                                <Button
                                    variant="outline"
                                    disabled={pending || !media.prev_page_url}
                                    onClick={() =>
                                        media.prev_page_url &&
                                        visit(media.prev_page_url)
                                    }
                                >
                                    {t('Previous')}
                                </Button>
                                <Button
                                    variant="outline"
                                    disabled={pending || !media.next_page_url}
                                    onClick={() =>
                                        media.next_page_url &&
                                        visit(media.next_page_url)
                                    }
                                >
                                    {t('Next')}
                                </Button>
                            </div>
                        </div>
                    </div>
                ) : (
                    <EmptyState
                        icon={ImageIcon}
                        title={t('No media files found.')}
                        description={t(
                            filters.search || filters.type || filters.source
                                ? 'Try changing your search filters.'
                                : 'Upload JPG, PNG, WebP images or PDF documents to reuse across posts and pages.',
                        )}
                        action={
                            can.upload ? (
                                <Button
                                    type="button"
                                    onClick={() => setUploadOpen(true)}
                                >
                                    <Upload className="size-4" />
                                    {t('Upload file')}
                                </Button>
                            ) : undefined
                        }
                    />
                )}

                {/* Upload Dialog */}
                <Dialog open={uploadOpen} onOpenChange={setUploadOpen}>
                    <DialogContent>
                        <DialogTitle>{t('Upload file')}</DialogTitle>
                        <DialogDescription>
                            {t(
                                'Supported formats: JPG, PNG, WebP, GIF, and PDF up to 10 MB.',
                            )}
                        </DialogDescription>
                        <form
                            className="space-y-4"
                            onSubmit={(e) => {
                                e.preventDefault();
                                uploadForm.post(store().url, {
                                    forceFormData: true,
                                    onSuccess: () => {
                                        uploadForm.reset();
                                        setUploadOpen(false);
                                    },
                                });
                            }}
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="media-file">{t('File')}</Label>
                                <Input
                                    id="media-file"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,.webp,.gif,.pdf"
                                    required
                                    onChange={(e) =>
                                        uploadForm.setData(
                                            'file',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                                <InputError message={uploadForm.errors.file} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="media-alt">
                                    {t('Alt text')} ({t('Optional')})
                                </Label>
                                <Input
                                    id="media-alt"
                                    maxLength={255}
                                    value={uploadForm.data.alt_text}
                                    onChange={(e) =>
                                        uploadForm.setData(
                                            'alt_text',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="media-caption">
                                    {t('Caption')} ({t('Optional')})
                                </Label>
                                <Input
                                    id="media-caption"
                                    maxLength={500}
                                    value={uploadForm.data.caption}
                                    onChange={(e) =>
                                        uploadForm.setData(
                                            'caption',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setUploadOpen(false)}
                                >
                                    {t('Cancel')}
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={
                                        uploadForm.processing ||
                                        !uploadForm.data.file
                                    }
                                >
                                    {uploadForm.processing && <Spinner />}
                                    {t('Upload')}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>

                {/* Stock Photo Picker for direct import into Media Library */}
                <MediaPickerDialog
                    open={stockOpen}
                    onOpenChange={setStockOpen}
                    initialTab="stock"
                    canUpload={can.upload}
                    onSelect={() => visit(index().url)}
                />

                {/* Edit Metadata Dialog */}
                <Dialog
                    open={editing !== null}
                    onOpenChange={(open) => {
                        if (!open) setEditing(null);
                    }}
                >
                    <DialogContent>
                        <DialogTitle>{t('Edit media details')}</DialogTitle>
                        <DialogDescription>
                            {editing?.original_name}
                        </DialogDescription>
                        <form
                            className="space-y-4"
                            onSubmit={(e) => {
                                e.preventDefault();
                                if (!editing) return;
                                editForm.put(update(editing.id).url, {
                                    preserveScroll: true,
                                    onSuccess: () => setEditing(null),
                                });
                            }}
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="edit-alt">
                                    {t('Alt text')}
                                </Label>
                                <Input
                                    id="edit-alt"
                                    maxLength={255}
                                    value={editForm.data.alt_text}
                                    onChange={(e) =>
                                        editForm.setData(
                                            'alt_text',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="edit-caption">
                                    {t('Caption')}
                                </Label>
                                <Input
                                    id="edit-caption"
                                    maxLength={500}
                                    value={editForm.data.caption}
                                    onChange={(e) =>
                                        editForm.setData(
                                            'caption',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setEditing(null)}
                                >
                                    {t('Cancel')}
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={editForm.processing}
                                >
                                    {editForm.processing && <Spinner />}
                                    {t('Save changes')}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>

                {/* Delete Dialog */}
                <Dialog
                    open={deleting !== null}
                    onOpenChange={(open) => {
                        if (!open) setDeleting(null);
                    }}
                >
                    <DialogContent>
                        <DialogTitle>{t('Delete media file?')}</DialogTitle>
                        <DialogDescription>
                            {deleting?.original_name}
                        </DialogDescription>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setDeleting(null)}
                            >
                                {t('Cancel')}
                            </Button>
                            <Button
                                type="button"
                                variant="destructive"
                                disabled={deleteForm.processing}
                                onClick={() => {
                                    if (!deleting) return;
                                    deleteForm.delete(
                                        destroy(deleting.id).url,
                                        {
                                            onSuccess: () => setDeleting(null),
                                        },
                                    );
                                }}
                            >
                                {deleteForm.processing && <Spinner />}
                                {t('Delete')}
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </main>
        </>
    );
}

MediaIndex.layout = {
    breadcrumbs: [{ title: 'Media Library', href: index() }],
};
