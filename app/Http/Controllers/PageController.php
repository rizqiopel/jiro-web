<?php

namespace App\Http\Controllers;

use App\Actions\RecordActivity;
use App\Http\Requests\SaveEntryRequest;
use App\Models\Entry;
use App\Support\Seo\InstantIndexingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        Gate::authorize('viewAny', Entry::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', 'string', Rule::in([Entry::STATUS_DRAFT, Entry::STATUS_SCHEDULED, Entry::STATUS_PUBLISHED])],
            'sort' => ['nullable', 'string', Rule::in(['updated_at', 'title', 'status'])],
            'direction' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50])],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
        ]);

        $direction = ($validated['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        $filters = [
            'search' => trim((string) ($validated['search'] ?? '')),
            'status' => (string) ($validated['status'] ?? ''),
            'sort' => (string) ($validated['sort'] ?? 'updated_at'),
            'direction' => $direction,
            'per_page' => (int) ($validated['per_page'] ?? 10),
        ];

        $query = Entry::query()
            ->where('type', Entry::TYPE_PAGE)
            ->with(['author:id,name', 'featuredMedia']);

        if ($filters['search'] !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['search']).'%';
            $query->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("LOWER(title) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(slug) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
            });
        }

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        $pages = $query
            ->orderBy($filters['sort'], $filters['direction'])
            ->orderByDesc('id')
            ->paginate($filters['per_page'])
            ->appends($filters);

        if ($pages->currentPage() > $pages->lastPage()) {
            return to_route('pages.index', [...$filters, 'page' => $pages->lastPage()]);
        }

        return Inertia::render('pages/index', [
            'pages' => $pages,
            'filters' => $filters,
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

        return Inertia::render('pages/create', [
            'can' => [
                'publish' => $request->user()?->can('entry:publish') ?? false,
                'delete' => $request->user()?->can('entries.delete') ?? false,
                'uploadMedia' => $request->user()?->can('media.upload') ?? false,
            ],
        ]);
    }

    public function store(SaveEntryRequest $request, InstantIndexingService $indexing): RedirectResponse
    {
        $page = DB::transaction(function () use ($request): Entry {
            $attributes = $request->normalizedEntryAttributes();
            $attributes['author_id'] = $request->user()?->id;

            $page = Entry::create($attributes);
            $event = $page->status === Entry::STATUS_PUBLISHED ? 'entry.published' : 'entry.created';
            app(RecordActivity::class)->record(
                $request->user(),
                $page,
                $event,
                ['type', 'title', 'slug', 'status', 'page_template'],
            );

            return $page;
        });

        $indexing->queueAutoPingForEntry($page, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Page saved.')]);

        return to_route('pages.edit', $page);
    }

    public function edit(Request $request, Entry $page): Response
    {
        abort_unless($page->type === Entry::TYPE_PAGE, 404);
        Gate::authorize('update', $page);

        $page->load(['featuredMedia', 'ogMedia']);

        return Inertia::render('pages/edit', [
            'pageEntry' => [
                ...$page->toArray(),
                'published_at_local' => $page->published_at?->format('Y-m-d\TH:i') ?? '',
                'public_url' => $page->publicUrl(),
            ],
            'can' => [
                'publish' => $request->user()?->can('entry:publish') ?? false,
                'delete' => $request->user()?->can('entries.delete') ?? false,
                'uploadMedia' => $request->user()?->can('media.upload') ?? false,
            ],
        ]);
    }

    public function update(SaveEntryRequest $request, Entry $page, InstantIndexingService $indexing): RedirectResponse
    {
        abort_unless($page->type === Entry::TYPE_PAGE, 404);

        DB::transaction(function () use ($request, $page): void {
            $wasPublished = $page->status === Entry::STATUS_PUBLISHED;
            $page->refresh()->fill($request->normalizedEntryAttributes($page));
            $dirty = array_keys($page->getDirty());
            $page->save();

            if ($dirty !== []) {
                $event = (! $wasPublished && $page->status === Entry::STATUS_PUBLISHED)
                    ? 'entry.published'
                    : 'entry.updated';
                app(RecordActivity::class)->record($request->user(), $page, $event, $dirty);
            }
        });

        $indexing->queueAutoPingForEntry($page->refresh(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Page updated.')]);

        return to_route('pages.edit', $page);
    }

    public function destroy(Request $request, Entry $page): RedirectResponse
    {
        abort_unless($page->type === Entry::TYPE_PAGE, 404);
        Gate::authorize('delete', $page);

        DB::transaction(function () use ($request, $page): void {
            app(RecordActivity::class)->record($request->user(), $page, 'entry.deleted');
            $page->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Page deleted.')]);

        return to_route('pages.index');
    }
}
