import { Head, router, useForm } from '@inertiajs/react';
import { Plus, Search, Tags, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { DataTable, type TableColumn } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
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
import { destroy, index, store, update } from '@/routes/taxonomies';
import type { Paginated, TaxonomyItem } from '@/types/cms';

type Props = {
    taxonomies: Paginated<TaxonomyItem>;
    filters: { type: 'category' | 'tag'; search: string };
    parentOptions: { id: number; name: string; parent_id: number | null }[];
    can: { manage: boolean };
};

export default function TaxonomiesIndex({
    taxonomies,
    filters,
    parentOptions,
    can,
}: Props) {
    const { t } = useI18n();
    const [search, setSearch] = useState(filters.search);
    const [pending, setPending] = useState(false);
    const [modalOpen, setModalOpen] = useState(false);
    const [editing, setEditing] = useState<TaxonomyItem | null>(null);
    const [deleting, setDeleting] = useState<TaxonomyItem | null>(null);

    const form = useForm({
        type: filters.type,
        name: '',
        slug: '',
        description: '',
        parent_id: '',
        meta_title: '',
        meta_description: '',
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

    const openCreate = () => {
        setEditing(null);
        form.setData({
            type: filters.type,
            name: '',
            slug: '',
            description: '',
            parent_id: '',
            meta_title: '',
            meta_description: '',
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const openEdit = (item: TaxonomyItem) => {
        setEditing(item);
        form.setData({
            type: item.type,
            name: item.name,
            slug: item.slug,
            description: item.description ?? '',
            parent_id: item.parent_id ? String(item.parent_id) : '',
            meta_title: item.meta_title ?? '',
            meta_description: item.meta_description ?? '',
        });
        form.clearErrors();
        setModalOpen(true);
    };

    const columns: TableColumn<TaxonomyItem>[] = [
        {
            key: 'name',
            header: t('Name'),
            cell: (item) => (
                <div>
                    <p className="font-medium">{item.name}</p>
                    {item.parent && (
                        <p className="text-xs text-muted-foreground">
                            {t('Parent')}: {item.parent.name}
                        </p>
                    )}
                </div>
            ),
        },
        {
            key: 'slug',
            header: t('URL Slug'),
            cell: (item) => (
                <code className="rounded bg-muted px-1.5 py-0.5 text-xs">
                    /{item.type === 'category' ? 'kategori' : 'tag'}/{item.slug}
                </code>
            ),
        },
        {
            key: 'entries_count',
            header: t('Posts'),
            cell: (item) => item.entries_count ?? 0,
        },
        {
            key: 'actions',
            header: t('Actions'),
            cell: (item) =>
                can.manage ? (
                    <div className="flex gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() => openEdit(item)}
                        >
                            {t('Edit')}
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label={`${t('Delete')}: ${item.name}`}
                            onClick={() => setDeleting(item)}
                        >
                            <Trash2 className="size-4 text-destructive-text" />
                        </Button>
                    </div>
                ) : null,
        },
    ];

    return (
        <>
            <Head title={t('Categories & Tags')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('Categories & Tags')}
                    description={t(
                        'Organize articles into topic hierarchies and tags with dedicated SEO archive pages.',
                    )}
                    actions={
                        can.manage && (
                            <Button type="button" onClick={openCreate}>
                                <Plus className="size-4" />
                                {filters.type === 'category'
                                    ? t('Add category')
                                    : t('Add tag')}
                            </Button>
                        )
                    }
                />

                <div className="flex flex-wrap items-center gap-2 border-b pb-3">
                    <Button
                        type="button"
                        variant={
                            filters.type === 'category' ? 'default' : 'outline'
                        }
                        onClick={() =>
                            visit(index({ query: { type: 'category' } }).url)
                        }
                    >
                        {t('Categories')}
                    </Button>
                    <Button
                        type="button"
                        variant={filters.type === 'tag' ? 'default' : 'outline'}
                        onClick={() =>
                            visit(index({ query: { type: 'tag' } }).url)
                        }
                    >
                        {t('Tags')}
                    </Button>
                </div>

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        visit(
                            index({
                                query: {
                                    type: filters.type,
                                    search,
                                    page: 1,
                                },
                            }).url,
                        );
                    }}
                    className="flex flex-wrap gap-2"
                >
                    <Input
                        aria-label={t('Search')}
                        placeholder={t('Search')}
                        className="max-w-sm"
                        value={search}
                        onChange={(e) => setSearch(e.target.value)}
                    />
                    <Button type="submit" variant="outline" disabled={pending}>
                        <Search className="size-4" />
                        {t('Search')}
                    </Button>
                </form>

                <DataTable
                    rows={taxonomies}
                    columns={columns}
                    pending={pending}
                    caption={t('Categories & Tags')}
                    onNavigate={visit}
                    empty={
                        <EmptyState
                            icon={Tags}
                            title={
                                filters.type === 'category'
                                    ? t('No categories yet')
                                    : t('No tags yet')
                            }
                            action={
                                can.manage ? (
                                    <Button type="button" onClick={openCreate}>
                                        <Plus className="size-4" />
                                        {filters.type === 'category'
                                            ? t('Add category')
                                            : t('Add tag')}
                                    </Button>
                                ) : undefined
                            }
                        />
                    }
                />

                <Dialog open={modalOpen} onOpenChange={setModalOpen}>
                    <DialogContent>
                        <DialogTitle>
                            {editing
                                ? t('Edit taxonomy')
                                : filters.type === 'category'
                                  ? t('Add category')
                                  : t('Add tag')}
                        </DialogTitle>
                        <DialogDescription>
                            {t(
                                'Slugs are generated automatically when left blank.',
                            )}
                        </DialogDescription>
                        <form
                            className="space-y-4"
                            onSubmit={(e) => {
                                e.preventDefault();
                                const payload = {
                                    ...form.data,
                                    parent_id: form.data.parent_id
                                        ? Number(form.data.parent_id)
                                        : null,
                                };
                                form.transform(() => payload);
                                if (editing) {
                                    form.put(update(editing.id).url, {
                                        onSuccess: () => setModalOpen(false),
                                    });
                                } else {
                                    form.post(store().url, {
                                        onSuccess: () => setModalOpen(false),
                                    });
                                }
                            }}
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="tax-name">{t('Name')}</Label>
                                <Input
                                    id="tax-name"
                                    required
                                    maxLength={120}
                                    value={form.data.name}
                                    onChange={(e) =>
                                        form.setData('name', e.target.value)
                                    }
                                />
                                <InputError message={form.errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="tax-slug">
                                    {t('URL Slug')} ({t('Optional')})
                                </Label>
                                <Input
                                    id="tax-slug"
                                    maxLength={140}
                                    value={form.data.slug}
                                    onChange={(e) =>
                                        form.setData('slug', e.target.value)
                                    }
                                />
                                <InputError message={form.errors.slug} />
                            </div>
                            {filters.type === 'category' && (
                                <div className="grid gap-2">
                                    <Label htmlFor="tax-parent">
                                        {t('Parent category')} ({t('Optional')})
                                    </Label>
                                    <NativeSelect
                                        id="tax-parent"
                                        className="w-full"
                                        value={form.data.parent_id}
                                        onChange={(e) =>
                                            form.setData(
                                                'parent_id',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="">{t('None')}</option>
                                        {parentOptions
                                            .filter(
                                                (opt) => opt.id !== editing?.id,
                                            )
                                            .map((opt) => (
                                                <option
                                                    key={opt.id}
                                                    value={opt.id}
                                                >
                                                    {opt.name}
                                                </option>
                                            ))}
                                    </NativeSelect>
                                    <InputError
                                        message={form.errors.parent_id}
                                    />
                                </div>
                            )}
                            <div className="grid gap-2">
                                <Label htmlFor="tax-desc">
                                    {t('Description')} ({t('Optional')})
                                </Label>
                                <textarea
                                    id="tax-desc"
                                    rows={3}
                                    maxLength={1000}
                                    value={form.data.description}
                                    onChange={(e) =>
                                        form.setData(
                                            'description',
                                            e.target.value,
                                        )
                                    }
                                    className="w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus-visible:ring-2 focus-visible:ring-ring/40"
                                />
                            </div>
                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setModalOpen(false)}
                                >
                                    {t('Cancel')}
                                </Button>
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    {form.processing && <Spinner />}
                                    {t('Save')}
                                </Button>
                            </DialogFooter>
                        </form>
                    </DialogContent>
                </Dialog>

                <Dialog
                    open={deleting !== null}
                    onOpenChange={(open) => {
                        if (!open) setDeleting(null);
                    }}
                >
                    <DialogContent>
                        <DialogTitle>{t('Delete taxonomy?')}</DialogTitle>
                        <DialogDescription>{deleting?.name}</DialogDescription>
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

TaxonomiesIndex.layout = {
    breadcrumbs: [{ title: 'Categories & Tags', href: index() }],
};
