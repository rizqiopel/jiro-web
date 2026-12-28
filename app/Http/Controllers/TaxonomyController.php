<?php

namespace App\Http\Controllers;

use App\Actions\RecordActivity;
use App\Models\Taxonomy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class TaxonomyController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        Gate::authorize('viewAny', Taxonomy::class);

        $validated = $request->validate([
            'type' => ['nullable', 'string', Rule::in([Taxonomy::TYPE_CATEGORY, Taxonomy::TYPE_TAG])],
            'search' => ['nullable', 'string', 'max:200'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
        ]);

        $filters = [
            'type' => (string) ($validated['type'] ?? Taxonomy::TYPE_CATEGORY),
            'search' => trim((string) ($validated['search'] ?? '')),
        ];

        $query = Taxonomy::query()
            ->where('type', $filters['type'])
            ->with('parent:id,name')
            ->withCount('entries');

        if ($filters['search'] !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['search']).'%';
            $query->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(slug) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
            });
        }

        $taxonomies = $query->orderBy('name')->orderBy('id')->paginate(15)->appends($filters);

        if ($taxonomies->currentPage() > $taxonomies->lastPage()) {
            return to_route('taxonomies.index', [...$filters, 'page' => $taxonomies->lastPage()]);
        }

        $parentOptions = Taxonomy::query()
            ->where('type', Taxonomy::TYPE_CATEGORY)
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        return Inertia::render('taxonomies/index', [
            'taxonomies' => $taxonomies,
            'filters' => $filters,
            'parentOptions' => $parentOptions,
            'can' => [
                'manage' => Gate::allows('create', Taxonomy::class),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Taxonomy::class);

        $validated = $this->validatePayload($request);

        DB::transaction(function () use ($request, $validated): void {
            $taxonomy = Taxonomy::create($validated);
            app(RecordActivity::class)->record(
                $request->user(),
                $taxonomy,
                'taxonomy.created',
                ['type', 'name', 'slug', 'parent_id'],
            );
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Taxonomy saved.')]);

        return to_route('taxonomies.index', ['type' => $validated['type']]);
    }

    public function update(Request $request, Taxonomy $taxonomy): RedirectResponse
    {
        Gate::authorize('update', $taxonomy);

        $validated = $this->validatePayload($request, $taxonomy);

        DB::transaction(function () use ($request, $taxonomy, $validated): void {
            $taxonomy->fill($validated);
            $dirty = array_keys($taxonomy->getDirty());
            $taxonomy->save();

            if ($dirty !== []) {
                app(RecordActivity::class)->record($request->user(), $taxonomy, 'taxonomy.updated', $dirty);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Taxonomy updated.')]);

        return to_route('taxonomies.index', ['type' => $taxonomy->type]);
    }

    public function destroy(Request $request, Taxonomy $taxonomy): RedirectResponse
    {
        Gate::authorize('delete', $taxonomy);

        $type = $taxonomy->type;

        DB::transaction(function () use ($request, $taxonomy): void {
            app(RecordActivity::class)->record($request->user(), $taxonomy, 'taxonomy.deleted');
            $taxonomy->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Taxonomy deleted.')]);

        return to_route('taxonomies.index', ['type' => $type]);
    }

    /** @return array<string, mixed> */
    private function validatePayload(Request $request, ?Taxonomy $existing = null): array
    {
        $defaultType = $existing !== null ? $existing->type : Taxonomy::TYPE_CATEGORY;
        $type = (string) $request->input('type', $defaultType);
        $rawSlug = trim((string) $request->input('slug', ''));
        $rawName = trim((string) $request->input('name', ''));
        $normalizedSlug = Str::slug($rawSlug !== '' ? $rawSlug : $rawName);

        $request->merge(['slug' => $normalizedSlug]);

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in([Taxonomy::TYPE_CATEGORY, Taxonomy::TYPE_TAG])],
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required',
                'string',
                'max:140',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('taxonomies', 'slug')
                    ->where('type', $type)
                    ->ignore($existing?->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('taxonomies', 'id')->where('type', Taxonomy::TYPE_CATEGORY),
            ],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
        ]);

        if ($validated['type'] === Taxonomy::TYPE_TAG) {
            $validated['parent_id'] = null;
        } elseif ($existing !== null && isset($validated['parent_id']) && (int) $validated['parent_id'] === $existing->id) {
            throw ValidationException::withMessages([
                'parent_id' => __('A category cannot be its own parent.'),
            ]);
        }

        return $validated;
    }
}
