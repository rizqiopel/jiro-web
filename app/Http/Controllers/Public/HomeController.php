<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Entry;
use App\Models\Madrasah\MadrasahAdmission;
use App\Models\Madrasah\MadrasahAlbum;
use App\Models\Madrasah\MadrasahAnnouncement;
use App\Models\Madrasah\MadrasahEvent;
use App\Models\Madrasah\MadrasahStaff;
use App\Models\Madrasah\MadrasahUnit;
use App\Models\Taxonomy;
use App\Support\Presets\PresetManager;
use App\Support\PublicSiteData;
use App\Support\Themes\ThemeManager;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(
        Request $request,
        PublicSiteData $siteData,
        PresetManager $presets,
        ThemeManager $themes,
    ): View {
        $latestPosts = Entry::query()
            ->where('type', Entry::TYPE_POST)
            ->publiclyVisible()
            ->with(['author:id,name', 'primaryCategory:id,name,slug', 'featuredMedia'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(7)
            ->get();

        $categories = Taxonomy::query()
            ->where('type', Taxonomy::TYPE_CATEGORY)
            ->whereExists(function ($sub): void {
                $sub->selectRaw('1')
                    ->from('entries')
                    ->whereColumn('entries.primary_category_id', 'taxonomies.id')
                    ->where('entries.type', Entry::TYPE_POST)
                    ->where('entries.status', Entry::STATUS_PUBLISHED);
            })
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'slug']);

        $data = [
            ...$siteData->shared(),
            'latestPosts' => $latestPosts,
            'categories' => $categories,
            'canonicalUrl' => $request->url(),
        ];

        if ($presets->hasFeature('units')) {
            $data['madrasahUnits'] = MadrasahUnit::query()
                ->where('is_active', true)
                ->with('heroMedia')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit(6)
                ->get();

            $data['madrasahAnnouncements'] = MadrasahAnnouncement::query()
                ->published()
                ->with('attachmentMedia')
                ->orderByDesc('is_pinned')
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(4)
                ->get();

            $data['madrasahEvents'] = MadrasahEvent::query()
                ->where('is_published', true)
                ->where('starts_at', '>=', now()->startOfDay())
                ->orderBy('starts_at')
                ->limit(4)
                ->get();

            $data['madrasahAdmission'] = MadrasahAdmission::query()
                ->with('brochureMedia')
                ->first();

            $data['madrasahAlbums'] = MadrasahAlbum::query()
                ->where('is_published', true)
                ->with('coverMedia')
                ->withCount('items')
                ->orderByDesc('event_date')
                ->orderByDesc('id')
                ->limit(3)
                ->get();

            $data['madrasahCounts'] = [
                'units' => MadrasahUnit::query()->where('is_active', true)->count(),
                'staff' => MadrasahStaff::query()->where('is_active', true)->count(),
            ];
        }

        return $themes->makeView('home', $data, $presets->homeView());
    }
}
