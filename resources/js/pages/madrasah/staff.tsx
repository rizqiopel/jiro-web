import { Head, router, useForm } from '@inertiajs/react';
import { ImageIcon, Pencil, Plus, Trash2, Users } from 'lucide-react';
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
import { destroy, index, store, update } from '@/routes/madrasah/staff';
import type { MediaItem } from '@/types/cms';
import type { MadrasahStaffItem } from '@/types/madrasah';

type Props = {
    staff: MadrasahStaffItem[];
    units: { id: number; name: string; level: string }[];
    groups: ('yayasan' | 'pimpinan' | 'guru' | 'staf_tu')[];
};

const GROUP_LABELS: Record<MadrasahStaffItem['group_type'], string> = {
    yayasan: 'Pengurus Yayasan',
    pimpinan: 'Pimpinan Madrasah',
    guru: 'Guru & Asatidz',
    staf_tu: 'Staf Tata Usaha',
};

export default function MadrasahStaffPage({ staff, units, groups }: Props) {
    const { t } = useI18n();
    const [editing, setEditing] = useState<MadrasahStaffItem | null>(null);
    const [photoMedia, setPhotoMedia] = useState<MediaItem | null>(null);
    const [pickerOpen, setPickerOpen] = useState(false);

    const form = useForm({
        name: '',
        position: '',
        group_type: 'guru' as MadrasahStaffItem['group_type'],
        unit_id: '' as string,
        subject_or_role: '',
        bio: '',
        photo_media_id: null as number | null,
        sort_order: 0,
        is_active: true,
    });

    const resetForm = () => {
        setEditing(null);
        setPhotoMedia(null);
        form.reset();
    };

    const startEdit = (member: MadrasahStaffItem) => {
        setEditing(member);
        setPhotoMedia(member.photo_media ?? null);
        form.setData({
            name: member.name,
            position: member.position,
            group_type: member.group_type,
            unit_id: member.unit_id ? String(member.unit_id) : '',
            subject_or_role: member.subject_or_role ?? '',
            bio: member.bio ?? '',
            photo_media_id: member.photo_media_id,
            sort_order: member.sort_order,
            is_active: member.is_active,
        });
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const payload = {
            ...form.data,
            unit_id: form.data.unit_id ? Number(form.data.unit_id) : null,
        };
        if (editing) {
            router.put(update(editing.id).url, payload, {
                onSuccess: () => resetForm(),
            });
        } else {
            router.post(store().url, payload, {
                onSuccess: () => resetForm(),
            });
        }
    };

    const remove = (member: MadrasahStaffItem) => {
        if (!window.confirm(`${t('Delete')} "${member.name}"?`)) return;
        router.delete(destroy(member.id).url, {
            onSuccess: () => {
                if (editing?.id === member.id) resetForm();
            },
        });
    };

    return (
        <>
            <Head title={t('Leaders, Teachers & Staff')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('Leaders, Teachers & Staff')}
                    description={t(
                        'Directory of foundation leaders, headmasters, teachers, and administration staff.',
                    )}
                />

                <div className="grid gap-6 lg:grid-cols-[380px_minmax(0,1fr)]">
                    <Card className="h-fit">
                        <CardContent>
                            <form onSubmit={submit} className="space-y-4">
                                <div className="flex items-center justify-between gap-2">
                                    <h2 className="font-semibold">
                                        {editing
                                            ? t('Edit staff member')
                                            : t('Add staff member')}
                                    </h2>
                                    {editing && (
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            onClick={resetForm}
                                        >
                                            {t('Cancel')}
                                        </Button>
                                    )}
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="staff-name">
                                        {t('Full name')}
                                    </Label>
                                    <Input
                                        id="staff-name"
                                        required
                                        value={form.data.name}
                                        onChange={(e) =>
                                            form.setData('name', e.target.value)
                                        }
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="staff-position">
                                        {t('Position')}
                                    </Label>
                                    <Input
                                        id="staff-position"
                                        required
                                        value={form.data.position}
                                        onChange={(e) =>
                                            form.setData(
                                                'position',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>

                                <div className="grid grid-cols-2 gap-3">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="staff-group">
                                            {t('Directory group')}
                                        </Label>
                                        <NativeSelect
                                            id="staff-group"
                                            value={form.data.group_type}
                                            onChange={(e) =>
                                                form.setData(
                                                    'group_type',
                                                    e.target
                                                        .value as MadrasahStaffItem['group_type'],
                                                )
                                            }
                                        >
                                            {groups.map((grp) => (
                                                <option key={grp} value={grp}>
                                                    {GROUP_LABELS[grp]}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="staff-unit">
                                            {t('Educational Units')}
                                        </Label>
                                        <NativeSelect
                                            id="staff-unit"
                                            value={form.data.unit_id}
                                            onChange={(e) =>
                                                form.setData(
                                                    'unit_id',
                                                    e.target.value,
                                                )
                                            }
                                        >
                                            <option value="">
                                                {t('All / Foundation')}
                                            </option>
                                            {units.map((u) => (
                                                <option key={u.id} value={u.id}>
                                                    {u.name}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </div>
                                </div>

                                <div className="grid grid-cols-2 gap-3">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="staff-subject">
                                            {t('Subject or field')}
                                        </Label>
                                        <Input
                                            id="staff-subject"
                                            value={form.data.subject_or_role}
                                            onChange={(e) =>
                                                form.setData(
                                                    'subject_or_role',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="staff-order">
                                            {t('Display order')}
                                        </Label>
                                        <Input
                                            id="staff-order"
                                            type="number"
                                            min={0}
                                            value={form.data.sort_order}
                                            onChange={(e) =>
                                                form.setData(
                                                    'sort_order',
                                                    Number(e.target.value) || 0,
                                                )
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="staff-bio">
                                        {t('Short bio')}
                                    </Label>
                                    <textarea
                                        id="staff-bio"
                                        rows={2}
                                        value={form.data.bio}
                                        onChange={(e) =>
                                            form.setData('bio', e.target.value)
                                        }
                                        className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                    />
                                </div>

                                <div className="space-y-2 rounded-md border p-3">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-xs font-medium">
                                            {t('Portrait photo')}
                                        </span>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() => setPickerOpen(true)}
                                        >
                                            <ImageIcon className="size-3.5" />
                                            {t('Select image')}
                                        </Button>
                                    </div>
                                    {photoMedia && (
                                        <div className="flex items-center gap-2">
                                            <img
                                                src={
                                                    photoMedia.thumb_url ??
                                                    photoMedia.url
                                                }
                                                alt={
                                                    photoMedia.alt_text ??
                                                    photoMedia.original_name
                                                }
                                                width={48}
                                                height={48}
                                                className="size-12 rounded-full border object-cover"
                                            />
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                onClick={() => {
                                                    setPhotoMedia(null);
                                                    form.setData(
                                                        'photo_media_id',
                                                        null,
                                                    );
                                                }}
                                            >
                                                {t('Remove')}
                                            </Button>
                                        </div>
                                    )}
                                </div>

                                <label className="flex items-center gap-2 text-sm">
                                    <Checkbox
                                        checked={form.data.is_active}
                                        onCheckedChange={(c) =>
                                            form.setData(
                                                'is_active',
                                                c === true,
                                            )
                                        }
                                    />
                                    <span>{t('Show on public portal')}</span>
                                </label>

                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={form.processing}
                                >
                                    {form.processing ? (
                                        <Spinner />
                                    ) : (
                                        <Plus className="size-4" />
                                    )}
                                    {editing
                                        ? t('Save changes')
                                        : t('Add staff member')}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <div className="min-w-0 space-y-3">
                        {staff.length === 0 ? (
                            <Card>
                                <CardContent className="py-12 text-center">
                                    <Users className="mx-auto size-8 text-muted-foreground" />
                                    <h3 className="mt-3 font-semibold">
                                        {t('No staff profiles yet')}
                                    </h3>
                                </CardContent>
                            </Card>
                        ) : (
                            staff.map((member) => (
                                <Card key={member.id}>
                                    <CardContent className="flex flex-wrap items-center justify-between gap-4">
                                        <div className="flex min-w-0 flex-1 items-center gap-3">
                                            {member.photo_media ? (
                                                <img
                                                    src={
                                                        member.photo_media
                                                            .thumb_url ??
                                                        member.photo_media.url
                                                    }
                                                    alt={member.name}
                                                    width={48}
                                                    height={48}
                                                    className="size-12 shrink-0 rounded-full border object-cover"
                                                />
                                            ) : (
                                                <div className="flex size-12 shrink-0 items-center justify-center rounded-full border bg-muted text-sm font-semibold">
                                                    {member.name
                                                        .slice(0, 2)
                                                        .toUpperCase()}
                                                </div>
                                            )}
                                            <div className="min-w-0 space-y-0.5">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    <h3 className="font-semibold">
                                                        {member.name}
                                                    </h3>
                                                    <Badge variant="secondary">
                                                        {
                                                            GROUP_LABELS[
                                                                member
                                                                    .group_type
                                                            ]
                                                        }
                                                    </Badge>
                                                    {member.unit && (
                                                        <Badge variant="outline">
                                                            {member.unit.name}
                                                        </Badge>
                                                    )}
                                                </div>
                                                <p className="text-xs text-muted-foreground">
                                                    {member.position}
                                                    {member.subject_or_role
                                                        ? ` | ${member.subject_or_role}`
                                                        : ''}
                                                </p>
                                            </div>
                                        </div>
                                        <div className="flex items-center gap-1.5">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    startEdit(member)
                                                }
                                            >
                                                <Pencil className="size-3.5" />
                                                {t('Edit')}
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                aria-label={t('Delete')}
                                                onClick={() => remove(member)}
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

                <MediaPickerDialog
                    open={pickerOpen}
                    onOpenChange={setPickerOpen}
                    allowedType="image"
                    canUpload
                    onSelect={(media) => {
                        setPhotoMedia(media);
                        form.setData('photo_media_id', media.id);
                    }}
                />
            </main>
        </>
    );
}

MadrasahStaffPage.layout = {
    breadcrumbs: [{ title: 'Leaders, Teachers & Staff', href: index() }],
};
