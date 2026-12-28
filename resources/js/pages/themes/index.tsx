import { Head, router, useForm } from '@inertiajs/react';
import {
    Check,
    Copy,
    Download,
    Paintbrush,
    Pencil,
    Plus,
    Trash2,
    Upload,
} from 'lucide-react';
import { useState } from 'react';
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
import {
    activate,
    destroy,
    exportMethod,
    importMethod,
    index,
    store,
    update,
} from '@/routes/themes';

type ThemeTokens = {
    light_bg: string;
    light_surface: string;
    light_surface_subtle: string;
    light_ink: string;
    light_muted: string;
    light_accent: string;
    light_accent_ink: string;
    dark_bg: string;
    dark_surface: string;
    dark_surface_subtle: string;
    dark_ink: string;
    dark_muted: string;
    dark_accent: string;
    dark_accent_ink: string;
    font_heading: 'sans' | 'serif';
    font_body: 'sans' | 'serif';
    radius: 'sharp' | 'balanced' | 'soft';
    container_width: 'reading' | 'standard' | 'wide';
};

type ThemeDescriptor = {
    id: number | null;
    slug: string;
    name: string;
    description: string;
    version: string;
    author: string;
    source: 'folder' | 'custom';
    base_theme_slug: string;
    supported_presets: string[];
    default_for_presets: string[];
    has_custom_views: boolean;
    css_url: string | null;
    tokens: ThemeTokens;
    custom_css: string;
    is_active: boolean;
};

type Props = {
    themes: ThemeDescriptor[];
    folderThemes: ThemeDescriptor[];
    activeSlug: string;
    defaultTokens: ThemeTokens;
};

function relativeLuminance(hex: string): number {
    const clean = hex.replace('#', '');
    if (clean.length !== 6) return 0;
    const channels = [0, 2, 4].map((idx) => {
        const value = parseInt(clean.slice(idx, idx + 2), 16) / 255;
        return value <= 0.03928
            ? value / 12.92
            : Math.pow((value + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * channels[0] + 0.7152 * channels[1] + 0.0722 * channels[2];
}

function contrastRatio(fg: string, bg: string): number {
    const l1 = relativeLuminance(fg);
    const l2 = relativeLuminance(bg);
    const lighter = Math.max(l1, l2);
    const darker = Math.min(l1, l2);
    return (lighter + 0.05) / (darker + 0.05);
}

export default function ThemesPage({
    themes,
    folderThemes,
    defaultTokens,
}: Props) {
    const { t } = useI18n();
    const [editing, setEditing] = useState<ThemeDescriptor | null>(null);
    const [showImport, setShowImport] = useState(false);

    const form = useForm({
        name: '',
        description: '',
        base_theme_slug: folderThemes[0]?.slug ?? 'editorial',
        tokens: { ...defaultTokens } as ThemeTokens,
        custom_css: '',
        activate_now: true,
    });

    const importForm = useForm({
        theme_json: '',
    });

    const resetEditor = () => {
        setEditing(null);
        form.setData({
            name: '',
            description: '',
            base_theme_slug: folderThemes[0]?.slug ?? 'editorial',
            tokens: { ...defaultTokens },
            custom_css: '',
            activate_now: true,
        });
    };

    const duplicateTheme = (theme: ThemeDescriptor) => {
        setEditing(null);
        form.setData({
            name: `${theme.name} Custom`,
            description: theme.description,
            base_theme_slug: theme.base_theme_slug,
            tokens: { ...theme.tokens },
            custom_css: theme.custom_css ?? '',
            activate_now: true,
        });
    };

    const startEdit = (theme: ThemeDescriptor) => {
        if (theme.source !== 'custom' || theme.id === null) return;
        setEditing(theme);
        form.setData({
            name: theme.name,
            description: theme.description,
            base_theme_slug: theme.base_theme_slug,
            tokens: { ...theme.tokens },
            custom_css: theme.custom_css ?? '',
            activate_now: false,
        });
    };

    const setToken = <K extends keyof ThemeTokens>(
        key: K,
        value: ThemeTokens[K],
    ) => {
        form.setData('tokens', {
            ...form.data.tokens,
            [key]: value,
        });
    };

    const submitTheme = (event: React.FormEvent) => {
        event.preventDefault();
        if (editing && editing.id !== null) {
            router.put(update(editing.id).url, form.data, {
                onSuccess: () => resetEditor(),
            });
        } else {
            router.post(store().url, form.data, {
                onSuccess: () => resetEditor(),
            });
        }
    };

    const submitImport = (event: React.FormEvent) => {
        event.preventDefault();
        importForm.post(importMethod().url, {
            onSuccess: () => {
                importForm.reset();
                setShowImport(false);
            },
        });
    };

    const lightTextContrast = contrastRatio(
        form.data.tokens.light_ink,
        form.data.tokens.light_bg,
    );
    const lightBtnContrast = contrastRatio(
        form.data.tokens.light_accent_ink,
        form.data.tokens.light_accent,
    );
    const darkTextContrast = contrastRatio(
        form.data.tokens.dark_ink,
        form.data.tokens.dark_bg,
    );
    const darkBtnContrast = contrastRatio(
        form.data.tokens.dark_accent_ink,
        form.data.tokens.dark_accent,
    );

    const previewRadius =
        form.data.tokens.radius === 'sharp'
            ? '4px'
            : form.data.tokens.radius === 'soft'
              ? '16px'
              : '10px';
    const headingFontFamily =
        form.data.tokens.font_heading === 'serif'
            ? 'Georgia, Cambria, serif'
            : 'inherit';

    return (
        <>
            <Head title={t('Public Themes')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('Public Themes')}
                    description={t(
                        'Switch between modular folder themes or create your own custom theme with colors, typography, layout width, and portable JSON export.',
                    )}
                    actions={
                        <div className="flex flex-wrap gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => setShowImport(!showImport)}
                            >
                                <Upload className="size-4" />
                                {t('Import theme JSON')}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                asChild
                            >
                                <a href="/" target="_blank" rel="noreferrer">
                                    {t('View public site')}
                                </a>
                            </Button>
                        </div>
                    }
                />

                {showImport && (
                    <Card>
                        <CardContent>
                            <form onSubmit={submitImport} className="space-y-3">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="import-theme-json">
                                        {t(
                                            'Paste exported Jiro Web theme JSON',
                                        )}
                                    </Label>
                                    <textarea
                                        id="import-theme-json"
                                        rows={5}
                                        required
                                        value={importForm.data.theme_json}
                                        onChange={(e) =>
                                            importForm.setData(
                                                'theme_json',
                                                e.target.value,
                                            )
                                        }
                                        className="w-full rounded-md border border-input bg-background px-3 py-2 font-mono text-xs outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                    />
                                    {importForm.errors.theme_json && (
                                        <p className="text-xs text-destructive">
                                            {importForm.errors.theme_json}
                                        </p>
                                    )}
                                </div>
                                <div className="flex gap-2">
                                    <Button
                                        type="submit"
                                        size="sm"
                                        disabled={importForm.processing}
                                    >
                                        {importForm.processing && <Spinner />}
                                        {t('Import as custom theme')}
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        onClick={() => setShowImport(false)}
                                    >
                                        {t('Cancel')}
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                )}

                {/* Installed & Custom Themes Gallery */}
                <section
                    className="space-y-3"
                    aria-label={t('Available themes')}
                >
                    <h2 className="text-sm font-semibold">
                        {t('Available themes')} ({themes.length})
                    </h2>
                    <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {themes.map((theme) => (
                            <Card
                                key={theme.slug}
                                className={
                                    theme.is_active
                                        ? 'ring-2 ring-primary'
                                        : undefined
                                }
                            >
                                <CardContent className="flex h-full flex-col justify-between gap-4">
                                    <div className="space-y-3">
                                        {/* Live color swatch header */}
                                        <div
                                            className="flex items-center justify-between rounded-md border p-3"
                                            style={{
                                                backgroundColor:
                                                    theme.tokens.light_bg,
                                                color: theme.tokens.light_ink,
                                            }}
                                        >
                                            <div className="space-y-1">
                                                <div
                                                    className="h-1 w-10 rounded"
                                                    style={{
                                                        backgroundColor:
                                                            theme.tokens
                                                                .light_accent,
                                                    }}
                                                />
                                                <p
                                                    className="text-sm font-semibold"
                                                    style={{
                                                        fontFamily:
                                                            theme.tokens
                                                                .font_heading ===
                                                            'serif'
                                                                ? 'Georgia, serif'
                                                                : 'inherit',
                                                    }}
                                                >
                                                    {theme.name}
                                                </p>
                                            </div>
                                            <div className="flex gap-1.5">
                                                <span
                                                    className="size-5 rounded-full border"
                                                    title="Light Accent"
                                                    style={{
                                                        backgroundColor:
                                                            theme.tokens
                                                                .light_accent,
                                                    }}
                                                />
                                                <span
                                                    className="size-5 rounded-full border"
                                                    title="Dark Surface"
                                                    style={{
                                                        backgroundColor:
                                                            theme.tokens
                                                                .dark_bg,
                                                    }}
                                                />
                                                <span
                                                    className="size-5 rounded-full border"
                                                    title="Dark Accent"
                                                    style={{
                                                        backgroundColor:
                                                            theme.tokens
                                                                .dark_accent,
                                                    }}
                                                />
                                            </div>
                                        </div>

                                        <div className="flex flex-wrap items-center gap-1.5">
                                            {theme.is_active && (
                                                <Badge>
                                                    <Check className="mr-1 size-3" />
                                                    {t('Active')}
                                                </Badge>
                                            )}
                                            <Badge variant="secondary">
                                                {theme.source === 'folder'
                                                    ? t('Modular folder')
                                                    : t('Custom theme')}
                                            </Badge>
                                            {theme.has_custom_views && (
                                                <Badge variant="outline">
                                                    Blade layout
                                                </Badge>
                                            )}
                                        </div>

                                        {theme.description && (
                                            <p className="text-xs text-muted-foreground">
                                                {theme.description}
                                            </p>
                                        )}
                                    </div>

                                    <div className="flex flex-wrap items-center gap-1.5 border-t pt-3">
                                        {!theme.is_active && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                onClick={() =>
                                                    router.post(
                                                        activate().url,
                                                        { slug: theme.slug },
                                                    )
                                                }
                                            >
                                                {t('Activate')}
                                            </Button>
                                        )}
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            onClick={() =>
                                                duplicateTheme(theme)
                                            }
                                        >
                                            <Copy className="size-3.5" />
                                            {t('Duplicate')}
                                        </Button>
                                        {theme.source === 'custom' &&
                                            theme.id !== null && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        startEdit(theme)
                                                    }
                                                >
                                                    <Pencil className="size-3.5" />
                                                    {t('Edit')}
                                                </Button>
                                            )}
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="ghost"
                                            asChild
                                        >
                                            <a
                                                href={
                                                    exportMethod(theme.slug).url
                                                }
                                                download
                                                aria-label={`${t('Export')} ${theme.name}`}
                                            >
                                                <Download className="size-3.5" />
                                            </a>
                                        </Button>
                                        {theme.source === 'custom' &&
                                            theme.id !== null && (
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="ghost"
                                                    aria-label={t('Delete')}
                                                    onClick={() => {
                                                        if (
                                                            !window.confirm(
                                                                `${t('Delete')} "${theme.name}"?`,
                                                            )
                                                        )
                                                            return;
                                                        router.delete(
                                                            destroy(theme.id!)
                                                                .url,
                                                        );
                                                    }}
                                                >
                                                    <Trash2 className="size-3.5" />
                                                </Button>
                                            )}
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                </section>

                {/* Theme Builder & Customizer */}
                <Card>
                    <CardContent>
                        <form onSubmit={submitTheme} className="space-y-6">
                            <div className="flex flex-wrap items-center justify-between gap-2 border-b pb-4">
                                <div className="flex items-center gap-2">
                                    <Paintbrush className="size-4 text-muted-foreground" />
                                    <div>
                                        <h2 className="font-semibold">
                                            {editing
                                                ? `${t('Edit custom theme')}: ${editing.name}`
                                                : t('Create custom theme')}
                                        </h2>
                                        <p className="text-xs text-muted-foreground">
                                            {t(
                                                'Customize colors, typography, layout width, and optional CSS without editing code. For custom Blade layouts, run php artisan jiro:make-theme.',
                                            )}
                                        </p>
                                    </div>
                                </div>
                                {editing && (
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="ghost"
                                        onClick={resetEditor}
                                    >
                                        {t('Cancel')}
                                    </Button>
                                )}
                            </div>

                            <div className="grid gap-6 lg:grid-cols-[minmax(0,1.25fr)_minmax(0,1fr)]">
                                <div className="space-y-4">
                                    <div className="grid gap-3 sm:grid-cols-2">
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="theme-name">
                                                {t('Theme name')}
                                            </Label>
                                            <Input
                                                id="theme-name"
                                                required
                                                placeholder="Tema Yayasan Biru"
                                                value={form.data.name}
                                                onChange={(e) =>
                                                    form.setData(
                                                        'name',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="theme-base">
                                                {t('Base layout theme')}
                                            </Label>
                                            <NativeSelect
                                                id="theme-base"
                                                value={
                                                    form.data.base_theme_slug
                                                }
                                                onChange={(e) =>
                                                    form.setData(
                                                        'base_theme_slug',
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                {folderThemes.map((ft) => (
                                                    <option
                                                        key={ft.slug}
                                                        value={ft.slug}
                                                    >
                                                        {ft.name}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                        </div>
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="theme-desc">
                                            {t('Description')}
                                        </Label>
                                        <Input
                                            id="theme-desc"
                                            value={form.data.description}
                                            onChange={(e) =>
                                                form.setData(
                                                    'description',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>

                                    <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="tok-fh">
                                                {t('Heading font')}
                                            </Label>
                                            <NativeSelect
                                                id="tok-fh"
                                                value={
                                                    form.data.tokens
                                                        .font_heading
                                                }
                                                onChange={(e) =>
                                                    setToken(
                                                        'font_heading',
                                                        e.target.value as
                                                            | 'sans'
                                                            | 'serif',
                                                    )
                                                }
                                            >
                                                <option value="sans">
                                                    Instrument Sans
                                                </option>
                                                <option value="serif">
                                                    Georgia Serif
                                                </option>
                                            </NativeSelect>
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="tok-fb">
                                                {t('Body font')}
                                            </Label>
                                            <NativeSelect
                                                id="tok-fb"
                                                value={
                                                    form.data.tokens.font_body
                                                }
                                                onChange={(e) =>
                                                    setToken(
                                                        'font_body',
                                                        e.target.value as
                                                            | 'sans'
                                                            | 'serif',
                                                    )
                                                }
                                            >
                                                <option value="sans">
                                                    Instrument Sans
                                                </option>
                                                <option value="serif">
                                                    Georgia Serif
                                                </option>
                                            </NativeSelect>
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="tok-rad">
                                                {t('Corner radius')}
                                            </Label>
                                            <NativeSelect
                                                id="tok-rad"
                                                value={form.data.tokens.radius}
                                                onChange={(e) =>
                                                    setToken(
                                                        'radius',
                                                        e.target.value as
                                                            | 'sharp'
                                                            | 'balanced'
                                                            | 'soft',
                                                    )
                                                }
                                            >
                                                <option value="sharp">
                                                    Sharp
                                                </option>
                                                <option value="balanced">
                                                    Balanced
                                                </option>
                                                <option value="soft">
                                                    Soft
                                                </option>
                                            </NativeSelect>
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="tok-width">
                                                {t('Content width')}
                                            </Label>
                                            <NativeSelect
                                                id="tok-width"
                                                value={
                                                    form.data.tokens
                                                        .container_width
                                                }
                                                onChange={(e) =>
                                                    setToken(
                                                        'container_width',
                                                        e.target.value as
                                                            | 'reading'
                                                            | 'standard'
                                                            | 'wide',
                                                    )
                                                }
                                            >
                                                <option value="reading">
                                                    Reading (864px)
                                                </option>
                                                <option value="standard">
                                                    Standard (1152px)
                                                </option>
                                                <option value="wide">
                                                    Wide (1312px)
                                                </option>
                                            </NativeSelect>
                                        </div>
                                    </div>

                                    {/* Color Pickers: Light & Dark */}
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <fieldset className="space-y-2.5 rounded-lg border p-3">
                                            <legend className="px-1 text-xs font-semibold">
                                                {t('Light mode palette')}
                                            </legend>
                                            {(
                                                [
                                                    ['light_bg', 'Background'],
                                                    [
                                                        'light_surface',
                                                        'Card surface',
                                                    ],
                                                    [
                                                        'light_ink',
                                                        'Primary text',
                                                    ],
                                                    [
                                                        'light_muted',
                                                        'Muted text',
                                                    ],
                                                    [
                                                        'light_accent',
                                                        'Accent color',
                                                    ],
                                                    [
                                                        'light_accent_ink',
                                                        'Accent button text',
                                                    ],
                                                ] as const
                                            ).map(([key, lbl]) => (
                                                <label
                                                    key={key}
                                                    className="flex items-center justify-between gap-2 text-xs"
                                                >
                                                    <span>{lbl}</span>
                                                    <span className="flex items-center gap-1.5">
                                                        <input
                                                            type="color"
                                                            aria-label={`Light ${lbl}`}
                                                            value={
                                                                form.data
                                                                    .tokens[key]
                                                            }
                                                            onChange={(e) =>
                                                                setToken(
                                                                    key,
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            className="h-7 w-10 cursor-pointer rounded border"
                                                        />
                                                        <span className="w-16 font-mono text-[11px] text-muted-foreground">
                                                            {
                                                                form.data
                                                                    .tokens[key]
                                                            }
                                                        </span>
                                                    </span>
                                                </label>
                                            ))}
                                            <p className="pt-1 text-[11px] text-muted-foreground">
                                                WCAG AA: Text{' '}
                                                <strong>
                                                    {lightTextContrast.toFixed(
                                                        1,
                                                    )}
                                                    :1
                                                </strong>{' '}
                                                | Button{' '}
                                                <strong>
                                                    {lightBtnContrast.toFixed(
                                                        1,
                                                    )}
                                                    :1
                                                </strong>
                                            </p>
                                        </fieldset>

                                        <fieldset className="space-y-2.5 rounded-lg border p-3">
                                            <legend className="px-1 text-xs font-semibold">
                                                {t('Dark mode palette')}
                                            </legend>
                                            {(
                                                [
                                                    ['dark_bg', 'Background'],
                                                    [
                                                        'dark_surface',
                                                        'Card surface',
                                                    ],
                                                    [
                                                        'dark_ink',
                                                        'Primary text',
                                                    ],
                                                    [
                                                        'dark_muted',
                                                        'Muted text',
                                                    ],
                                                    [
                                                        'dark_accent',
                                                        'Accent color',
                                                    ],
                                                    [
                                                        'dark_accent_ink',
                                                        'Accent button text',
                                                    ],
                                                ] as const
                                            ).map(([key, lbl]) => (
                                                <label
                                                    key={key}
                                                    className="flex items-center justify-between gap-2 text-xs"
                                                >
                                                    <span>{lbl}</span>
                                                    <span className="flex items-center gap-1.5">
                                                        <input
                                                            type="color"
                                                            aria-label={`Dark ${lbl}`}
                                                            value={
                                                                form.data
                                                                    .tokens[key]
                                                            }
                                                            onChange={(e) =>
                                                                setToken(
                                                                    key,
                                                                    e.target
                                                                        .value,
                                                                )
                                                            }
                                                            className="h-7 w-10 cursor-pointer rounded border"
                                                        />
                                                        <span className="w-16 font-mono text-[11px] text-muted-foreground">
                                                            {
                                                                form.data
                                                                    .tokens[key]
                                                            }
                                                        </span>
                                                    </span>
                                                </label>
                                            ))}
                                            <p className="pt-1 text-[11px] text-muted-foreground">
                                                WCAG AA: Text{' '}
                                                <strong>
                                                    {darkTextContrast.toFixed(
                                                        1,
                                                    )}
                                                    :1
                                                </strong>{' '}
                                                | Button{' '}
                                                <strong>
                                                    {darkBtnContrast.toFixed(1)}
                                                    :1
                                                </strong>
                                            </p>
                                        </fieldset>
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="theme-css">
                                            {t('Custom CSS (optional)')}
                                        </Label>
                                        <textarea
                                            id="theme-css"
                                            rows={4}
                                            placeholder=".pub-masthead { border-top-width: 3px; }"
                                            value={form.data.custom_css}
                                            onChange={(e) =>
                                                form.setData(
                                                    'custom_css',
                                                    e.target.value,
                                                )
                                            }
                                            className="w-full rounded-md border border-input bg-background px-3 py-2 font-mono text-xs outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                        />
                                    </div>

                                    {!editing && (
                                        <label className="flex items-center gap-2 text-sm">
                                            <Checkbox
                                                checked={form.data.activate_now}
                                                onCheckedChange={(c) =>
                                                    form.setData(
                                                        'activate_now',
                                                        c === true,
                                                    )
                                                }
                                            />
                                            <span>
                                                {t(
                                                    'Activate this theme immediately after saving',
                                                )}
                                            </span>
                                        </label>
                                    )}

                                    <Button type="submit">
                                        <Plus className="size-4" />
                                        {editing
                                            ? t('Save theme changes')
                                            : t('Save custom theme')}
                                    </Button>
                                </div>

                                {/* Live Preview Column */}
                                <div className="space-y-4">
                                    <p className="text-xs font-semibold text-muted-foreground">
                                        {t('Live preview (Light & Dark)')}
                                    </p>

                                    <div
                                        className="space-y-3 border p-4"
                                        style={{
                                            backgroundColor:
                                                form.data.tokens.light_bg,
                                            color: form.data.tokens.light_ink,
                                            borderRadius: previewRadius,
                                        }}
                                    >
                                        <div
                                            className="border-t-2 pt-3"
                                            style={{
                                                borderColor:
                                                    form.data.tokens.light_ink,
                                            }}
                                        >
                                            <p
                                                className="text-base font-semibold"
                                                style={{
                                                    fontFamily:
                                                        headingFontFamily,
                                                }}
                                            >
                                                {form.data.name ||
                                                    'Judul Publikasi'}
                                            </p>
                                            <p
                                                className="mt-1 text-xs"
                                                style={{
                                                    color: form.data.tokens
                                                        .light_muted,
                                                }}
                                            >
                                                Contoh tampilan teks pembuka dan
                                                kartu artikel pada mode terang.
                                            </p>
                                        </div>
                                        <div
                                            className="border p-3"
                                            style={{
                                                backgroundColor:
                                                    form.data.tokens
                                                        .light_surface,
                                                borderRadius: previewRadius,
                                            }}
                                        >
                                            <span
                                                className="inline-block px-3 py-1.5 text-xs font-semibold"
                                                style={{
                                                    backgroundColor:
                                                        form.data.tokens
                                                            .light_accent,
                                                    color: form.data.tokens
                                                        .light_accent_ink,
                                                    borderRadius: previewRadius,
                                                }}
                                            >
                                                Tombol Aksi Utama
                                            </span>
                                        </div>
                                    </div>

                                    <div
                                        className="space-y-3 border p-4"
                                        style={{
                                            backgroundColor:
                                                form.data.tokens.dark_bg,
                                            color: form.data.tokens.dark_ink,
                                            borderRadius: previewRadius,
                                        }}
                                    >
                                        <div
                                            className="border-t-2 pt-3"
                                            style={{
                                                borderColor:
                                                    form.data.tokens.dark_ink,
                                            }}
                                        >
                                            <p
                                                className="text-base font-semibold"
                                                style={{
                                                    fontFamily:
                                                        headingFontFamily,
                                                }}
                                            >
                                                {form.data.name ||
                                                    'Judul Publikasi'}
                                            </p>
                                            <p
                                                className="mt-1 text-xs"
                                                style={{
                                                    color: form.data.tokens
                                                        .dark_muted,
                                                }}
                                            >
                                                Contoh tampilan teks pembuka dan
                                                kartu artikel pada mode gelap.
                                            </p>
                                        </div>
                                        <div
                                            className="border p-3"
                                            style={{
                                                backgroundColor:
                                                    form.data.tokens
                                                        .dark_surface,
                                                borderRadius: previewRadius,
                                            }}
                                        >
                                            <span
                                                className="inline-block px-3 py-1.5 text-xs font-semibold"
                                                style={{
                                                    backgroundColor:
                                                        form.data.tokens
                                                            .dark_accent,
                                                    color: form.data.tokens
                                                        .dark_accent_ink,
                                                    borderRadius: previewRadius,
                                                }}
                                            >
                                                Tombol Aksi Utama
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </main>
        </>
    );
}

ThemesPage.layout = {
    breadcrumbs: [{ title: 'Public Themes', href: index() }],
};
