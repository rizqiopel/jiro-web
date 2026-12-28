import { Head, router, useForm } from '@inertiajs/react';
import { HeartHandshake, ImageIcon, Pencil, Plus, Trash2 } from 'lucide-react';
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
import { destroy, index, store, update } from '@/routes/madrasah/donations';
import type { MediaItem } from '@/types/cms';
import type {
    MadrasahBankAccount,
    MadrasahDonationProgramData,
} from '@/types/madrasah';

type Props = {
    programs: MadrasahDonationProgramData[];
};

export default function MadrasahDonationsPage({ programs }: Props) {
    const { t } = useI18n();
    const [editing, setEditing] = useState<MadrasahDonationProgramData | null>(
        null,
    );
    const [qrisMedia, setQrisMedia] = useState<MediaItem | null>(null);
    const [pickerOpen, setPickerOpen] = useState(false);

    const form = useForm({
        title: '',
        summary: '',
        description_markdown: '',
        bank_accounts: [
            { bank: '', account_number: '', account_name: '' },
        ] as MadrasahBankAccount[],
        qris_media_id: null as number | null,
        whatsapp_confirmation: '',
        is_active: true,
        sort_order: 0,
    });

    const resetForm = () => {
        setEditing(null);
        setQrisMedia(null);
        form.reset();
    };

    const startEdit = (prog: MadrasahDonationProgramData) => {
        setEditing(prog);
        setQrisMedia(prog.qris_media ?? null);
        form.setData({
            title: prog.title,
            summary: prog.summary ?? '',
            description_markdown: prog.description_markdown ?? '',
            bank_accounts:
                prog.bank_accounts && prog.bank_accounts.length > 0
                    ? prog.bank_accounts
                    : [{ bank: '', account_number: '', account_name: '' }],
            qris_media_id: prog.qris_media_id,
            whatsapp_confirmation: prog.whatsapp_confirmation ?? '',
            is_active: prog.is_active,
            sort_order: prog.sort_order,
        });
    };

    const updateBank = (
        idx: number,
        field: keyof MadrasahBankAccount,
        value: string,
    ) => {
        form.setData(
            'bank_accounts',
            form.data.bank_accounts.map((row, i) =>
                i === idx ? { ...row, [field]: value } : row,
            ),
        );
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        const payload = {
            ...form.data,
            bank_accounts: form.data.bank_accounts.filter(
                (acc) =>
                    acc.bank.trim() !== '' &&
                    acc.account_number.trim() !== '' &&
                    acc.account_name.trim() !== '',
            ),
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

    return (
        <>
            <Head title={t('Infaq, Wakaf & Donations')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('Infaq, Wakaf & Donations')}
                    description={t(
                        'Publish official foundation donation programs with verified bank accounts and QRIS images.',
                    )}
                />

                <div className="grid gap-6 lg:grid-cols-[420px_minmax(0,1fr)]">
                    <Card className="h-fit">
                        <CardContent>
                            <form onSubmit={submit} className="space-y-4">
                                <div className="flex items-center justify-between gap-2">
                                    <h2 className="font-semibold">
                                        {editing
                                            ? t('Edit donation program')
                                            : t('Add donation program')}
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
                                    <Label htmlFor="don-title">
                                        {t('Program title')}
                                    </Label>
                                    <Input
                                        id="don-title"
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
                                    <Label htmlFor="don-summary">
                                        {t('Short summary')}
                                    </Label>
                                    <textarea
                                        id="don-summary"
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

                                <div className="space-y-2">
                                    <div className="flex items-center justify-between">
                                        <Label>{t('Bank accounts')}</Label>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                form.setData('bank_accounts', [
                                                    ...form.data.bank_accounts,
                                                    {
                                                        bank: '',
                                                        account_number: '',
                                                        account_name: '',
                                                    },
                                                ])
                                            }
                                        >
                                            <Plus className="size-3.5" />
                                            {t('Add bank')}
                                        </Button>
                                    </div>
                                    {form.data.bank_accounts.map((acc, idx) => (
                                        <div
                                            key={idx}
                                            className="space-y-1.5 rounded-md border p-2.5"
                                        >
                                            <div className="grid grid-cols-2 gap-2">
                                                <Input
                                                    aria-label={t('Bank name')}
                                                    placeholder="BSI / BRI"
                                                    value={acc.bank}
                                                    onChange={(e) =>
                                                        updateBank(
                                                            idx,
                                                            'bank',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <Input
                                                    aria-label={t(
                                                        'Account number',
                                                    )}
                                                    placeholder="7123456789"
                                                    value={acc.account_number}
                                                    onChange={(e) =>
                                                        updateBank(
                                                            idx,
                                                            'account_number',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                            </div>
                                            <Input
                                                aria-label={t('Account holder')}
                                                placeholder={t(
                                                    'Account holder',
                                                )}
                                                value={acc.account_name}
                                                onChange={(e) =>
                                                    updateBank(
                                                        idx,
                                                        'account_name',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    ))}
                                </div>

                                <div className="space-y-2 rounded-md border p-3">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="text-xs font-medium">
                                            {t('QRIS image')}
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
                                    {qrisMedia && (
                                        <div className="flex items-center gap-2">
                                            <img
                                                src={
                                                    qrisMedia.thumb_url ??
                                                    qrisMedia.url
                                                }
                                                alt="QRIS"
                                                width={64}
                                                height={64}
                                                className="size-16 rounded border object-cover"
                                            />
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="ghost"
                                                onClick={() => {
                                                    setQrisMedia(null);
                                                    form.setData(
                                                        'qris_media_id',
                                                        null,
                                                    );
                                                }}
                                            >
                                                {t('Remove')}
                                            </Button>
                                        </div>
                                    )}
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="don-wa">
                                        {t('Confirmation WhatsApp')}
                                    </Label>
                                    <Input
                                        id="don-wa"
                                        placeholder="6281234567890"
                                        value={form.data.whatsapp_confirmation}
                                        onChange={(e) =>
                                            form.setData(
                                                'whatsapp_confirmation',
                                                e.target.value,
                                            )
                                        }
                                    />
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

                                <Button type="submit" className="w-full">
                                    <Plus className="size-4" />
                                    {editing
                                        ? t('Save changes')
                                        : t('Add donation program')}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <div className="min-w-0 space-y-3">
                        {programs.length === 0 ? (
                            <Card>
                                <CardContent className="py-12 text-center">
                                    <HeartHandshake className="mx-auto size-8 text-muted-foreground" />
                                    <p className="mt-2 text-sm text-muted-foreground">
                                        {t('No donation programs yet.')}
                                    </p>
                                </CardContent>
                            </Card>
                        ) : (
                            programs.map((prog) => (
                                <Card key={prog.id}>
                                    <CardContent className="flex flex-wrap items-start justify-between gap-4">
                                        <div className="min-w-0 flex-1 space-y-1.5">
                                            <div className="flex flex-wrap items-center gap-2">
                                                <h3 className="font-semibold">
                                                    {prog.title}
                                                </h3>
                                                {!prog.is_active && (
                                                    <Badge variant="outline">
                                                        {t('Hidden')}
                                                    </Badge>
                                                )}
                                            </div>
                                            {prog.summary && (
                                                <p className="text-sm text-muted-foreground">
                                                    {prog.summary}
                                                </p>
                                            )}
                                            {(prog.bank_accounts ?? []).length >
                                                0 && (
                                                <ul className="space-y-0.5 text-xs text-muted-foreground">
                                                    {(
                                                        prog.bank_accounts ?? []
                                                    ).map((acc, i) => (
                                                        <li key={i}>
                                                            {acc.bank}:{' '}
                                                            <strong>
                                                                {
                                                                    acc.account_number
                                                                }
                                                            </strong>{' '}
                                                            a.n.{' '}
                                                            {acc.account_name}
                                                        </li>
                                                    ))}
                                                </ul>
                                            )}
                                        </div>
                                        <div className="flex items-center gap-1.5">
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                onClick={() => startEdit(prog)}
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
                                                            `${t('Delete')} "${prog.title}"?`,
                                                        )
                                                    )
                                                        return;
                                                    router.delete(
                                                        destroy(prog.id).url,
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
                    allowedType="image"
                    canUpload
                    onSelect={(media) => {
                        setQrisMedia(media);
                        form.setData('qris_media_id', media.id);
                    }}
                />
            </main>
        </>
    );
}

MadrasahDonationsPage.layout = {
    breadcrumbs: [{ title: 'Infaq, Wakaf & Donations', href: index() }],
};
