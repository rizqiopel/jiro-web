import { Head } from '@inertiajs/react';
import { EntryForm } from '@/components/cms/entry-form';
import { PageHeader } from '@/components/page-header';
import { useI18n } from '@/lib/i18n';
import { create, index, store } from '@/routes/pages';

type Props = {
    can: { publish: boolean; delete: boolean; uploadMedia: boolean };
};

export default function CreatePage({ can }: Props) {
    const { t } = useI18n();

    return (
        <>
            <Head title={t('New page')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={t('New page')}
                    description={t(
                        'Create a static page with clean URL slug and optional layout template.',
                    )}
                />
                <EntryForm
                    mode="page"
                    submitUrl={store().url}
                    method="post"
                    cancelUrl={index().url}
                    can={can}
                />
            </main>
        </>
    );
}

CreatePage.layout = {
    breadcrumbs: [
        { title: 'Pages', href: index() },
        { title: 'New page', href: create() },
    ],
};
