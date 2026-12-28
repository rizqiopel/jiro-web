<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Entry;
use App\Support\Presets\PresetManager;
use App\Support\PublicSiteData;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function show(
        string $slug,
        PublicSiteData $siteData,
        PresetManager $presets,
    ): View {
        $pageEntry = Entry::query()
            ->where('type', Entry::TYPE_PAGE)
            ->where('slug', $slug)
            ->publiclyVisible()
            ->with(['featuredMedia', 'ogMedia'])
            ->firstOrFail();

        return view($presets->pageShowView(), [
            ...$siteData->shared(),
            'pageEntry' => $pageEntry,
            'seoEntry' => $pageEntry,
            'breadcrumbs' => [
                ['name' => __('Home'), 'url' => route('home')],
                ['name' => $pageEntry->title, 'url' => $pageEntry->publicUrl()],
            ],
            'title' => $pageEntry->seoTitle(),
            'description' => $pageEntry->seoDescription(),
            'canonicalUrl' => $pageEntry->seoCanonicalUrl(),
            'ogImage' => $pageEntry->seoImageUrl(),
            'robots' => $pageEntry->seoShouldIndex() ? null : 'noindex, follow',
        ]);
    }
}
