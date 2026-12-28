import { Head, router, useForm } from '@inertiajs/react';
import { ClipboardCheck, FileText, Plus, Trash2 } from 'lucide-react';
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
import { edit, update } from '@/routes/madrasah/admissions';
import {
    destroy as destroyApplicant,
    update as updateApplicant,
} from '@/routes/madrasah/admissions/applicants';
import type { MediaItem } from '@/types/cms';
import type {
    MadrasahAdmissionData,
    MadrasahAdmissionStep,
    MadrasahApplicantItem,
} from '@/types/madrasah';

type Props = {
    admission: MadrasahAdmissionData;
    applicants: MadrasahApplicantItem[];
    modes: ('whatsapp' | 'form' | 'hybrid')[];
    applicantStatuses: ('new' | 'reviewed' | 'accepted' | 'archived')[];
};

export default function MadrasahAdmissionsPage({
    admission,
    applicants,
    modes,
    applicantStatuses,
}: Props) {
    const { t } = useI18n();
    const [brochureMedia, setBrochureMedia] = useState<MediaItem | null>(
        admission.brochure_media ?? null,
    );
    const [pickerOpen, setPickerOpen] = useState(false);

    const form = useForm({
        academic_year: admission.academic_year,
        is_open: admission.is_open,
        headline: admission.headline ?? '',
        summary: admission.summary ?? '',
        registration_mode: admission.registration_mode,
        committee_whatsapp: admission.committee_whatsapp ?? '',
        brochure_media_id: admission.brochure_media_id,
        flow_steps: (admission.flow_steps ?? []) as MadrasahAdmissionStep[],
        requirements_text: (admission.requirements ?? []).join('\n'),
        schedule_notes: admission.schedule_notes ?? '',
    });

    const addStep = () => {
        form.setData('flow_steps', [
            ...form.data.flow_steps,
            { title: '', description: '' },
        ]);
    };

    const updateStep = (
        index: number,
        field: keyof MadrasahAdmissionStep,
        value: string,
    ) => {
        const next = form.data.flow_steps.map((item, idx) =>
            idx === index ? { ...item, [field]: value } : item,
        );
        form.setData('flow_steps', next);
    };

    const removeStep = (index: number) => {
        form.setData(
            'flow_steps',
            form.data.flow_steps.filter((_, idx) => idx !== index),
        );
    };

    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        router.put(update().url, {
            academic_year: form.data.academic_year,
            is_open: form.data.is_open,
            headline: form.data.headline,
            summary: form.data.summary,
            registration_mode: form.data.registration_mode,
            committee_whatsapp: form.data.committee_whatsapp,
            brochure_media_id: form.data.brochure_media_id,
            flow_steps: form.data.flow_steps.filter(
                (s) => s.title.trim() !== '',
            ),
            requirements: form.data.requirements_text
                .split('\n')
                .map((s) => s.trim())
                .filter(Boolean),
            schedule_notes: form.data.schedule_notes,
        });
    };

    return (
        <>
            <Head title={t('Admissions (PPDB)')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('Admissions (PPDB)')}
                    description={t(
                        'Configure the active academic year, open/closed status, registration flow, brochure PDF, and review incoming applicants.',
                    )}
                />

                <div className="grid gap-6 lg:grid-cols-[440px_minmax(0,1fr)]">
                    <Card className="h-fit">
                        <CardContent>
                            <form onSubmit={submit} className="space-y-4">
                                <div className="flex items-center justify-between gap-2">
                                    <h2 className="font-semibold">
                                        {t('PPDB configuration')}
                                    </h2>
                                    <a
                                        href="/ppdb"
                                        target="_blank"
                                        rel="noreferrer"
                                        className="text-xs underline"
                                    >
                                        /ppdb
                                    </a>
                                </div>

                                <div className="grid grid-cols-2 gap-3">
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="ppdb-year">
                                            {t('Academic year')}
                                        </Label>
                                        <Input
                                            id="ppdb-year"
                                            required
                                            placeholder="2026/2027"
                                            value={form.data.academic_year}
                                            onChange={(e) =>
                                                form.setData(
                                                    'academic_year',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="ppdb-mode">
                                            {t('Registration mode')}
                                        </Label>
                                        <NativeSelect
                                            id="ppdb-mode"
                                            value={form.data.registration_mode}
                                            onChange={(e) =>
                                                form.setData(
                                                    'registration_mode',
                                                    e.target
                                                        .value as MadrasahAdmissionData['registration_mode'],
                                                )
                                            }
                                        >
                                            {modes.map((m) => (
                                                <option key={m} value={m}>
                                                    {m}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </div>
                                </div>

                                <label className="flex items-center gap-2 text-sm font-medium">
                                    <Checkbox
                                        checked={form.data.is_open}
                                        onCheckedChange={(c) =>
                                            form.setData('is_open', c === true)
                                        }
                                    />
                                    <span>
                                        {t('Admissions currently open')}
                                    </span>
                                </label>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="ppdb-headline">
                                        {t('Headline')}
                                    </Label>
                                    <Input
                                        id="ppdb-headline"
                                        value={form.data.headline}
                                        onChange={(e) =>
                                            form.setData(
                                                'headline',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="ppdb-summary">
                                        {t('Short summary')}
                                    </Label>
                                    <textarea
                                        id="ppdb-summary"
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
                                    <Label htmlFor="ppdb-wa">
                                        {t('Committee WhatsApp')}
                                    </Label>
                                    <Input
                                        id="ppdb-wa"
                                        placeholder="6281234567890"
                                        value={form.data.committee_whatsapp}
                                        onChange={(e) =>
                                            form.setData(
                                                'committee_whatsapp',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </div>

                                <div className="space-y-2 rounded-md border p-3">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-xs font-medium">
                                            {t('PPDB Brochure PDF')}
                                        </span>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() => setPickerOpen(true)}
                                        >
                                            <FileText className="size-3.5" />
                                            {t('Select PDF')}
                                        </Button>
                                    </div>
                                    {brochureMedia && (
                                        <div className="flex items-center justify-between gap-2 text-xs">
                                            <span className="truncate">
                                                {brochureMedia.original_name}
                                            </span>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                onClick={() => {
                                                    setBrochureMedia(null);
                                                    form.setData(
                                                        'brochure_media_id',
                                                        null,
                                                    );
                                                }}
                                            >
                                                {t('Remove')}
                                            </Button>
                                        </div>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <div className="flex items-center justify-between">
                                        <Label>{t('Registration flow')}</Label>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={addStep}
                                        >
                                            <Plus className="size-3.5" />
                                            {t('Add step')}
                                        </Button>
                                    </div>
                                    {form.data.flow_steps.map((step, idx) => (
                                        <div
                                            key={idx}
                                            className="space-y-1.5 rounded-md border p-2.5"
                                        >
                                            <div className="flex items-center gap-2">
                                                <Input
                                                    aria-label={`${t('Step')} ${idx + 1}`}
                                                    placeholder={t(
                                                        'Step title',
                                                    )}
                                                    value={step.title}
                                                    onChange={(e) =>
                                                        updateStep(
                                                            idx,
                                                            'title',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <Button
                                                    type="button"
                                                    size="icon"
                                                    variant="ghost"
                                                    aria-label={t('Remove')}
                                                    onClick={() =>
                                                        removeStep(idx)
                                                    }
                                                >
                                                    <Trash2 className="size-3.5" />
                                                </Button>
                                            </div>
                                            <Input
                                                aria-label={t('Description')}
                                                placeholder={t('Description')}
                                                value={step.description}
                                                onChange={(e) =>
                                                    updateStep(
                                                        idx,
                                                        'description',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    ))}
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="ppdb-req">
                                        {t('Required documents (one per line)')}
                                    </Label>
                                    <textarea
                                        id="ppdb-req"
                                        rows={4}
                                        value={form.data.requirements_text}
                                        onChange={(e) =>
                                            form.setData(
                                                'requirements_text',
                                                e.target.value,
                                            )
                                        }
                                        className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                    />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="ppdb-schedule">
                                        {t('Schedule notes')}
                                    </Label>
                                    <textarea
                                        id="ppdb-schedule"
                                        rows={2}
                                        value={form.data.schedule_notes}
                                        onChange={(e) =>
                                            form.setData(
                                                'schedule_notes',
                                                e.target.value,
                                            )
                                        }
                                        className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                    />
                                </div>

                                <Button
                                    type="submit"
                                    className="w-full"
                                    disabled={form.processing}
                                >
                                    {form.processing && <Spinner />}
                                    {t('Save PPDB settings')}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <div className="min-w-0 space-y-4">
                        <div className="flex items-center justify-between">
                            <h2 className="font-semibold">
                                {t('Online applicants')} ({applicants.length})
                            </h2>
                        </div>

                        {applicants.length === 0 ? (
                            <Card>
                                <CardContent className="py-12 text-center">
                                    <ClipboardCheck className="mx-auto size-8 text-muted-foreground" />
                                    <p className="mt-2 text-sm text-muted-foreground">
                                        {t('No online applicants yet.')}
                                    </p>
                                </CardContent>
                            </Card>
                        ) : (
                            applicants.map((applicant) => (
                                <Card key={applicant.id}>
                                    <CardContent className="flex flex-wrap items-start justify-between gap-4">
                                        <div className="min-w-0 flex-1 space-y-1">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h3 className="font-semibold">
                                                    {applicant.student_name}
                                                </h3>
                                                <Badge variant="secondary">
                                                    {applicant.status}
                                                </Badge>
                                                {applicant.unit && (
                                                    <Badge variant="outline">
                                                        {applicant.unit.name}
                                                    </Badge>
                                                )}
                                            </div>
                                            <p className="text-xs text-muted-foreground">
                                                {t('Guardian')}:{' '}
                                                {applicant.guardian_name} | WA:{' '}
                                                {applicant.whatsapp_number}
                                                {applicant.previous_school
                                                    ? ` | ${applicant.previous_school}`
                                                    : ''}
                                            </p>
                                            {applicant.notes && (
                                                <p className="text-xs text-muted-foreground">
                                                    {applicant.notes}
                                                </p>
                                            )}
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <NativeSelect
                                                aria-label={t('Status')}
                                                value={applicant.status}
                                                onChange={(e) =>
                                                    router.patch(
                                                        updateApplicant(
                                                            applicant.id,
                                                        ).url,
                                                        {
                                                            status: e.target
                                                                .value,
                                                        },
                                                    )
                                                }
                                            >
                                                {applicantStatuses.map((st) => (
                                                    <option key={st} value={st}>
                                                        {st}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                aria-label={t('Delete')}
                                                onClick={() => {
                                                    if (
                                                        !window.confirm(
                                                            `${t('Delete')} "${applicant.student_name}"?`,
                                                        )
                                                    )
                                                        return;
                                                    router.delete(
                                                        destroyApplicant(
                                                            applicant.id,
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

                <MediaPickerDialog
                    open={pickerOpen}
                    onOpenChange={setPickerOpen}
                    allowedType="pdf"
                    canUpload
                    onSelect={(media) => {
                        setBrochureMedia(media);
                        form.setData('brochure_media_id', media.id);
                    }}
                />
            </main>
        </>
    );
}

MadrasahAdmissionsPage.layout = {
    breadcrumbs: [{ title: 'Admissions (PPDB)', href: edit() }],
};
