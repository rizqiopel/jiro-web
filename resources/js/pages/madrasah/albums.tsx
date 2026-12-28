import { Head, router, useForm } from '@inertiajs/react';
import { ImageIcon, Images, Plus, Trash2, Video } from 'lucide-react';
import { useState } from 'react';
import { MediaPickerDialog } from '@/components/cms/media-picker-dialog';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useI18n } from '@/lib/i18n';
import { destroy, index, store } from '@/routes/madrasah/albums';
import {
    destroy as destroyItem,
    store as storeItem,
} from '@/routes/madrasah/albums/items';
import type { MadrasahAlbumData } from '@/types/madrasah';

type Props = {
    albums: MadrasahAlbumData[];
};

export default function MadrasahAlbumsPage({ albums }: Props) {
    const { t } = useI18n();
    const [activeAlbumId, setActiveAlbumId] = useState<number | null>(null);
    const [pickerOpen, setPickerOpen] = useState(false);
    const [youtubeUrls, setYoutubeUrls] = useState<Record<number, string>>({});
    const [youtubeCaptions, setYoutubeCaptions] = useState<
        Record<number, string>
    >({});

    const form = useForm({
        title: '',
        description: '',
        event_date: '',
        is_published: true,
    });

    const submitAlbum = (e: React.FormEvent) => {
        e.preventDefault();
        router.post(store().url, form.data, {
            onSuccess: () => form.reset(),
        });
    };

    const addYoutube = (albumId: number) => {
        const url = (youtubeUrls[albumId] ?? '').trim();
        if (!url) return;
        router.post(
            storeItem(albumId).url,
            {
                type: 'youtube',
                youtube_url: url,
                caption: (youtubeCaptions[albumId] ?? '').trim() || null,
            },
            {
                onSuccess: () => {
                    setYoutubeUrls({ ...youtubeUrls, [albumId]: '' });
                    setYoutubeCaptions({ ...youtubeCaptions, [albumId]: '' });
                },
            },
        );
    };

    return (
        <>
            <Head title={t('Activity Gallery')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('Activity Gallery')}
                    description={t(
                        'Organize student activity photo albums and official YouTube video embeds.',
                    )}
                />

                <div className="grid gap-6 lg:grid-cols-[360px_minmax(0,1fr)]">
                    <Card className="h-fit">
                        <CardContent>
                            <form onSubmit={submitAlbum} className="space-y-4">
                                <h2 className="font-semibold">
                                    {t('Create gallery album')}
                                </h2>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="album-title">
                                        {t('Album title')}
                                    </Label>
                                    <Input
                                        id="album-title"
                                        required
                                        value={form.data.title}
                                        onChange={(e) =>
                                            form.setData(
                                                'title',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="album-date">
                                        {t('Event date')}
                                    </Label>
                                    <Input
                                        id="album-date"
                                        type="date"
                                        value={form.data.event_date}
                                        onChange={(e) =>
                                            form.setData(
                                                'event_date',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="album-desc">
                                        {t('Description')}
                                    </Label>
                                    <textarea
                                        id="album-desc"
                                        rows={3}
                                        value={form.data.description}
                                        onChange={(e) =>
                                            form.setData(
                                                'description',
                                                e.target.value,
                                            )
                                        }
                                        className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                    />
                                </div>

                                <label className="flex items-center gap-2 text-sm">
                                    <Checkbox
                                        checked={form.data.is_published}
                                        onCheckedChange={(c) =>
                                            form.setData(
                                                'is_published',
                                                c === true,
                                            )
                                        }
                                    />
                                    <span>{t('Show on public portal')}</span>
                                </label>

                                <Button type="submit" className="w-full">
                                    <Plus className="size-4" />
                                    {t('Create gallery album')}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <div className="min-w-0 space-y-4">
                        {albums.length === 0 ? (
                            <Card>
                                <CardContent className="py-12 text-center">
                                    <Images className="mx-auto size-8 text-muted-foreground" />
                                    <p className="mt-2 text-sm text-muted-foreground">
                                        {t('No gallery albums yet.')}
                                    </p>
                                </CardContent>
                            </Card>
                        ) : (
                            albums.map((album) => (
                                <Card key={album.id}>
                                    <CardContent className="space-y-4">
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div>
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <h3 className="font-semibold">
                                                        {album.title}
                                                    </h3>
                                                    <Badge variant="secondary">
                                                        {album.items.length}{' '}
                                                        {t('items')}
                                                    </Badge>
                                                </div>
                                                {album.description && (
                                                    <p className="mt-1 text-xs text-muted-foreground">
                                                        {album.description}
                                                    </p>
                                                )}
                                            </div>
                                            <div className="flex items-center gap-1.5">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => {
                                                        setActiveAlbumId(
                                                            album.id,
                                                        );
                                                        setPickerOpen(true);
                                                    }}
                                                >
                                                    <ImageIcon className="size-3.5" />
                                                    {t('Add photo')}
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    aria-label={t('Delete')}
                                                    onClick={() => {
                                                        if (
                                                            !window.confirm(
                                                                `${t('Delete')} "${album.title}"?`,
                                                            )
                                                        )
                                                            return;
                                                        router.delete(
                                                            destroy(album.id)
                                                                .url,
                                                        );
                                                    }}
                                                >
                                                    <Trash2 className="size-3.5" />
                                                </Button>
                                            </div>
                                        </div>

                                        <div className="flex flex-wrap gap-2">
                                            <Input
                                                aria-label={t(
                                                    'YouTube video URL',
                                                )}
                                                className="min-w-[200px] flex-1"
                                                placeholder="https://www.youtube.com/watch?v=..."
                                                value={
                                                    youtubeUrls[album.id] ?? ''
                                                }
                                                onChange={(e) =>
                                                    setYoutubeUrls({
                                                        ...youtubeUrls,
                                                        [album.id]:
                                                            e.target.value,
                                                    })
                                                }
                                            />
                                            <Input
                                                aria-label={t('Caption')}
                                                className="w-48"
                                                placeholder={t('Caption')}
                                                value={
                                                    youtubeCaptions[album.id] ??
                                                    ''
                                                }
                                                onChange={(e) =>
                                                    setYoutubeCaptions({
                                                        ...youtubeCaptions,
                                                        [album.id]:
                                                            e.target.value,
                                                    })
                                                }
                                            />
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    addYoutube(album.id)
                                                }
                                            >
                                                <Video className="size-3.5" />
                                                {t('Add YouTube')}
                                            </Button>
                                        </div>

                                        {album.items.length > 0 && (
                                            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                                                {album.items.map((item) => (
                                                    <div
                                                        key={item.id}
                                                        className="relative overflow-hidden rounded-md border bg-muted/30 p-2"
                                                    >
                                                        {item.type ===
                                                            'photo' &&
                                                        item.media ? (
                                                            <img
                                                                src={
                                                                    item.media
                                                                        .thumb_url ??
                                                                    item.media
                                                                        .url
                                                                }
                                                                alt={
                                                                    item.caption ??
                                                                    album.title
                                                                }
                                                                width={180}
                                                                height={101}
                                                                className="aspect-video w-full rounded object-cover"
                                                            />
                                                        ) : (
                                                            <div className="flex aspect-video w-full flex-col items-center justify-center rounded bg-muted text-xs text-muted-foreground">
                                                                <Video className="size-5" />
                                                                <span>
                                                                    YouTube
                                                                </span>
                                                            </div>
                                                        )}
                                                        <div className="mt-1.5 flex items-center justify-between gap-1">
                                                            <span className="truncate text-xs text-muted-foreground">
                                                                {item.caption ??
                                                                    item.youtube_url ??
                                                                    item.type}
                                                            </span>
                                                            <Button
                                                                type="button"
                                                                size="icon"
                                                                variant="ghost"
                                                                className="size-6 shrink-0"
                                                                aria-label={t(
                                                                    'Remove',
                                                                )}
                                                                onClick={() =>
                                                                    router.delete(
                                                                        destroyItem(
                                                                            {
                                                                                album: album.id,
                                                                                item: item.id,
                                                                            },
                                                                        ).url,
                                                                    )
                                                                }
                                                            >
                                                                <Trash2 className="size-3" />
                                                            </Button>
                                                        </div>
                                                    </div>
                                                ))}
                                            </div>
                                        )}
                                    </CardContent>
                                </Card>
                            ))
                        )}
                    </div>
                </div>

                <MediaPickerDialog
                    open={pickerOpen}
                    onOpenChange={setPickerOpen}
                    allowedType="image"
                    canUpload
                    onSelect={(media) => {
                        if (activeAlbumId === null) return;
                        router.post(storeItem(activeAlbumId).url, {
                            type: 'photo',
                            media_id: media.id,
                            caption: media.caption ?? media.alt_text ?? null,
                        });
                    }}
                />
            </main>
        </>
    );
}

MadrasahAlbumsPage.layout = {
    breadcrumbs: [{ title: 'Activity Gallery', href: index() }],
};
