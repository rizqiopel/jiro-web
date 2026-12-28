<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Entry;
use App\Models\Taxonomy;
use App\Support\Presets\PresetManager;
use App\Support\PublicSiteData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;

class TaxonomyController extends Controller
{
    public function category(
        string $slug,
        PublicSiteData $siteData,
        PresetManager $presets,
    ): View {
        return $this->renderTaxonomy(Taxonomy::TYPE_CATEGORY, $slug, $siteData, $presets);
    }

    public function tag(
        string $slug,
        PublicSiteData $siteData,
        PresetManager $presets,
    ): View {
        return $this->renderTaxonomy(Taxonomy::TYPE_TAG, $slug, $siteData, $presets);
    }

    private function renderTaxonomy(
        string $type,
        string $slug,
        PublicSiteData $siteData,
        PresetManager $presets,
    ): View {
        $taxonomy = Taxonomy::query()
            ->where('type', $type)
            ->where('slug', $slug)
            ->with('parent:id,name,slug')
            ->firstOrFail();

        $posts = Entry::query()
            ->where('type', Entry::TYPE_POST)
            ->publiclyVisible()
            ->where(function (Builder $query) use ($taxonomy): void {
                $query->where('primary_category_id', $taxonomy->id)
                    ->orWhereHas('taxonomies', fn (Builder $q) => $q->where('taxonomies.id', $taxonomy->id));
            })
            ->with(['author:id,name', 'primaryCategory:id,name,slug', 'featuredMedia'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12);

        return view($presets->taxonomyShowView(), [
            ...$siteData->shared(),
            'taxonomy' => $taxonomy,
            'posts' => $posts,
            'breadcrumbs' => [
                ['name' => __('Home'), 'url' => route('home')],
                ['name' => __('Articles'), 'url' => route('public.posts.index')],
                ['name' => $taxonomy->name, 'url' => $taxonomy->publicUrl()],
            ],
            'title' => $taxonomy->seoTitle(),
            'description' => $taxonomy->seoDescription(),
            'canonicalUrl' => $taxonomy->seoCanonicalUrl(),
        ]);
    }
}
