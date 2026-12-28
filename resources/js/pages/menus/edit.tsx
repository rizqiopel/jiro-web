import { Head, useForm } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { useI18n } from '@/lib/i18n';
import { edit, update } from '@/routes/menus';
import type { MenuChildItem, MenuRootItem } from '@/types/cms';

type EntryOption = {
    id: number;
    type: 'post' | 'page';
    title: string;
    slug: string;
    status: string;
};

type Props = {
    menus: {
        header: { id: number; location: string; items: MenuRootItem[] };
        footer: { id: number; location: string; items: MenuRootItem[] };
    };
    entries: EntryOption[];
};

export default function MenusEdit({ menus, entries }: Props) {
    const { t } = useI18n();
    const [activeTab, setActiveTab] = useState<'header' | 'footer'>('header');

    const headerForm = useForm<{ items: MenuRootItem[] }>({
        items: menus.header.items,
    });
    const footerForm = useForm<{ items: MenuRootItem[] }>({
        items: menus.footer.items,
    });

    const form = activeTab === 'header' ? headerForm : footerForm;

    const addItem = () => {
        form.setData('items', [
            ...form.data.items,
            {
                label: '',
                type: 'internal',
                url: '/',
                entry_id: null,
                open_in_new_tab: false,
                is_active: true,
                children: [],
            },
        ]);
    };

    const moveItem = (idx: number, delta: -1 | 1) => {
        const target = idx + delta;
        if (target < 0 || target >= form.data.items.length) return;
        const copy = [...form.data.items];
        const [moved] = copy.splice(idx, 1);
        copy.splice(target, 0, moved);
        form.setData('items', copy);
    };

    const updateRoot = (idx: number, patch: Partial<MenuRootItem>) => {
        const copy = [...form.data.items];
        copy[idx] = { ...copy[idx], ...patch };
        form.setData('items', copy);
    };

    const addChild = (parentIdx: number) => {
        const parent = form.data.items[parentIdx];
        updateRoot(parentIdx, {
            children: [
                ...parent.children,
                {
                    label: '',
                    type: 'internal',
                    url: '/',
                    entry_id: null,
                    open_in_new_tab: false,
                    is_active: true,
                },
            ],
        });
    };

    const updateChild = (
        parentIdx: number,
        childIdx: number,
        patch: Partial<MenuChildItem>,
    ) => {
        const parent = form.data.items[parentIdx];
        const children = [...parent.children];
        children[childIdx] = { ...children[childIdx], ...patch };
        updateRoot(parentIdx, { children });
    };

    return (
        <>
            <Head title={t('Menus')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('Menus')}
                    description={t(
                        'Configure Header and Footer public navigation items, sub-menus, and page links.',
                    )}
                />

                <div className="flex flex-wrap gap-2 border-b pb-3">
                    <Button
                        type="button"
                        variant={activeTab === 'header' ? 'default' : 'outline'}
                        onClick={() => setActiveTab('header')}
                    >
                        {t('Header Navigation')}
                    </Button>
                    <Button
                        type="button"
                        variant={activeTab === 'footer' ? 'default' : 'outline'}
                        onClick={() => setActiveTab('footer')}
                    >
                        {t('Footer Navigation')}
                    </Button>
                </div>

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.put(update(activeTab).url, {
                            preserveScroll: true,
                        });
                    }}
                    className="max-w-4xl space-y-4"
                >
                    {form.data.items.length === 0 ? (
                        <Card>
                            <CardContent className="py-8 text-center text-sm text-muted-foreground">
                                <p>
                                    {t(
                                        'No custom menu items configured yet. Default navigation links (Home and Articles) are used automatically.',
                                    )}
                                </p>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    className="mt-3"
                                    onClick={addItem}
                                >
                                    <Plus className="size-4" />
                                    {t('Add menu item')}
                                </Button>
                            </CardContent>
                        </Card>
                    ) : (
                        <div className="space-y-4">
                            {form.data.items.map((item, idx) => (
                                <Card key={idx}>
                                    <CardContent className="space-y-4">
                                        <div className="grid gap-3 sm:grid-cols-[1fr_160px_1fr_auto]">
                                            <div className="grid gap-1.5">
                                                <Label>{t('Label')}</Label>
                                                <Input
                                                    required
                                                    maxLength={100}
                                                    placeholder={t(
                                                        'Menu label',
                                                    )}
                                                    value={item.label}
                                                    onChange={(e) =>
                                                        updateRoot(idx, {
                                                            label: e.target
                                                                .value,
                                                        })
                                                    }
                                                />
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label>{t('Link type')}</Label>
                                                <NativeSelect
                                                    value={item.type}
                                                    onChange={(e) =>
                                                        updateRoot(idx, {
                                                            type: e.target
                                                                .value as MenuRootItem['type'],
                                                        })
                                                    }
                                                >
                                                    <option value="internal">
                                                        {t('Internal path')}
                                                    </option>
                                                    <option value="entry">
                                                        {t('Page or Post')}
                                                    </option>
                                                    <option value="external">
                                                        {t('External URL')}
                                                    </option>
                                                </NativeSelect>
                                            </div>
                                            <div className="grid gap-1.5">
                                                <Label>
                                                    {item.type === 'entry'
                                                        ? t('Target entry')
                                                        : 'URL'}
                                                </Label>
                                                {item.type === 'entry' ? (
                                                    <NativeSelect
                                                        value={
                                                            item.entry_id
                                                                ? String(
                                                                      item.entry_id,
                                                                  )
                                                                : ''
                                                        }
                                                        onChange={(e) =>
                                                            updateRoot(idx, {
                                                                entry_id: e
                                                                    .target
                                                                    .value
                                                                    ? Number(
                                                                          e
                                                                              .target
                                                                              .value,
                                                                      )
                                                                    : null,
                                                            })
                                                        }
                                                    >
                                                        <option value="">
                                                            {t(
                                                                'Select page or post',
                                                            )}
                                                        </option>
                                                        {entries.map(
                                                            (entry) => (
                                                                <option
                                                                    key={
                                                                        entry.id
                                                                    }
                                                                    value={
                                                                        entry.id
                                                                    }
                                                                >
                                                                    [
                                                                    {entry.type}
                                                                    ]{' '}
                                                                    {
                                                                        entry.title
                                                                    }
                                                                </option>
                                                            ),
                                                        )}
                                                    </NativeSelect>
                                                ) : (
                                                    <Input
                                                        value={item.url}
                                                        placeholder={
                                                            item.type ===
                                                            'internal'
                                                                ? '/blog'
                                                                : 'https://...'
                                                        }
                                                        onChange={(e) =>
                                                            updateRoot(idx, {
                                                                url: e.target
                                                                    .value,
                                                            })
                                                        }
                                                    />
                                                )}
                                            </div>
                                            <div className="flex items-end gap-1">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={t('Move up')}
                                                    disabled={idx === 0}
                                                    onClick={() =>
                                                        moveItem(idx, -1)
                                                    }
                                                >
                                                    <ArrowUp className="size-4" />
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={t('Move down')}
                                                    disabled={
                                                        idx ===
                                                        form.data.items.length -
                                                            1
                                                    }
                                                    onClick={() =>
                                                        moveItem(idx, 1)
                                                    }
                                                >
                                                    <ArrowDown className="size-4" />
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label={t('Delete')}
                                                    onClick={() =>
                                                        form.setData(
                                                            'items',
                                                            form.data.items.filter(
                                                                (_, i) =>
                                                                    i !== idx,
                                                            ),
                                                        )
                                                    }
                                                >
                                                    <Trash2 className="size-4 text-destructive-text" />
                                                </Button>
                                            </div>
                                        </div>

                                        <div className="flex flex-wrap items-center justify-between gap-3 text-sm">
                                            <div className="flex flex-wrap gap-4">
                                                <label className="flex items-center gap-2">
                                                    <Checkbox
                                                        checked={item.is_active}
                                                        onCheckedChange={(c) =>
                                                            updateRoot(idx, {
                                                                is_active:
                                                                    c === true,
                                                            })
                                                        }
                                                    />
                                                    <span>{t('Active')}</span>
                                                </label>
                                                <label className="flex items-center gap-2">
                                                    <Checkbox
                                                        checked={
                                                            item.open_in_new_tab
                                                        }
                                                        onCheckedChange={(c) =>
                                                            updateRoot(idx, {
                                                                open_in_new_tab:
                                                                    c === true,
                                                            })
                                                        }
                                                    />
                                                    <span>
                                                        {t('Open in new tab')}
                                                    </span>
                                                </label>
                                            </div>

                                            {activeTab === 'header' && (
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        addChild(idx)
                                                    }
                                                >
                                                    <Plus className="size-3.5" />
                                                    {t('Add sub-menu')}
                                                </Button>
                                            )}
                                        </div>

                                        {activeTab === 'header' &&
                                            item.children.length > 0 && (
                                                <div className="space-y-2 border-s-2 ps-4">
                                                    {item.children.map(
                                                        (child, cIdx) => (
                                                            <div
                                                                key={cIdx}
                                                                className="grid gap-2 sm:grid-cols-[1fr_140px_1fr_auto]"
                                                            >
                                                                <Input
                                                                    required
                                                                    placeholder={t(
                                                                        'Sub-menu label',
                                                                    )}
                                                                    value={
                                                                        child.label
                                                                    }
                                                                    onChange={(
                                                                        e,
                                                                    ) =>
                                                                        updateChild(
                                                                            idx,
                                                                            cIdx,
                                                                            {
                                                                                label: e
                                                                                    .target
                                                                                    .value,
                                                                            },
                                                                        )
                                                                    }
                                                                />
                                                                <NativeSelect
                                                                    value={
                                                                        child.type
                                                                    }
                                                                    onChange={(
                                                                        e,
                                                                    ) =>
                                                                        updateChild(
                                                                            idx,
                                                                            cIdx,
                                                                            {
                                                                                type: e
                                                                                    .target
                                                                                    .value as MenuChildItem['type'],
                                                                            },
                                                                        )
                                                                    }
                                                                >
                                                                    <option value="internal">
                                                                        {t(
                                                                            'Internal path',
                                                                        )}
                                                                    </option>
                                                                    <option value="entry">
                                                                        {t(
                                                                            'Page or Post',
                                                                        )}
                                                                    </option>
                                                                    <option value="external">
                                                                        {t(
                                                                            'External URL',
                                                                        )}
                                                                    </option>
                                                                </NativeSelect>
                                                                {child.type ===
                                                                'entry' ? (
                                                                    <NativeSelect
                                                                        value={
                                                                            child.entry_id
                                                                                ? String(
                                                                                      child.entry_id,
                                                                                  )
                                                                                : ''
                                                                        }
                                                                        onChange={(
                                                                            e,
                                                                        ) =>
                                                                            updateChild(
                                                                                idx,
                                                                                cIdx,
                                                                                {
                                                                                    entry_id:
                                                                                        e
                                                                                            .target
                                                                                            .value
                                                                                            ? Number(
                                                                                                  e
                                                                                                      .target
                                                                                                      .value,
                                                                                              )
                                                                                            : null,
                                                                                },
                                                                            )
                                                                        }
                                                                    >
                                                                        <option value="">
                                                                            {t(
                                                                                'Select page or post',
                                                                            )}
                                                                        </option>
                                                                        {entries.map(
                                                                            (
                                                                                entry,
                                                                            ) => (
                                                                                <option
                                                                                    key={
                                                                                        entry.id
                                                                                    }
                                                                                    value={
                                                                                        entry.id
                                                                                    }
                                                                                >
                                                                                    [
                                                                                    {
                                                                                        entry.type
                                                                                    }
                                                                                    ]{' '}
                                                                                    {
                                                                                        entry.title
                                                                                    }
                                                                                </option>
                                                                            ),
                                                                        )}
                                                                    </NativeSelect>
                                                                ) : (
                                                                    <Input
                                                                        value={
                                                                            child.url
                                                                        }
                                                                        placeholder="/kontak"
                                                                        onChange={(
                                                                            e,
                                                                        ) =>
                                                                            updateChild(
                                                                                idx,
                                                                                cIdx,
                                                                                {
                                                                                    url: e
                                                                                        .target
                                                                                        .value,
                                                                                },
                                                                            )
                                                                        }
                                                                    />
                                                                )}
                                                                <Button
                                                                    type="button"
                                                                    variant="ghost"
                                                                    size="icon"
                                                                    aria-label={t(
                                                                        'Delete',
                                                                    )}
                                                                    onClick={() =>
                                                                        updateRoot(
                                                                            idx,
                                                                            {
                                                                                children:
                                                                                    item.children.filter(
                                                                                        (
                                                                                            _,
                                                                                            i,
                                                                                        ) =>
                                                                                            i !==
                                                                                            cIdx,
                                                                                    ),
                                                                            },
                                                                        )
                                                                    }
                                                                >
                                                                    <Trash2 className="size-4 text-destructive-text" />
                                                                </Button>
                                                            </div>
                                                        ),
                                                    )}
                                                </div>
                                            )}
                                    </CardContent>
                                </Card>
                            ))}
                        </div>
                    )}

                    <div className="flex flex-wrap gap-3">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={addItem}
                        >
                            <Plus className="size-4" />
                            {t('Add menu item')}
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            {form.processing && <Spinner />}
                            {t('Save menu')}
                        </Button>
                    </div>
                </form>
            </main>
        </>
    );
}

MenusEdit.layout = { breadcrumbs: [{ title: 'Menus', href: edit() }] };
