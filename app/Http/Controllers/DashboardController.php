<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Entry;
use App\Models\Media;
use App\Models\Taxonomy;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();

        $contentSummary = null;
        if ($user->can('entries.view')) {
            /** @var array<string, int|string> $postCounts */
            $postCounts = Entry::query()
                ->where('type', Entry::TYPE_POST)
                ->selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status')
                ->all();

            $publishedPosts = (int) ($postCounts[Entry::STATUS_PUBLISHED] ?? 0);
            $scheduledPosts = (int) ($postCounts[Entry::STATUS_SCHEDULED] ?? 0);
            $draftPosts = (int) ($postCounts[Entry::STATUS_DRAFT] ?? 0);

            /** @var array<string, int|string> $pageCounts */
            $pageCounts = Entry::query()
                ->where('type', Entry::TYPE_PAGE)
                ->selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status')
                ->all();

            $publishedPages = (int) ($pageCounts[Entry::STATUS_PUBLISHED] ?? 0);
            $scheduledPages = (int) ($pageCounts[Entry::STATUS_SCHEDULED] ?? 0);
            $draftPages = (int) ($pageCounts[Entry::STATUS_DRAFT] ?? 0);

            $contentSummary = [
                'posts' => [
                    'total' => $publishedPosts + $scheduledPosts + $draftPosts,
                    'published' => $publishedPosts,
                    'scheduled' => $scheduledPosts,
                    'draft' => $draftPosts,
                ],
                'pages' => [
                    'total' => $publishedPages + $scheduledPages + $draftPages,
                    'published' => $publishedPages + $scheduledPages,
                    'draft' => $draftPages,
                ],
                'categories_count' => Taxonomy::query()->where('type', Taxonomy::TYPE_CATEGORY)->count(),
                'tags_count' => Taxonomy::query()->where('type', Taxonomy::TYPE_TAG)->count(),
                'media_count' => $user->can('media.view') ? Media::query()->count() : null,
                'recent' => Entry::query()
                    ->select(['id', 'type', 'title', 'slug', 'status', 'updated_at'])
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id')
                    ->limit(5)
                    ->get(),
            ];
        }

        $userSummary = null;
        if ($user->can('users.view')) {
            $userSummary = [
                'total' => User::query()->count(),
                'active' => User::query()->where('is_active', true)->count(),
                'inactive' => User::query()->where('is_active', false)->count(),
                'unverified' => User::query()
                    ->where('is_active', true)
                    ->whereNull('email_verified_at')
                    ->count(),
            ];
        }

        $recentActivities = null;
        if ($user->can('activity.view')) {
            $recentActivities = ActivityLog::query()
                ->select(['id', 'actor_id', 'event', 'subject_type', 'subject_id', 'created_at'])
                ->with('actor:id,name')
                ->orderByDesc('id')
                ->limit(5)
                ->get();
        }

        return Inertia::render('dashboard', [
            'contentSummary' => $contentSummary,
            'userSummary' => $userSummary,
            'recentActivities' => $recentActivities,
        ]);
    }
}
