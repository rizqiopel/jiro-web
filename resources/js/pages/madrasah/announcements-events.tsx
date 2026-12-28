import { Head, router, useForm } from '@inertiajs/react';
import {
    Calendar,
    FileText,
    Megaphone,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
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
import { useI18n } from '@/lib/i18n';
import {
    destroy as destroyAnnouncement,
    index,
    store as storeAnnouncement,
    update as updateAnnouncement,
} from '@/routes/madrasah/announcements';
import {
    destroy as destroyEvent,
    store as storeEvent,
    update as updateEvent,
} from '@/routes/madrasah/events';
import type { MediaItem } from '@/types/cms';
import type {
    MadrasahAnnouncementItem,
    MadrasahEventItem,
} from '@/types/madrasah';

type Props = {
    announcements: MadrasahAnnouncementItem[];
    events: MadrasahEventItem[];
    eventCategories: string[];
};

export default function MadrasahAnnouncementsEventsPage({
    announcements,
    events,
    eventCategories,
}: Props) {
    const { t } = useI18n();
    const [tab, setTab] = useState<'announcements' | 'events'>('announcements');
    const [editingAnn, setEditingAnn] =
        useState<MadrasahAnnouncementItem | null>(null);
    const [editingEv, setEditingEv] = useState<MadrasahEventItem | null>(null);
    const [pdfMedia, setPdfMedia] = useState<MediaItem | null>(null);
    const [pickerOpen, setPickerOpen] = useState(false);

    const annForm = useForm({
        title: '',
        excerpt: '',
        content_markdown: '',
        attachment_media_id: null as number | null,
        is_pinned: false,
        status: 'published' as 'draft' | 'published',
    });

    const evForm = useForm({
        title: '',
        category: eventCategories[0] ?? 'akademik',
        location: '',
        starts_at: '',
        ends_at: '',
        description: '',
        is_published: true,
    });

    const resetAnn = () => {
        setEditingAnn(null);
        setPdfMedia(null);
        annForm.reset();
    };

    const submitAnn = (e: React.FormEvent) => {
        e.preventDefault();
        if (editingAnn) {
            router.put(updateAnnouncement(editingAnn.id).url, annForm.data, {
                onSuccess: () => resetAnn(),
            });
        } else {
            router.post(storeAnnouncement().url, annForm.data, {
                onSuccess: () => resetAnn(),
            });
        }
    };

    const resetEv = () => {
        setEditingEv(null);
        evForm.reset();
    };

    const submitEv = (e: React.FormEvent) => {
        e.preventDefault();
        const payload = {
            ...evForm.data,
            ends_at: evForm.data.ends_at || null,
        };
        if (editingEv) {
            router.put(updateEvent(editingEv.id).url, payload, {
                onSuccess: () => resetEv(),
            });
        } else {
            router.post(storeEvent().url, payload, {
                onSuccess: () => resetEv(),
            });
        }
    };

    return (
        <>
            <Head title={t('Announcements & Agenda')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('Announcements & Agenda')}
                    description={t(
                        'Publish official circulars with downloadable PDF attachments and manage the academic calendar.',
                    )}
                />

                <div
                    role="tablist"
                    aria-label={t('Announcements & Agenda')}
                    className="flex flex-wrap gap-2"
                >
                    <Button
                        type="button"
                        role="tab"
                        aria-selected={tab === 'announcements'}
                        variant={
                            tab === 'announcements' ? 'default' : 'outline'
                        }
                        onClick={() => setTab('announcements')}
                    >
                        <Megaphone className="size-4" />
                        {t('Official Announcements')} ({announcements.length})
                    </Button>
                    <Button
                        type="button"
                        role="tab"
                        aria-selected={tab === 'events'}
                        variant={tab === 'events' ? 'default' : 'outline'}
                        onClick={() => setTab('events')}
                    >
                        <Calendar className="size-4" />
                        {t('Academic Agenda')} ({events.length})
                    </Button>
                </div>

                {tab === 'announcements' ? (
                    <div className="grid gap-6 lg:grid-cols-[400px_minmax(0,1fr)]">
                        <Card className="h-fit">
                            <CardContent>
                                <form
                                    onSubmit={submitAnn}
                                    className="space-y-4"
                                >
                                    <div className="flex items-center justify-between gap-2">
                                        <h2 className="font-semibold">
                                            {editingAnn
                                                ? t('Edit announcement')
                                                : t('New announcement')}
                                        </h2>
                                        {editingAnn && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                onClick={resetAnn}
                                            >
                                                {t('Cancel')}
                                            </Button>
                                        )}
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="ann-title">
                                            {t('Title')}
                                        </Label>
                                        <Input
                                            id="ann-title"
                                            required
                                            value={annForm.data.title}
                                            onChange={(e) =>
                                                annForm.setData(
                                                    'title',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="ann-excerpt">
                                            {t('Short summary')}
                                        </Label>
                                        <textarea
                                            id="ann-excerpt"
                                            rows={2}
                                            value={annForm.data.excerpt}
                                            onChange={(e) =>
                                                annForm.setData(
                                                    'excerpt',
                                                    e.target.value,
                                                )
                                            }
                                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                        />
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="ann-body">
                                            {t('Announcement body (Markdown)')}
                                        </Label>
                                        <textarea
                                            id="ann-body"
                                            rows={5}
                                            value={
                                                annForm.data.content_markdown
                                            }
                                            onChange={(e) =>
                                                annForm.setData(
                                                    'content_markdown',
                                                    e.target.value,
                                                )
                                            }
                                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                        />
                                    </div>

                                    <div className="space-y-2 rounded-md border p-3">
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="text-xs font-medium">
                                                {t('PDF Circular Attachment')}
                                            </span>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    setPickerOpen(true)
                                                }
                                            >
                                                <FileText className="size-3.5" />
                                                {t('Select PDF')}
                                            </Button>
                                        </div>
                                        {pdfMedia && (
                                            <div className="flex items-center justify-between gap-2 text-xs">
                                                <span className="truncate">
                                                    {pdfMedia.original_name}
                                                </span>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() => {
                                                        setPdfMedia(null);
                                                        annForm.setData(
                                                            'attachment_media_id',
                                                            null,
                                                        );
                                                    }}
                                                >
                                                    {t('Remove')}
                                                </Button>
                                            </div>
                                        )}
                                    </div>

                                    <div className="grid grid-cols-2 gap-3">
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="ann-status">
                                                {t('Status')}
                                            </Label>
                                            <NativeSelect
                                                id="ann-status"
                                                value={annForm.data.status}
                                                onChange={(e) =>
                                                    annForm.setData(
                                                        'status',
                                                        e.target.value as
                                                            | 'draft'
                                                            | 'published',
                                                    )
                                                }
                                            >
                                                <option value="published">
                                                    {t('Published')}
                                                </option>
                                                <option value="draft">
                                                    {t('Draft')}
                                                </option>
                                            </NativeSelect>
                                        </div>
                                        <label className="mt-6 flex items-center gap-2 text-sm">
                                            <Checkbox
                                                checked={annForm.data.is_pinned}
                                                onCheckedChange={(c) =>
                                                    annForm.setData(
                                                        'is_pinned',
                                                        c === true,
                                                    )
                                                }
                                            />
                                            <span>{t('Pinned')}</span>
                                        </label>
                                    </div>

                                    <Button type="submit" className="w-full">
                                        <Plus className="size-4" />
                                        {editingAnn
                                            ? t('Save changes')
                                            : t('Publish announcement')}
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>

                        <div className="min-w-0 space-y-3">
                            {announcements.length === 0 ? (
                                <Card>
                                    <CardContent className="py-12 text-center">
                                        <Megaphone className="mx-auto size-8 text-muted-foreground" />
                                        <p className="mt-2 text-sm text-muted-foreground">
                                            {t(
                                                'No announcements published yet.',
                                            )}
                                        </p>
                                    </CardContent>
                                </Card>
                            ) : (
                                announcements.map((ann) => (
                                    <Card key={ann.id}>
                                        <CardContent className="flex flex-wrap items-start justify-between gap-3">
                                            <div className="min-w-0 flex-1 space-y-1">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <Badge
                                                        variant={
                                                            ann.status ===
                                                            'published'
                                                                ? 'default'
                                                                : 'secondary'
                                                        }
                                                    >
                                                        {ann.status}
                                                    </Badge>
                                                    {ann.is_pinned && (
                                                        <Badge variant="outline">
                                                            {t('Pinned')}
                                                        </Badge>
                                                    )}
                                                    {ann.attachment_media && (
                                                        <Badge variant="outline">
                                                            PDF:{' '}
                                                            {
                                                                ann
                                                                    .attachment_media
                                                                    .original_name
                                                            }
                                                        </Badge>
                                                    )}
                                                </div>
                                                <h3 className="font-semibold">
                                                    {ann.title}
                                                </h3>
                                                {ann.excerpt && (
                                                    <p className="text-xs text-muted-foreground">
                                                        {ann.excerpt}
                                                    </p>
                                                )}
                                            </div>
                                            <div className="flex items-center gap-1.5">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => {
                                                        setEditingAnn(ann);
                                                        setPdfMedia(
                                                            ann.attachment_media ??
                                                                null,
                                                        );
                                                        annForm.setData({
                                                            title: ann.title,
                                                            excerpt:
                                                                ann.excerpt ??
                                                                '',
                                                            content_markdown:
                                                                ann.content_markdown ??
                                                                '',
                                                            attachment_media_id:
                                                                ann.attachment_media_id,
                                                            is_pinned:
                                                                ann.is_pinned,
                                                            status: ann.status,
                                                        });
                                                    }}
                                                >
                                                    <Pencil className="size-3.5" />
                                                    {t('Edit')}
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    aria-label={t('Delete')}
                                                    onClick={() => {
                                                        if (
                                                            !window.confirm(
                                                                `${t('Delete')} "${ann.title}"?`,
                                                            )
                                                        )
                                                            return;
                                                        router.delete(
                                                            destroyAnnouncement(
                                                                ann.id,
                                                            ).url,
                                                        );
                                                    }}
                                                >
                                                    <Trash2 className="size-3.5" />
                                                </Button>
                                            </div>
                                        </CardContent>
                                    </Card>
                                ))
                            )}
                        </div>
                    </div>
                ) : (
                    <div className="grid gap-6 lg:grid-cols-[400px_minmax(0,1fr)]">
                        <Card className="h-fit">
                            <CardContent>
                                <form onSubmit={submitEv} className="space-y-4">
                                    <div className="flex items-center justify-between gap-2">
                                        <h2 className="font-semibold">
                                            {editingEv
                                                ? t('Edit agenda event')
                                                : t('Add agenda event')}
                                        </h2>
                                        {editingEv && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                onClick={resetEv}
                                            >
                                                {t('Cancel')}
                                            </Button>
                                        )}
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="ev-title">
                                            {t('Event title')}
                                        </Label>
                                        <Input
                                            id="ev-title"
                                            required
                                            value={evForm.data.title}
                                            onChange={(e) =>
                                                evForm.setData(
                                                    'title',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>

                                    <div className="grid grid-cols-2 gap-3">
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="ev-cat">
                                                {t('Category')}
                                            </Label>
                                            <NativeSelect
                                                id="ev-cat"
                                                value={evForm.data.category}
                                                onChange={(e) =>
                                                    evForm.setData(
                                                        'category',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                {eventCategories.map((cat) => (
                                                    <option
                                                        key={cat}
                                                        value={cat}
                                                    >
                                                        {cat}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="ev-loc">
                                                {t('Location')}
                                            </Label>
                                            <Input
                                                id="ev-loc"
                                                value={evForm.data.location}
                                                onChange={(e) =>
                                                    evForm.setData(
                                                        'location',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    </div>

                                    <div className="grid grid-cols-2 gap-3">
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="ev-start">
                                                {t('Start date')}
                                            </Label>
                                            <Input
                                                id="ev-start"
                                                type="datetime-local"
                                                required
                                                value={evForm.data.starts_at}
                                                onChange={(e) =>
                                                    evForm.setData(
                                                        'starts_at',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="ev-end">
                                                {t('End date (optional)')}
                                            </Label>
                                            <Input
                                                id="ev-end"
                                                type="datetime-local"
                                                value={evForm.data.ends_at}
                                                onChange={(e) =>
                                                    evForm.setData(
                                                        'ends_at',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="ev-desc">
                                            {t('Description')}
                                        </Label>
                                        <textarea
                                            id="ev-desc"
                                            rows={3}
                                            value={evForm.data.description}
                                            onChange={(e) =>
                                                evForm.setData(
                                                    'description',
                                                    e.target.value,
                                                )
                                            }
                                            className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                        />
                                    </div>

                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            checked={evForm.data.is_published}
                                            onCheckedChange={(c) =>
                                                evForm.setData(
                                                    'is_published',
                                                    c === true,
                                                )
                                            }
                                        />
                                        <span>
                                            {t('Show on public portal')}
                                        </span>
                                    </label>

                                    <Button type="submit" className="w-full">
                                        <Plus className="size-4" />
                                        {editingEv
                                            ? t('Save changes')
                                            : t('Add agenda event')}
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>

                        <div className="min-w-0 space-y-3">
                            {events.length === 0 ? (
                                <Card>
                                    <CardContent className="py-12 text-center">
                                        <Calendar className="mx-auto size-8 text-muted-foreground" />
                                        <p className="mt-2 text-sm text-muted-foreground">
                                            {t('No agenda events yet.')}
                                        </p>
                                    </CardContent>
                                </Card>
                            ) : (
                                events.map((ev) => (
                                    <Card key={ev.id}>
                                        <CardContent className="flex flex-wrap items-start justify-between gap-3">
                                            <div className="min-w-0 flex-1 space-y-1">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <Badge variant="secondary">
                                                        {ev.category}
                                                    </Badge>
                                                    <span className="text-xs text-muted-foreground">
                                                        {ev.starts_at
                                                            .slice(0, 16)
                                                            .replace('T', ' ')}
                                                    </span>
                                                </div>
                                                <h3 className="font-semibold">
                                                    {ev.title}
                                                </h3>
                                                {ev.location && (
                                                    <p className="text-xs text-muted-foreground">
                                                        {ev.location}
                                                    </p>
                                                )}
                                            </div>
                                            <div className="flex items-center gap-1.5">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => {
                                                        setEditingEv(ev);
                                                        evForm.setData({
                                                            title: ev.title,
                                                            category:
                                                                ev.category,
                                                            location:
                                                                ev.location ??
                                                                '',
                                                            starts_at:
                                                                ev.starts_at.slice(
                                                                    0,
                                                                    16,
                                                                ),
                                                            ends_at: ev.ends_at
                                                                ? ev.ends_at.slice(
                                                                      0,
                                                                      16,
                                                                  )
                                                                : '',
                                                            description:
                                                                ev.description ??
                                                                '',
                                                            is_published:
                                                                ev.is_published,
                                                        });
                                                    }}
                                                >
                                                    <Pencil className="size-3.5" />
                                                    {t('Edit')}
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    aria-label={t('Delete')}
                                                    onClick={() => {
                                                        if (
                                                            !window.confirm(
                                                                `${t('Delete')} "${ev.title}"?`,
                                                            )
                                                        )
                                                            return;
                                                        router.delete(
                                                            destroyEvent(ev.id)
                                                                .url,
                                                        );
                                                    }}
                                                >
                                                    <Trash2 className="size-3.5" />
                                                </Button>
                                            </div>
                                        </CardContent>
                                    </Card>
                                ))
                            )}
                        </div>
                    </div>
                )}

                <MediaPickerDialog
                    open={pickerOpen}
                    onOpenChange={setPickerOpen}
                    allowedType="pdf"
                    canUpload
                    onSelect={(media) => {
                        setPdfMedia(media);
                        annForm.setData('attachment_media_id', media.id);
                    }}
                />
            </main>
        </>
    );
}

MadrasahAnnouncementsEventsPage.layout = {
    breadcrumbs: [{ title: 'Announcements & Agenda', href: index() }],
};
