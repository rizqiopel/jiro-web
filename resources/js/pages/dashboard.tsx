import { Head, Link, usePage } from '@inertiajs/react';
import {
    ArrowUpRight,
    Bell,
    Check,
    ExternalLink,
    FileCode2,
    FileText,
    History,
    ImageIcon,
    Plus,
    Users,
} from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { getActivityEventLabel } from '@/lib/activity';
import { useI18n } from '@/lib/i18n';
import { accountNavigation, visibleNavigation } from '@/lib/navigation';
import { dashboard, home } from '@/routes';
import { index as activityIndex } from '@/routes/activity';
import { index as mediaIndex } from '@/routes/media';
import { index as notificationsIndex } from '@/routes/notifications';
import { edit as editPage, index as pagesIndex } from '@/routes/pages';
import {
    create as createPost,
    edit as editPost,
    index as postsIndex,
} from '@/routes/posts';
import { index as usersIndex } from '@/routes/users';

type RecentEntry = {
    id: number;
    type: 'post' | 'page';
    title: string;
    slug: string;
    status: 'draft' | 'scheduled' | 'published';
    updated_at: string;
};

type ContentSummary = {
    posts: {
        total: number;
        published: number;
        scheduled: number;
        draft: number;
    };
    pages: {
        total: number;
        published: number;
        draft: number;
    };
    categories_count: number;
    tags_count: number;
    media_count: number | null;
    recent: RecentEntry[];
};

type UserSummary = {
    total: number;
    active: number;
    inactive: number;
    unverified: number;
};

type RecentActivity = {
    id: number;
    event: string;
    subject_type: string;
    subject_id: number;
    actor: { id: number; name: string } | null;
    created_at: string;
};

type DashboardProps = {
    contentSummary: ContentSummary | null;
    userSummary: UserSummary | null;
    recentActivities: RecentActivity[] | null;
};

export default function Dashboard({
    contentSummary,
    userSummary,
    recentActivities,
}: DashboardProps) {
    const { auth, branding, preset, unreadNotificationCount } = usePage().props;
    const { t, label, locale } = useI18n();
    const dateLocale = locale === 'id' ? 'id-ID' : 'en-US';
    const shortcuts = visibleNavigation(
        accountNavigation,
        auth.permissions,
        Boolean(auth.user?.email_verified_at),
    );
    const canCreateEntry = auth.permissions.includes('entries.create');
    const canUpdateEntry = auth.permissions.includes('entries.update');

    const formatDateTime = (iso: string) =>
        new Date(iso).toLocaleString(dateLocale, {
            dateStyle: 'medium',
            timeStyle: 'short',
        });

    return (
        <>
            <Head title={t('Overview')} />
            <main
                id="main-content"
                className="min-w-0 space-y-6 p-4 sm:p-6 lg:p-8"
            >
                <header className="flex flex-wrap items-end justify-between gap-4">
                    <div className="min-w-0 space-y-2">
                        <p className="text-xs font-medium tracking-wider text-muted-foreground uppercase">
                            {preset.label} ({preset.key})
                        </p>
                        <h1 className="text-2xl font-semibold tracking-tight sm:text-3xl">
                            {t('Welcome back')},{' '}
                            <span className="break-words">
                                {auth.user.name}
                            </span>
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {label(branding.tagline)}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        {canCreateEntry && (
                            <Button asChild>
                                <Link href={createPost()}>
                                    <Plus className="size-4" />
                                    {t('New post')}
                                </Link>
                            </Button>
                        )}
                        <Button variant="outline" asChild>
                            <a
                                href={home().url}
                                target="_blank"
                                rel="noopener noreferrer"
                            >
                                {t('Open public site')}
                                <ExternalLink className="size-4" />
                            </a>
                        </Button>
                    </div>
                </header>

                <section
                    aria-label={t('Overview')}
                    className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4"
                >
                    {contentSummary !== null && (
                        <>
                            <Link
                                href={postsIndex()}
                                className="group rounded-xl border bg-card p-5 transition-colors hover:border-primary/50"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <p className="text-sm text-muted-foreground">
                                        {t('Posts')}
                                    </p>
                                    <FileText className="size-4 text-primary" />
                                </div>
                                <p className="mt-3 text-3xl font-semibold tracking-tight">
                                    {contentSummary.posts.total}
                                </p>
                                <p className="mt-2 text-xs text-muted-foreground">
                                    {contentSummary.posts.published}{' '}
                                    {t('Published')} ·{' '}
                                    {contentSummary.posts.draft} {t('Draft')}
                                </p>
                            </Link>

                            <Link
                                href={pagesIndex()}
                                className="group rounded-xl border bg-card p-5 transition-colors hover:border-primary/50"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <p className="text-sm text-muted-foreground">
                                        {t('Pages')}
                                    </p>
                                    <FileCode2 className="size-4 text-primary" />
                                </div>
                                <p className="mt-3 text-3xl font-semibold tracking-tight">
                                    {contentSummary.pages.total}
                                </p>
                                <p className="mt-2 text-xs text-muted-foreground">
                                    {contentSummary.pages.published}{' '}
                                    {t('Published')} ·{' '}
                                    {contentSummary.pages.draft} {t('Draft')}
                                </p>
                            </Link>
                        </>
                    )}

                    {contentSummary !== null &&
                    contentSummary.media_count !== null ? (
                        <Link
                            href={mediaIndex()}
                            className="group rounded-xl border bg-card p-5 transition-colors hover:border-primary/50"
                        >
                            <div className="flex items-center justify-between gap-2">
                                <p className="text-sm text-muted-foreground">
                                    {t('Media Library')}
                                </p>
                                <ImageIcon className="size-4 text-primary" />
                            </div>
                            <p className="mt-3 text-3xl font-semibold tracking-tight">
                                {contentSummary.media_count}
                            </p>
                            <p className="mt-2 text-xs text-muted-foreground">
                                {contentSummary.categories_count}{' '}
                                {t('Categories')} · {contentSummary.tags_count}{' '}
                                {t('Tags')}
                            </p>
                        </Link>
                    ) : (
                        userSummary !== null && (
                            <Link
                                href={usersIndex()}
                                className="group rounded-xl border bg-card p-5 transition-colors hover:border-primary/50"
                            >
                                <div className="flex items-center justify-between gap-2">
                                    <p className="text-sm text-muted-foreground">
                                        {t('Total users')}
                                    </p>
                                    <Users className="size-4 text-primary" />
                                </div>
                                <p className="mt-3 text-3xl font-semibold tracking-tight">
                                    {userSummary.total}
                                </p>
                                <p className="mt-2 text-xs text-muted-foreground">
                                    {userSummary.active} {t('active')} ·{' '}
                                    {userSummary.inactive} {t('inactive')}
                                </p>
                            </Link>
                        )
                    )}

                    <Link
                        href={notificationsIndex()}
                        className="group rounded-xl border bg-card p-5 transition-colors hover:border-primary/50"
                    >
                        <div className="flex items-center justify-between gap-2">
                            <p className="text-sm text-muted-foreground">
                                {t('Unread notifications')}
                            </p>
                            <Bell className="size-4 text-primary" />
                        </div>
                        <p className="mt-3 text-3xl font-semibold tracking-tight">
                            {unreadNotificationCount}
                        </p>
                        <p className="mt-2 text-xs text-muted-foreground">
                            {unreadNotificationCount > 0
                                ? t('View inbox')
                                : t('All caught up.')}
                        </p>
                    </Link>
                </section>

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="min-w-0 space-y-6 lg:col-span-2">
                        {contentSummary !== null && (
                            <Card>
                                <CardContent className="space-y-4">
                                    <div className="flex items-center justify-between gap-3">
                                        <h2 className="font-semibold">
                                            {t('Recent content')}
                                        </h2>
                                        <Link
                                            href={postsIndex()}
                                            className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                                        >
                                            {t('View all')}
                                            <ArrowUpRight className="size-3.5" />
                                        </Link>
                                    </div>
                                    {contentSummary.recent.length > 0 ? (
                                        <ul className="divide-y">
                                            {contentSummary.recent.map(
                                                (entry) => {
                                                    const editHref =
                                                        entry.type === 'post'
                                                            ? editPost(entry.id)
                                                            : editPage(
                                                                  entry.id,
                                                              );
                                                    return (
                                                        <li key={entry.id}>
                                                            <div className="flex flex-wrap items-center justify-between gap-3 py-3">
                                                                <div className="min-w-0 flex-1">
                                                                    {canUpdateEntry ? (
                                                                        <Link
                                                                            href={
                                                                                editHref
                                                                            }
                                                                            className="block truncate text-sm font-medium hover:text-primary"
                                                                        >
                                                                            {
                                                                                entry.title
                                                                            }
                                                                        </Link>
                                                                    ) : (
                                                                        <p className="truncate text-sm font-medium">
                                                                            {
                                                                                entry.title
                                                                            }
                                                                        </p>
                                                                    )}
                                                                    <p className="mt-0.5 text-xs text-muted-foreground">
                                                                        [
                                                                        {
                                                                            entry.type
                                                                        }
                                                                        ] ·{' '}
                                                                        {t(
                                                                            'Updated',
                                                                        )}
                                                                        :{' '}
                                                                        <time
                                                                            dateTime={
                                                                                entry.updated_at
                                                                            }
                                                                        >
                                                                            {formatDateTime(
                                                                                entry.updated_at,
                                                                            )}
                                                                        </time>
                                                                    </p>
                                                                </div>
                                                                <Badge
                                                                    variant={
                                                                        entry.status ===
                                                                        'published'
                                                                            ? 'success'
                                                                            : 'secondary'
                                                                    }
                                                                >
                                                                    {t(
                                                                        entry.status ===
                                                                            'published'
                                                                            ? 'Published'
                                                                            : entry.status ===
                                                                                'scheduled'
                                                                              ? 'Scheduled'
                                                                              : 'Draft',
                                                                    )}
                                                                </Badge>
                                                            </div>
                                                        </li>
                                                    );
                                                },
                                            )}
                                        </ul>
                                    ) : (
                                        <div className="rounded-lg border border-dashed p-6 text-center">
                                            <p className="text-sm text-muted-foreground">
                                                {t('No posts found')}
                                            </p>
                                            {canCreateEntry && (
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                    className="mt-3"
                                                >
                                                    <Link href={createPost()}>
                                                        {t('New post')}
                                                    </Link>
                                                </Button>
                                            )}
                                        </div>
                                    )}
                                </CardContent>
                            </Card>
                        )}

                        {recentActivities !== null && (
                            <Card>
                                <CardContent className="space-y-4">
                                    <div className="flex items-center justify-between gap-3">
                                        <div className="flex items-center gap-2">
                                            <History className="size-4 text-primary" />
                                            <h2 className="font-semibold">
                                                {t('Recent activity')}
                                            </h2>
                                        </div>
                                        <Link
                                            href={activityIndex()}
                                            className="inline-flex items-center gap-1 text-xs font-medium text-primary hover:underline"
                                        >
                                            {t('View all')}
                                            <ArrowUpRight className="size-3.5" />
                                        </Link>
                                    </div>
                                    {recentActivities.length > 0 ? (
                                        <ul className="divide-y">
                                            {recentActivities.map(
                                                (activity) => (
                                                    <li
                                                        key={activity.id}
                                                        className="flex flex-wrap items-start justify-between gap-3 py-3 text-sm"
                                                    >
                                                        <div className="min-w-0 flex-1 space-y-1">
                                                            <div className="flex flex-wrap items-center gap-2">
                                                                <span className="font-medium text-foreground">
                                                                    {getActivityEventLabel(
                                                                        activity.event,
                                                                        t,
                                                                    )}
                                                                </span>
                                                                <code className="rounded bg-muted px-1.5 py-0.5 text-[11px] text-muted-foreground">
                                                                    {
                                                                        activity.event
                                                                    }
                                                                </code>
                                                                <span className="text-xs text-muted-foreground">
                                                                    {
                                                                        activity.subject_type
                                                                    }{' '}
                                                                    #
                                                                    {
                                                                        activity.subject_id
                                                                    }
                                                                </span>
                                                            </div>
                                                            <p className="truncate text-xs text-muted-foreground">
                                                                {activity.actor
                                                                    ?.name ??
                                                                    t(
                                                                        'Deleted account',
                                                                    )}
                                                            </p>
                                                        </div>
                                                        <time
                                                            dateTime={
                                                                activity.created_at
                                                            }
                                                            className="shrink-0 text-xs text-muted-foreground"
                                                        >
                                                            {formatDateTime(
                                                                activity.created_at,
                                                            )}
                                                        </time>
                                                    </li>
                                                ),
                                            )}
                                        </ul>
                                    ) : (
                                        <p className="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground">
                                            {t('No activity recorded.')}
                                        </p>
                                    )}
                                </CardContent>
                            </Card>
                        )}
                    </div>

                    <div className="space-y-6">
                        <Card>
                            <CardContent className="space-y-5">
                                <h2 className="font-semibold">
                                    {t('Your access')}
                                </h2>
                                <div>
                                    <p className="mb-2 text-xs text-muted-foreground">
                                        {t('Assigned roles')}
                                    </p>
                                    <div className="flex flex-wrap gap-2">
                                        {auth.roles.length ? (
                                            auth.roles.map((role) => (
                                                <Badge
                                                    key={role}
                                                    variant="secondary"
                                                >
                                                    {role}
                                                </Badge>
                                            ))
                                        ) : (
                                            <p className="text-sm">
                                                {t('No role assigned')}
                                            </p>
                                        )}
                                    </div>
                                </div>
                                {auth.user.email_verified_at && (
                                    <p className="flex items-center gap-2 text-xs text-muted-foreground">
                                        <Check className="size-4 text-primary" />
                                        {t('Your email is verified.')}
                                    </p>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardContent className="space-y-3">
                                <h2 className="font-semibold">
                                    {t('Quick access')}
                                </h2>
                                <div className="space-y-2">
                                    {shortcuts.map((item) => (
                                        <Link
                                            key={item.title}
                                            href={item.href}
                                            className="group flex min-w-0 items-center gap-3 rounded-lg border p-3 transition-colors hover:border-primary/50"
                                        >
                                            {item.icon && (
                                                <item.icon className="size-4 shrink-0 text-primary" />
                                            )}
                                            <span className="min-w-0 flex-1 truncate text-sm font-medium">
                                                {label(item.title)}
                                            </span>
                                            <ArrowUpRight className="size-4 shrink-0 text-muted-foreground group-hover:text-primary" />
                                        </Link>
                                    ))}
                                </div>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </main>
        </>
    );
}

Dashboard.layout = { breadcrumbs: [{ title: 'Overview', href: dashboard() }] };
