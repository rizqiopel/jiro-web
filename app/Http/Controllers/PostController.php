<?php

namespace App\Http\Controllers;

use App\Actions\RecordActivity;
use App\Http\Requests\SaveEntryRequest;
use App\Models\Entry;
use App\Models\Taxonomy;
use App\Support\Seo\InstantIndexingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        Gate::authorize('viewAny', Entry::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', 'string', Rule::in([Entry::STATUS_DRAFT, Entry::STATUS_SCHEDULED, Entry::STATUS_PUBLISHED])],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'sort' => ['nullable', 'string', Rule::in(['updated_at', 'published_at', 'title', 'status'])],
            'direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50])],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
        ]);

        $direction = ($validated['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $filters = [
            'search' => trim((string) ($validated['search'] ?? '')),
            'status' => (string) ($validated['status'] ?? ''),
            'category_id' => isset($validated['category_id']) ? (string) $validated['category_id'] : '',
            'sort' => (string) ($validated['sort'] ?? 'updated_at'),
            'direction' => $direction,
            'per_page' => (int) ($validated['per_page'] ?? 10),
        ];

        $query = Entry::query()
            ->where('type', Entry::TYPE_POST)
            ->with(['author:id,name', 'primaryCategory:id,name,slug', 'featuredMedia']);

        if ($filters['search'] !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['search']).'%';
            $query->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(slug) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(excerpt, '')) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
            });
        }

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['category_id'] !== '') {
            $categoryId = (int) $filters['category_id'];
            $query->where(function (Builder $builder) use ($categoryId): void {
                $builder->where('primary_category_id', $categoryId)
                    ->orWhereHas('taxonomies', fn (Builder $q) => $q->where('taxonomies.id', $categoryId));
            });
        }

        $posts = $query
            ->orderByDesc('is_pinned')
            ->orderBy($filters['sort'], $filters['direction'])
            ->orderByDesc('id')
            ->paginate($filters['per_page'])
            ->appends($filters);

        if ($posts->currentPage() > $posts->lastPage()) {
            return to_route('posts.index', [...$filters, 'page' => $posts->lastPage()]);
        }

        $categories = Taxonomy::query()
            ->where('type', Taxonomy::TYPE_CATEGORY)
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('posts/index', [
            'posts' => $posts,
            'filters' => $filters,
            'categories' => $categories,
            'can' => [
                'create' => Gate::allows('create', Entry::class),
                'update' => $request->user()?->can('entries.update') ?? false,
                'delete' => $request->user()?->can('entries.delete') ?? false,
                'publish' => $request->user()?->can('entry:publish') ?? false,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Entry::class);

        return Inertia::render('posts/create', $this->editorProps($request));
    }

    public function store(SaveEntryRequest $request, InstantIndexingService $indexing): RedirectResponse
    {
        $post = DB::transaction(function () use ($request): Entry {
            $attributes = $request->normalizedEntryAttributes();
            $attributes['author_id'] = $request->user()?->id;

            $post = Entry::create($attributes);
            $taxonomyIds = $request->normalizedTaxonomyIds();
            if ($taxonomyIds !== []) {
                $post->taxonomies()->sync($taxonomyIds);
            }

            $event = $post->status === Entry::STATUS_PUBLISHED ? 'entry.published' : 'entry.created';
            app(RecordActivity::class)->record(
                $request->user(),
                $post,
                $event,
                ['type', 'title', 'slug', 'status'],
            );

            return $post;
        });

        $indexing->queueAutoPingForEntry($post, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Post saved.')]);

        return to_route('posts.edit', $post);
    }

    public function edit(Request $request, Entry $post): Response
    {
        abort_unless($post->type === Entry::TYPE_POST, 404);
        Gate::authorize('update', $post);

        $post->load(['featuredMedia', 'ogMedia', 'categories:id,name', 'tags:id,name']);

        return Inertia::render('posts/edit', [
            ...$this->editorProps($request),
            'post' => [
                ...$post->toArray(),
                'published_at_local' => $post->published_at?->format('Y-m-d\TH:i') ?? '',
                'category_ids' => $post->categories->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
                'tag_ids' => $post->tags->pluck('id')->map(fn ($id): int => (int) $id)->values()->all(),
                'public_url' => $post->publicUrl(),
            ],
        ]);
    }

    public function update(SaveEntryRequest $request, Entry $post, InstantIndexingService $indexing): RedirectResponse
    {
        abort_unless($post->type === Entry::TYPE_POST, 404);

        DB::transaction(function () use ($request, $post): void {
            $wasPublished = $post->status === Entry::STATUS_PUBLISHED;
            $post->refresh()->fill($request->normalizedEntryAttributes($post));
            $dirty = array_keys($post->getDirty());
            $post->save();

            $newTaxonomyIds = $request->normalizedTaxonomyIds();
            /** @var list<int> $oldTaxonomyIds */
            $oldTaxonomyIds = $post->taxonomies()->pluck('taxonomies.id')->map(fn ($id): int => (int) $id)->all();
            sort($oldTaxonomyIds);

            if ($oldTaxonomyIds !== $newTaxonomyIds) {
                $post->taxonomies()->sync($newTaxonomyIds);
                $dirty[] = 'taxonomies';
            }

            if ($dirty !== []) {
                $event = (! $wasPublished && $post->status === Entry::STATUS_PUBLISHED)
                    ? 'entry.published'
                    : 'entry.updated';
                app(RecordActivity::class)->record($request->user(), $post, $event, array_values(array_unique($dirty)));
            }
        });

        $indexing->queueAutoPingForEntry($post->refresh(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Post updated.')]);

        return to_route('posts.edit', $post);
    }

    public function destroy(Request $request, Entry $post): RedirectResponse
    {
        abort_unless($post->type === Entry::TYPE_POST, 404);
        Gate::authorize('delete', $post);

        DB::transaction(function () use ($request, $post): void {
            app(RecordActivity::class)->record($request->user(), $post, 'entry.deleted');
            $post->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Post deleted.')]);

        return to_route('posts.index');
    }

    /** @return array<string, mixed> */
    private function editorProps(Request $request): array
    {
        return [
            'categories' => Taxonomy::query()
                ->where('type', Taxonomy::TYPE_CATEGORY)
                ->orderBy('name')
                ->get(['id', 'name', 'parent_id']),
            'tags' => Taxonomy::query()
                ->where('type', Taxonomy::TYPE_TAG)
                ->orderBy('name')
                ->get(['id', 'name']),
            'can' => [
                'publish' => $request->user()?->can('entry:publish') ?? false,
                'delete' => $request->user()?->can('entries.delete') ?? false,
                'uploadMedia' => $request->user()?->can('media.upload') ?? false,
            ],
        ];
    }
}
