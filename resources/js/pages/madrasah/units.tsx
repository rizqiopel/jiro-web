import { Head, router, useForm } from '@inertiajs/react';
import { GraduationCap, ImageIcon, Pencil, Plus, Trash2 } from 'lucide-react';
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
import { destroy, index, store, update } from '@/routes/madrasah/units';
import type { MediaItem } from '@/types/cms';
import type { MadrasahUnitItem } from '@/types/madrasah';

type Props = {
    units: MadrasahUnitItem[];
    levels: string[];
};

export default function MadrasahUnitsPage({ units, levels }: Props) {
    const { t } = useI18n();
    const [editing, setEditing] = useState<MadrasahUnitItem | null>(null);
    const [heroMedia, setHeroMedia] = useState<MediaItem | null>(null);
    const [pickerOpen, setPickerOpen] = useState(false);

    const form = useForm({
        name: '',
        slug: '',
        level: levels[0] ?? 'MI',
        accreditation: '',
        headmaster: '',
        summary: '',
        description_markdown: '',
        featured_programs_text: '',
        facilities_text: '',
        hero_media_id: null as number | null,
        sort_order: 0,
        is_active: true,
    });

    const resetForm = () => {
        setEditing(null);
        setHeroMedia(null);
        form.reset();
        form.clearErrors();
    };

    const startEdit = (unit: MadrasahUnitItem) => {
        setEditing(unit);
        setHeroMedia(unit.hero_media ?? null);
        form.setData({
            name: unit.name,
            slug: unit.slug,
            level: unit.level,
            accreditation: unit.accreditation ?? '',
            headmaster: unit.headmaster ?? '',
            summary: unit.summary ?? '',
            description_markdown: unit.description_markdown ?? '',
            featured_programs_text: (unit.featured_programs ?? []).join('\n'),
            facilities_text: (unit.facilities ?? []).join('\n'),
            hero_media_id: unit.hero_media_id,
            sort_order: unit.sort_order,
            is_active: unit.is_active,
        });
        form.clearErrors();
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        const payload = {
            name: form.data.name,
            slug: form.data.slug,
            level: form.data.level,
            accreditation: form.data.accreditation,
            headmaster: form.data.headmaster,
            summary: form.data.summary,
            description_markdown: form.data.description_markdown,
            featured_programs: form.data.featured_programs_text
                .split('\n')
                .map((s) => s.trim())
                .filter(Boolean),
            facilities: form.data.facilities_text
                .split('\n')
                .map((s) => s.trim())
                .filter(Boolean),
            hero_media_id: form.data.hero_media_id,
            sort_order: form.data.sort_order,
            is_active: form.data.is_active,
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

    const remove = (unit: MadrasahUnitItem) => {
        if (!window.confirm(`${t('Delete')} "${unit.name}"?`)) return;
        router.delete(destroy(unit.id).url, {
            onSuccess: () => {
                if (editing?.id === unit.id) resetForm();
            },
        });
    };

    return (
        <>
            <Head title={t('Educational Units')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('Educational Units')}
                    description={t(
                        'Manage RA, MI, MTs, MA, Pondok, or TPQ profiles with accreditation, programs, and facilities.',
                    )}
                />

                <div className="grid gap-6 lg:grid-cols-[400px_minmax(0,1fr)]">
                    <Card className="h-fit">
                        <CardContent>
                            <form onSubmit={submit} className="space-y-4">
                                <div className="flex items-center justify-between gap-2">
                                    <h2 className="font-semibold">
                                        {editing
                                            ? t('Edit educational unit')
                                            : t('Add educational unit')}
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
                                    <Label htmlFor="unit-name">
                                        {t('Unit name')}
                                    </Label>
                                    <Input
                                        id="unit-name"
                                        required
                                        value={form.data.name}
                                        onChange={(e) =>
                                            form.setData('name', e.target.value)
                                        }
                                    />
                                </div>

                                <div className="grid grid-cols-2 gap-3">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="unit-level">
                                            {t('Education level')}
                                        </Label>
                                        <NativeSelect
                                            id="unit-level"
                                            value={form.data.level}
                                            onChange={(e) =>
                                                form.setData(
                                                    'level',
                                                    e.target.value,
                                                )
                                            }
                                        >
                                            {levels.map((lvl) => (
                                                <option key={lvl} value={lvl}>
                                                    {lvl}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="unit-accred">
                                            {t('Accreditation')}
                                        </Label>
                                        <Input
                                            id="unit-accred"
                                            placeholder="A (Unggul)"
                                            value={form.data.accreditation}
                                            onChange={(e) =>
                                                form.setData(
                                                    'accreditation',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                </div>

                                <div className="grid grid-cols-2 gap-3">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="unit-headmaster">
                                            {t('Head of unit')}
                                        </Label>
                                        <Input
                                            id="unit-headmaster"
                                            value={form.data.headmaster}
                                            onChange={(e) =>
                                                form.setData(
                                                    'headmaster',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="unit-order">
                                            {t('Display order')}
                                        </Label>
                                        <Input
                                            id="unit-order"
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
                                    <Label htmlFor="unit-summary">
                                        {t('Short summary')}
                                    </Label>
                                    <textarea
                                        id="unit-summary"
                                        rows={2}
                                        value={form.data.summary}
                                        onChange={(e) =>
                                            form.setData(
                                                'summary',
                                                e.target.value,
                                            )
                                        }
                                        className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="unit-programs">
                                        {t('Featured programs (one per line)')}
                                    </Label>
                                    <textarea
                                        id="unit-programs"
                                        rows={3}
                                        value={form.data.featured_programs_text}
                                        onChange={(e) =>
                                            form.setData(
                                                'featured_programs_text',
                                                e.target.value,
                                            )
                                        }
                                        className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="unit-facilities">
                                        {t('Facilities (one per line)')}
                                    </Label>
                                    <textarea
                                        id="unit-facilities"
                                        rows={3}
                                        value={form.data.facilities_text}
                                        onChange={(e) =>
                                            form.setData(
                                                'facilities_text',
                                                e.target.value,
                                            )
                                        }
                                        className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="unit-desc">
                                        {t('Profile details (Markdown)')}
                                    </Label>
                                    <textarea
                                        id="unit-desc"
                                        rows={4}
                                        value={form.data.description_markdown}
                                        onChange={(e) =>
                                            form.setData(
                                                'description_markdown',
                                                e.target.value,
                                            )
                                        }
                                        className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                    />
                                </div>

                                <div className="space-y-2 rounded-md border p-3">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-xs font-medium">
                                            {t('Unit photo')}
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
                                    {heroMedia && (
                                        <div className="flex items-center gap-2">
                                            <img
                                                src={
                                                    heroMedia.thumb_url ??
                                                    heroMedia.url
                                                }
                                                alt={
                                                    heroMedia.alt_text ??
                                                    heroMedia.original_name
                                                }
                                                width={80}
                                                height={45}
                                                className="aspect-video w-20 rounded border object-cover"
                                            />
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                onClick={() => {
                                                    setHeroMedia(null);
                                                    form.setData(
                                                        'hero_media_id',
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
                                        : t('Add educational unit')}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <div className="min-w-0 space-y-4">
                        {units.length === 0 ? (
                            <Card>
                                <CardContent className="py-12 text-center">
                                    <GraduationCap className="mx-auto size-8 text-muted-foreground" />
                                    <h3 className="mt-3 font-semibold">
                                        {t('No educational units yet')}
                                    </h3>
                                    <p className="mt-1 text-sm text-muted-foreground">
                                        {t(
                                            'Add your first educational unit using the form on the left.',
                                        )}
                                    </p>
                                </CardContent>
                            </Card>
                        ) : (
                            units.map((unit) => (
                                <Card key={unit.id}>
                                    <CardContent className="flex flex-wrap items-start justify-between gap-4">
                                        <div className="min-w-0 flex-1 space-y-1.5">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <Badge variant="secondary">
                                                    {unit.level}
                                                </Badge>
                                                {unit.accreditation && (
                                                    <Badge variant="outline">
                                                        {t('Accreditation')}:{' '}
                                                        {unit.accreditation}
                                                    </Badge>
                                                )}
                                                {!unit.is_active && (
                                                    <Badge variant="outline">
                                                        {t('Hidden')}
                                                    </Badge>
                                                )}
                                            </div>
                                            <h3 className="font-semibold">
                                                {unit.name}
                                            </h3>
                                            {unit.headmaster && (
                                                <p className="text-xs text-muted-foreground">
                                                    {t('Head of unit')}:{' '}
                                                    {unit.headmaster}
                                                </p>
                                            )}
                                            {unit.summary && (
                                                <p className="text-sm text-muted-foreground">
                                                    {unit.summary}
                                                </p>
                                            )}
                                            <p className="text-xs text-muted-foreground">
                                                {
                                                    (
                                                        unit.featured_programs ??
                                                        []
                                                    ).length
                                                }{' '}
                                                {t('programs')} |{' '}
                                                {(unit.facilities ?? []).length}{' '}
                                                {t('facilities')} |{' '}
                                                <a
                                                    href={`/unit/${unit.slug}`}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="underline"
                                                >
                                                    /unit/{unit.slug}
                                                </a>
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-1.5">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() => startEdit(unit)}
                                            >
                                                <Pencil className="size-3.5" />
                                                {t('Edit')}
                                            </Button>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                aria-label={t('Delete')}
                                                onClick={() => remove(unit)}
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
                        setHeroMedia(media);
                        form.setData('hero_media_id', media.id);
                    }}
                />
            </main>
        </>
    );
}

MadrasahUnitsPage.layout = {
    breadcrumbs: [{ title: 'Educational Units', href: index() }],
};
