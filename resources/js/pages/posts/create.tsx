import { Head } from '@inertiajs/react';
import { EntryForm } from '@/components/cms/entry-form';
import { PageHeader } from '@/components/page-header';
import { useI18n } from '@/lib/i18n';
import { create, index, store } from '@/routes/posts';
import type { TaxonomyItem } from '@/types/cms';

type Props = {
    categories: TaxonomyItem[];
    tags: TaxonomyItem[];
    can: { publish: boolean; delete: boolean; uploadMedia: boolean };
};

export default function CreatePost({ categories, tags, can }: Props) {
    const { t } = useI18n();

    return (
        <>
            <Head title={t('New post')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('New post')}
                    description={t(
                        'Compose an article with structured answer blocks and SEO metadata.',
                    )}
                />
                <EntryForm
                    mode="post"
                    categories={categories}
                    tags={tags}
                    submitUrl={store().url}
                    method="post"
                    cancelUrl={index().url}
                    can={can}
                />
            </main>
        </>
    );
}

CreatePost.layout = {
    breadcrumbs: [
        { title: 'Posts', href: index() },
        { title: 'New post', href: create() },
    ],
};
