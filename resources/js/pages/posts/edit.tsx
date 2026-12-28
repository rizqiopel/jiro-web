import { Head } from '@inertiajs/react';
import { EntryForm } from '@/components/cms/entry-form';
import { PageHeader } from '@/components/page-header';
import { useI18n } from '@/lib/i18n';
import { index, update } from '@/routes/posts';
import type { EntryItem, TaxonomyItem } from '@/types/cms';

type Props = {
    post: EntryItem;
    categories: TaxonomyItem[];
    tags: TaxonomyItem[];
    can: { publish: boolean; delete: boolean; uploadMedia: boolean };
};

export default function EditPost({ post, categories, tags, can }: Props) {
    const { t } = useI18n();

    return (
        <>
            <Head title={`${t('Edit')}: ${post.title}`} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={post.title}
                    description={`/blog/${post.slug}`}
                />
                <EntryForm
                    mode="post"
                    entry={post}
                    categories={categories}
                    tags={tags}
                    submitUrl={update(post.id).url}
                    method="put"
                    cancelUrl={index().url}
                    can={can}
                />
            </main>
        </>
    );
}

EditPost.layout = {
    breadcrumbs: [{ title: 'Posts', href: index() }],
};
