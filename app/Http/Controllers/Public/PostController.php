<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Entry;
use App\Models\Taxonomy;
use App\Support\Presets\PresetManager;
use App\Support\PublicSiteData;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function index(
        Request $request,
        PublicSiteData $siteData,
        PresetManager $presets,
    ): View {
        $search = trim((string) $request->query('q', ''));

        $query = Entry::query()
            ->where('type', Entry::TYPE_POST)
            ->publiclyVisible()
            ->with(['author:id,name', 'primaryCategory:id,name,slug', 'featuredMedia']);

        if ($search !== '') {
            $bounded = mb_substr($search, 0, 120);
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $bounded).'%';
            $query->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(excerpt, '')) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(tldr, '')) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
            });
        }

        $posts = $query
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $categories = Taxonomy::query()
            ->where('type', Taxonomy::TYPE_CATEGORY)
            ->addSelect([
                'published_posts_count' => Entry::query()
                    ->selectRaw('COUNT(*)')
                    ->where('entries.type', Entry::TYPE_POST)
                    ->publiclyVisible()
                    ->where(function (Builder $q): void {
                        $q->whereColumn('entries.primary_category_id', 'taxonomies.id')
                            ->orWhereExists(function ($sub): void {
                                $sub->selectRaw('1')
                                    ->from('entry_taxonomy')
                                    ->whereColumn('entry_taxonomy.entry_id', 'entries.id')
                                    ->whereColumn('entry_taxonomy.taxonomy_id', 'taxonomies.id');
                            });
                    }),
            ])
            ->orderBy('name')
            ->get()
            ->filter(fn (Taxonomy $category): bool => (int) $category->getAttribute('published_posts_count') > 0)
            ->values();

        return view($presets->postIndexView(), [
            ...$siteData->shared(),
            'title' => __('Articles'),
            'description' => __('Browse published articles and structured guides.'),
            'canonicalUrl' => route('public.posts.index'),
            'breadcrumbs' => [
                ['name' => __('Home'), 'url' => route('home')],
                ['name' => __('Articles'), 'url' => route('public.posts.index')],
            ],
            'posts' => $posts,
            'categories' => $categories,
            'search' => $search,
        ]);
    }

    public function show(
        string $slug,
        PublicSiteData $siteData,
        PresetManager $presets,
    ): View {
        $post = Entry::query()
            ->where('type', Entry::TYPE_POST)
            ->where('slug', $slug)
            ->publiclyVisible()
            ->with([
                'author:id,name',
                'primaryCategory:id,name,slug',
                'categories:id,name,slug',
                'tags:id,name,slug',
                'featuredMedia',
                'ogMedia',
            ])
            ->firstOrFail();

        $relatedPosts = Entry::query()
            ->where('type', Entry::TYPE_POST)
            ->whereKeyNot($post->id)
            ->publiclyVisible()
            ->when(
                $post->primary_category_id !== null,
                fn (Builder $q) => $q->where('primary_category_id', $post->primary_category_id),
            )
            ->with(['primaryCategory:id,name,slug'])
            ->orderByDesc('published_at')
            ->limit(3)
            ->get();

        $breadcrumbs = [
            ['name' => __('Home'), 'url' => route('home')],
            ['name' => __('Articles'), 'url' => route('public.posts.index')],
        ];
        if ($post->primaryCategory !== null) {
            $breadcrumbs[] = [
                'name' => $post->primaryCategory->name,
                'url' => $post->primaryCategory->publicUrl(),
            ];
        }
        $breadcrumbs[] = ['name' => $post->title, 'url' => $post->publicUrl()];

        return view($presets->postShowView(), [
            ...$siteData->shared(),
            'post' => $post,
            'seoEntry' => $post,
            'breadcrumbs' => $breadcrumbs,
            'relatedPosts' => $relatedPosts,
            'title' => $post->seoTitle(),
            'description' => $post->seoDescription(),
            'canonicalUrl' => $post->seoCanonicalUrl(),
            'ogImage' => $post->seoImageUrl(),
            'robots' => $post->seoShouldIndex() ? null : 'noindex, follow',
        ]);
    }
}
