import { Head, useForm, usePage } from '@inertiajs/react';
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
import { useI18n } from '@/lib/i18n';
import { edit, update } from '@/routes/site-settings';

type Props = {
    publicSettings: Record<string, string | null>;
    credentialStatus: Record<string, boolean>;
    revision: number;
};

const CREDENTIAL_FIELDS: { key: string; label: string }[] = [
    { key: 'pexels_api_key', label: 'Pexels API Key' },
    { key: 'unsplash_access_key', label: 'Unsplash Access Key' },
    { key: 'pixabay_api_key', label: 'Pixabay API Key' },
    { key: 'gemini_api_key', label: 'Google Gemini API Key' },
    { key: 'openai_api_key', label: 'OpenAI API Key' },
    { key: 'anthropic_api_key', label: 'Anthropic Claude API Key' },
    { key: 'indexnow_key', label: 'IndexNow Key' },
    { key: 'bing_api_key', label: 'Bing Webmaster API Key' },
];

export default function SiteSettingsPage({
    publicSettings,
    credentialStatus,
    revision,
}: Props) {
    const { t } = useI18n();
    const { preset } = usePage().props;
    const isMadrasahPreset = preset?.key === 'madrasah';

    const form = useForm({
        revision,
        site_description: publicSettings.site_description ?? '',
        whatsapp_number: publicSettings.whatsapp_number ?? '',
        public_email: publicSettings.public_email ?? '',
        address: publicSettings.address ?? '',
        maps_embed_url: publicSettings.maps_embed_url ?? '',
        social_instagram: publicSettings.social_instagram ?? '',
        social_youtube: publicSettings.social_youtube ?? '',
        social_facebook: publicSettings.social_facebook ?? '',
        social_tiktok: publicSettings.social_tiktok ?? '',
        social_x: publicSettings.social_x ?? '',
        social_linkedin: publicSettings.social_linkedin ?? '',
        footer_notice: publicSettings.footer_notice ?? '',
        madrasah_scope: publicSettings.madrasah_scope ?? 'yayasan',
        gsc_verification_code: publicSettings.gsc_verification_code ?? '',
        bing_verification_code: publicSettings.bing_verification_code ?? '',
        credentials: {
            pexels_api_key: '',
            unsplash_access_key: '',
            pixabay_api_key: '',
            gemini_api_key: '',
            openai_api_key: '',
            anthropic_api_key: '',
            indexnow_key: '',
            bing_api_key: '',
        } as Record<string, string>,
        clear_credentials: [] as string[],
    });

    const toggleClear = (key: string) => {
        const current = form.data.clear_credentials;
        form.setData(
            'clear_credentials',
            current.includes(key)
                ? current.filter((item) => item !== key)
                : [...current, key],
        );
    };

    return (
        <>
            <Head title={t('Public Site Settings')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('Public Site Settings')}
                    description={t(
                        'Configure public contact information, social profiles, search verification codes, and encrypted integration keys.',
                    )}
                />

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.put(update().url, { preserveScroll: true });
                    }}
                    className="max-w-4xl space-y-6"
                >
                    <InputError message={form.errors.revision} />

                    <Card>
                        <CardContent className="space-y-4">
                            <h2 className="font-semibold">
                                {t('Public Contact & Profile')}
                            </h2>

                            <div className="grid gap-2">
                                <Label htmlFor="site_description">
                                    {t('Site description')}
                                </Label>
                                <textarea
                                    id="site_description"
                                    rows={3}
                                    maxLength={400}
                                    value={form.data.site_description}
                                    onChange={(e) =>
                                        form.setData(
                                            'site_description',
                                            e.target.value,
                                        )
                                    }
                                    className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                />
                                <InputError
                                    message={form.errors.site_description}
                                />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="whatsapp_number">
                                        {t('WhatsApp number')}
                                    </Label>
                                    <Input
                                        id="whatsapp_number"
                                        placeholder="6281234567890"
                                        value={form.data.whatsapp_number}
                                        onChange={(e) =>
                                            form.setData(
                                                'whatsapp_number',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={form.errors.whatsapp_number}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="public_email">
                                        {t('Public email')}
                                    </Label>
                                    <Input
                                        id="public_email"
                                        type="email"
                                        placeholder="info@example.org"
                                        value={form.data.public_email}
                                        onChange={(e) =>
                                            form.setData(
                                                'public_email',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={form.errors.public_email}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="address">{t('Address')}</Label>
                                <textarea
                                    id="address"
                                    rows={2}
                                    maxLength={500}
                                    value={form.data.address}
                                    onChange={(e) =>
                                        form.setData('address', e.target.value)
                                    }
                                    className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                />
                                <InputError message={form.errors.address} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="maps_embed_url">
                                    Google Maps Embed URL
                                </Label>
                                <Input
                                    id="maps_embed_url"
                                    type="url"
                                    placeholder="https://www.google.com/maps/embed?pb=..."
                                    value={form.data.maps_embed_url}
                                    onChange={(e) =>
                                        form.setData(
                                            'maps_embed_url',
                                            e.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={form.errors.maps_embed_url}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="footer_notice">
                                    {t('Footer copyright or notice')}
                                </Label>
                                <Input
                                    id="footer_notice"
                                    maxLength={300}
                                    value={form.data.footer_notice}
                                    onChange={(e) =>
                                        form.setData(
                                            'footer_notice',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>

                            {isMadrasahPreset && (
                                <div className="grid gap-2 rounded-lg border p-3.5">
                                    <Label htmlFor="madrasah_scope">
                                        {t('Institution scope')}
                                    </Label>
                                    <NativeSelect
                                        id="madrasah_scope"
                                        value={form.data.madrasah_scope}
                                        onChange={(e) =>
                                            form.setData(
                                                'madrasah_scope',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="yayasan">
                                            {t(
                                                'Multi-unit foundation (Yayasan: RA/MI/MTs/MA)',
                                            )}
                                        </option>
                                        <option value="single">
                                            {t(
                                                'Single madrasah (1 school only)',
                                            )}
                                        </option>
                                    </NativeSelect>
                                    <p className="text-xs text-muted-foreground">
                                        {t(
                                            'Single madrasah mode adapts public navigation, mobile bottom bar, homepage quick links, and the PPDB form for one standalone school.',
                                        )}
                                    </p>
                                    <InputError
                                        message={form.errors.madrasah_scope}
                                    />
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent className="space-y-4">
                            <h2 className="font-semibold">
                                {t('Social Profiles')}
                            </h2>
                            <div className="grid gap-4 sm:grid-cols-2">
                                {(
                                    [
                                        ['social_instagram', 'Instagram URL'],
                                        ['social_youtube', 'YouTube URL'],
                                        ['social_facebook', 'Facebook URL'],
                                        ['social_tiktok', 'TikTok URL'],
                                        ['social_x', 'X / Twitter URL'],
                                        ['social_linkedin', 'LinkedIn URL'],
                                    ] as const
                                ).map(([field, label]) => (
                                    <div key={field} className="grid gap-1.5">
                                        <Label htmlFor={field}>{label}</Label>
                                        <Input
                                            id={field}
                                            type="url"
                                            placeholder="https://..."
                                            value={form.data[field]}
                                            onChange={(e) =>
                                                form.setData(
                                                    field,
                                                    e.target.value,
                                                )
                                            }
                                        />
                                        <InputError
                                            message={form.errors[field]}
                                        />
                                    </div>
                                ))}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent className="space-y-4">
                            <div>
                                <h2 className="font-semibold">
                                    {t(
                                        'Encrypted API Keys (Stock Photos, AI Studio, Indexing)',
                                    )}
                                </h2>
                                <p className="text-xs text-muted-foreground">
                                    {t(
                                        'Stored encrypted in the database. Leave blank to keep existing keys.',
                                    )}
                                </p>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                {CREDENTIAL_FIELDS.map(({ key, label }) => {
                                    const active = Boolean(
                                        credentialStatus[key],
                                    );
                                    return (
                                        <div
                                            key={key}
                                            className="space-y-2 rounded-lg border p-3"
                                        >
                                            <div className="flex items-center justify-between gap-2">
                                                <Label htmlFor={`cred-${key}`}>
                                                    {label}
                                                </Label>
                                                <Badge
                                                    variant={
                                                        active
                                                            ? 'success'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {t(
                                                        active
                                                            ? 'Configured'
                                                            : 'Not set',
                                                    )}
                                                </Badge>
                                            </div>
                                            <Input
                                                id={`cred-${key}`}
                                                type="password"
                                                autoComplete="new-password"
                                                placeholder={
                                                    active
                                                        ? '••••••••••••'
                                                        : t('Enter API key')
                                                }
                                                value={
                                                    form.data.credentials[
                                                        key
                                                    ] ?? ''
                                                }
                                                onChange={(e) =>
                                                    form.setData(
                                                        'credentials',
                                                        {
                                                            ...form.data
                                                                .credentials,
                                                            [key]: e.target
                                                                .value,
                                                        },
                                                    )
                                                }
                                            />
                                            {active && (
                                                <label className="flex items-center gap-2 text-xs text-muted-foreground">
                                                    <Checkbox
                                                        checked={form.data.clear_credentials.includes(
                                                            key,
                                                        )}
                                                        onCheckedChange={() =>
                                                            toggleClear(key)
                                                        }
                                                    />
                                                    <span>
                                                        {t(
                                                            'Remove stored key on save',
                                                        )}
                                                    </span>
                                                </label>
                                            )}
                                        </div>
                                    );
                                })}
                            </div>
                        </CardContent>
                    </Card>

                    <Button type="submit" disabled={form.processing}>
                        {form.processing && <Spinner />}
                        {t('Save changes')}
                    </Button>
                </form>
            </main>
        </>
    );
}

SiteSettingsPage.layout = {
    breadcrumbs: [{ title: 'Public Site Settings', href: edit() }],
};
