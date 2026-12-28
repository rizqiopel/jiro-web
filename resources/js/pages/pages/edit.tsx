import { Head } from '@inertiajs/react';
import { EntryForm } from '@/components/cms/entry-form';
import { PageHeader } from '@/components/page-header';
import { useI18n } from '@/lib/i18n';
import { index, update } from '@/routes/pages';
import type { EntryItem } from '@/types/cms';

type Props = {
    pageEntry: EntryItem;
    can: { publish: boolean; delete: boolean; uploadMedia: boolean };
};

export default function EditPage({ pageEntry, can }: Props) {
    const { t } = useI18n();

    return (
        <>
            <Head title={`${t('Edit')}: ${pageEntry.title}`} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <PageHeader
                    title={pageEntry.title}
                    description={`/${pageEntry.slug}`}
                />
                <EntryForm
                    mode="page"
                    entry={pageEntry}
                    submitUrl={update(pageEntry.id).url}
                    method="put"
                    cancelUrl={index().url}
                    can={can}
                />
            </main>
        </>
    );
}

EditPage.layout = {
    breadcrumbs: [{ title: 'Pages', href: index() }],
};
