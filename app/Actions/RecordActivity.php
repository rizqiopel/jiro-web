<?php

namespace App\Actions;

use App\Models\ActivityLog;
use App\Models\Entry;
use App\Models\Media;
use App\Models\Menu;
use App\Models\SiteSetting;
use App\Models\Taxonomy;
use App\Models\User;
use App\Models\WorkspaceSetting;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class RecordActivity
{
    public const EVENTS = [
        'auth.login',
        'auth.logout',
        'auth.two-factor-enabled',
        'auth.two-factor-confirmed',
        'auth.two-factor-disabled',
        'entry.created',
        'entry.updated',
        'entry.published',
        'entry.deleted',
        'taxonomy.created',
        'taxonomy.updated',
        'taxonomy.deleted',
        'media.uploaded',
        'media.updated',
        'media.deleted',
        'menu.updated',
        'site_settings.updated',
        'seo.settings_updated',
        'seo.urls_submitted',
        'ai.draft_generated',
        'ai.internal_links_applied',
        'ai.cover_generated',
        'madrasah.updated',
        'theme.activated',
        'theme.created',
        'theme.updated',
        'theme.deleted',
        'user.created',
        'user.updated',
        'user.password-link-sent',
        'profile.updated',
        'profile.password-updated',
        'profile.deleted',
        'sessions.other-revoked',
        'role.created',
        'role.updated',
        'role.deleted',
        'settings.updated',
    ];

    /** @var list<string> */
    public const SUBJECT_TYPES = [
        'entry',
        'taxonomy',
        'media',
        'menu',
        'site_settings',
        'user',
        'role',
        'settings',
    ];

    /** @param list<string> $fields */
    public function record(
        ?User $actor,
        Entry|Taxonomy|Media|Menu|SiteSetting|User|Role|WorkspaceSetting $subject,
        string $event,
        array $fields = [],
    ): void {
        if (! in_array($event, self::EVENTS, true)) {
            throw new \InvalidArgumentException('Unsupported activity event.');
        }

        $allowed = match (true) {
            $subject instanceof WorkspaceSetting => array_keys(app(ResolveWorkspaceSettings::class)->defaults()),
            $subject instanceof SiteSetting => [
                ...array_keys(app(ResolveSiteSettings::class)->publicDefaults()),
                ...ResolveSiteSettings::CREDENTIAL_KEYS,
            ],
            $subject instanceof Entry => [
                'type',
                'title',
                'slug',
                'excerpt',
                'tldr',
                'content_markdown',
                'comparison_table',
                'faqs',
                'sources',
                'page_template',
                'status',
                'is_pinned',
                'published_at',
                'primary_category_id',
                'featured_media_id',
                'meta_title',
                'meta_description',
                'canonical_url',
                'og_media_id',
                'schema_type',
                'noindex',
                'taxonomies',
            ],
            $subject instanceof Taxonomy => ['type', 'name', 'slug', 'description', 'parent_id', 'meta_title', 'meta_description'],
            $subject instanceof Media => ['alt_text', 'caption', 'source', 'mime_type'],
            $subject instanceof Menu => ['name', 'items'],
            $subject instanceof Role => ['name', 'permissions'],
            default => ['name', 'email', 'role', 'is_active'],
        };

        $safeFields = array_values(array_intersect($allowed, $fields));

        $subjectType = match (true) {
            $subject instanceof WorkspaceSetting => 'settings',
            $subject instanceof SiteSetting => 'site_settings',
            $subject instanceof Entry => 'entry',
            $subject instanceof Taxonomy => 'taxonomy',
            $subject instanceof Media => 'media',
            $subject instanceof Menu => 'menu',
            $subject instanceof Role => 'role',
            default => 'user',
        };

        DB::transaction(function () use ($actor, $subject, $subjectType, $event, $safeFields): void {
            ActivityLog::create([
                'actor_id' => $actor?->id,
                'event' => $event,
                'subject_type' => $subjectType,
                'subject_id' => $subject->id,
                'changed_fields' => $safeFields,
            ]);

            if ($subject instanceof Entry || $subject instanceof User) {
                app(NotifyWorkspaceActivity::class)->send($actor, $subject, $event, $safeFields);
            }
        });
    }
}
