import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    ExternalLink,
    FileText,
    Pin,
    Plus,
    Search,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { DataTable, type TableColumn } from '@/components/data-table';
import { EmptyState } from '@/components/empty-state';
import InputError from '@/components/input-error';
import { NativeSelect } from '@/components/native-select';
import { PageHeader } from '@/components/page-header';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { useI18n } from '@/lib/i18n';
import { create, destroy, edit, index } from '@/routes/posts';
import { show as publicPostShow } from '@/routes/public/posts';
import type { EntryItem, Paginated } from '@/types/cms';

type Filters = {
    search: string;
    status: string;
    category_id: string;
    sort: 'updated_at' | 'published_at' | 'title' | 'status';
    direction: 'asc' | 'desc';
    per_page: number;
};

type Props = {
    posts: Paginated<EntryItem>;
    filters: Filters;
    categories: { id: number; name: string }[];
    can: {
        create: boolean;
        update: boolean;
        delete: boolean;
        publish: boolean;
    };
};

export default function PostsIndex({ posts, filters, categories, can }: Props) {
    const { t, locale } = useI18n();
    const { errors } = usePage().props;
    const [search, setSearch] = useState(filters.search);
    const [pending, setPending] = useState(false);
    const [deleting, setDeleting] = useState<EntryItem | null>(null);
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

    const applyFilter = (next: Partial<Filters>) =>
        visit(index({ query: { ...filters, ...next, page: 1 } }).url);

    const sortHeader = (key: Filters['sort'], label: string) => (
        <button
            type="button"
            disabled={pending}
            onClick={() =>
                applyFilter({
                    sort: key,
                    direction:
                        filters.sort === key && filters.direction === 'asc'
                            ? 'desc'
                            : 'asc',
                })
            }
            className="inline-flex items-center gap-1.5 rounded-sm transition-colors hover:text-primary"
        >
            {label}
            {filters.sort === key ? (
                filters.direction === 'asc' ? (
                    <ArrowUp className="size-3.5 text-primary" />
                ) : (
                    <ArrowDown className="size-3.5 text-primary" />
                )
            ) : (
                <ArrowUpDown className="size-3.5 text-muted-foreground/70" />
            )}
        </button>
    );

    const columns: TableColumn<EntryItem>[] = [
        {
            key: 'title',
            header: sortHeader('title', t('Title')),
            sortDirection:
                filters.sort === 'title'
                    ? filters.direction === 'asc'
                        ? 'ascending'
                        : 'descending'
                    : 'none',
            cell: (post) => (
                <div className="space-y-1">
                    <div className="flex flex-wrap items-center gap-1.5">
                        {post.is_pinned && (
                            <Pin
                                className="size-3.5 text-primary"
                                aria-label={t('Pinned')}
                            />
                        )}
                        {can.update ? (
                            <Link
                                href={edit(post.id)}
                                className="font-medium text-primary hover:underline"
                            >
                                {post.title}
                            </Link>
                        ) : (
                            <span className="font-medium">{post.title}</span>
                        )}
                    </div>
                    <p className="text-xs text-muted-foreground">
                        /blog/{post.slug}
                        {post.primary_category &&
                            ` · ${post.primary_category.name}`}
                    </p>
                </div>
            ),
        },
        {
            key: 'status',
            header: sortHeader('status', t('Status')),
            sortDirection:
                filters.sort === 'status'
                    ? filters.direction === 'asc'
                        ? 'ascending'
                        : 'descending'
                    : 'none',
            cell: (post) => (
                <Badge
                    variant={
                        post.status === 'published'
                            ? 'success'
                            : post.status === 'scheduled'
                              ? 'default'
                              : 'secondary'
                    }
                >
                    {t(
                        post.status === 'published'
                            ? 'Published'
                            : post.status === 'scheduled'
                              ? 'Scheduled'
                              : 'Draft',
                    )}
                </Badge>
            ),
        },
        {
            key: 'updated_at',
            header: sortHeader('updated_at', t('Updated')),
            sortDirection:
                filters.sort === 'updated_at'
                    ? filters.direction === 'asc'
                        ? 'ascending'
                        : 'descending'
                    : 'none',
            cell: (post) =>
                new Date(post.updated_at).toLocaleDateString(
                    locale === 'id' ? 'id-ID' : 'en-US',
                ),
        },
        {
            key: 'actions',
            header: t('Actions'),
            cell: (post) => (
                <div className="flex flex-wrap gap-2">
                    {post.status === 'published' && (
                        <Button variant="outline" size="sm" asChild>
                            <a
                                href={publicPostShow(post.slug).url}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                <ExternalLink className="size-3.5" />
                                {t('View')}
                            </a>
                        </Button>
                    )}
                    {can.update && (
                        <Button variant="outline" size="sm" asChild>
                            <Link href={edit(post.id)}>{t('Edit')}</Link>
                        </Button>
                    )}
                    {can.delete && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            aria-label={`${t('Delete')}: ${post.title}`}
                            onClick={() => setDeleting(post)}
                        >
                            <Trash2 className="size-4 text-destructive-text" />
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <>
            <Head title={t('Posts')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('Posts')}
                    description={t(
                        'Write and schedule structured articles with Markdown, TL;DR summaries, tables, and FAQs.',
                    )}
                    actions={
                        can.create && (
                            <Button asChild>
                                <Link href={create()}>
                                    <Plus className="size-4" />
                                    {t('New post')}
                                </Link>
                            </Button>
                        )
                    }
                />

                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        applyFilter({ search });
                    }}
                    className="flex flex-wrap items-center gap-3"
                >
                    <div className="flex min-w-0 flex-1 basis-64 gap-2">
                        <Input
                            aria-label={t('Search posts')}
                            placeholder={t('Search posts')}
                            value={search}
                            disabled={pending}
                            onChange={(e) => setSearch(e.target.value)}
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            disabled={pending}
                        >
                            <Search className="size-4" />
                            {t('Search')}
                        </Button>
                    </div>

                    <NativeSelect
                        aria-label={t('Filter status')}
                        value={filters.status}
                        disabled={pending}
                        onChange={(e) =>
                            applyFilter({ status: e.target.value })
                        }
                    >
                        <option value="">{t('All statuses')}</option>
                        <option value="published">{t('Published')}</option>
                        <option value="scheduled">{t('Scheduled')}</option>
                        <option value="draft">{t('Draft')}</option>
                    </NativeSelect>

                    {categories.length > 0 && (
                        <NativeSelect
                            aria-label={t('Category')}
                            value={filters.category_id}
                            disabled={pending}
                            onChange={(e) =>
                                applyFilter({ category_id: e.target.value })
                            }
                        >
                            <option value="">{t('All categories')}</option>
                            {categories.map((cat) => (
                                <option key={cat.id} value={cat.id}>
                                    {cat.name}
                                </option>
                            ))}
                        </NativeSelect>
                    )}

                    <Button
                        type="button"
                        variant="ghost"
                        disabled={pending}
                        onClick={() => visit(index().url)}
                    >
                        {t('Reset filters')}
                    </Button>
                </form>

                {Object.entries(errors).map(([key, msg]) => (
                    <InputError key={key} message={String(msg)} />
                ))}

                <DataTable
                    rows={posts}
                    columns={columns}
                    pending={pending}
                    caption={t('Posts')}
                    onNavigate={visit}
                    empty={
                        <EmptyState
                            icon={FileText}
                            title={t('No posts found')}
                            description={t(
                                filters.search ||
                                    filters.status ||
                                    filters.category_id
                                    ? 'Try changing your filters.'
                                    : 'Write your first article to publish on the public site.',
                            )}
                            action={
                                can.create ? (
                                    <Button asChild>
                                        <Link href={create()}>
                                            <Plus className="size-4" />
                                            {t('New post')}
                                        </Link>
                                    </Button>
                                ) : undefined
                            }
                        />
                    }
                />

                <Dialog
                    open={deleting !== null}
                    onOpenChange={(open) => {
                        if (!open) setDeleting(null);
                    }}
                >
                    <DialogContent>
                        <DialogTitle>{t('Delete post?')}</DialogTitle>
                        <DialogDescription>{deleting?.title}</DialogDescription>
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

PostsIndex.layout = { breadcrumbs: [{ title: 'Posts', href: index() }] };
