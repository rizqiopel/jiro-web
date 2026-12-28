<?php

namespace App\Http\Controllers;

use App\Actions\RecordActivity;
use App\Models\Media;
use App\Support\Media\CpanelMediaService;
use App\Support\Media\StockPhotoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MediaController extends Controller
{
    public function index(Request $request, StockPhotoService $stockPhotos): Response|RedirectResponse
    {
        Gate::authorize('viewAny', Media::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'type' => ['nullable', 'string', Rule::in(['image', 'pdf'])],
            'source' => ['nullable', 'string', Rule::in(['upload', 'pexels', 'unsplash', 'pixabay', 'ai'])],
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
        ]);

        $filters = [
            'search' => (string) ($validated['search'] ?? ''),
            'type' => (string) ($validated['type'] ?? ''),
            'source' => (string) ($validated['source'] ?? ''),
        ];

        $query = Media::query()->with('uploader:id,name');

        if ($filters['search'] !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['search']).'%';
            $query->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("LOWER(original_name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(alt_text, '')) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(caption, '')) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
            });
        }

        if ($filters['type'] === 'image') {
            $query->where('mime_type', 'like', 'image/%');
        } elseif ($filters['type'] === 'pdf') {
            $query->where('mime_type', 'application/pdf');
        }

        if ($filters['source'] !== '') {
            $query->where('source', $filters['source']);
        }

        $media = $query->orderByDesc('id')->paginate(16)->appends($filters);

        if ($media->currentPage() > $media->lastPage()) {
            return to_route('media.index', [...$filters, 'page' => $media->lastPage()]);
        }

        return Inertia::render('media/index', [
            'media' => $media,
            'filters' => $filters,
            'stockProviders' => $stockPhotos->availableProviders(),
            'can' => [
                'upload' => Gate::allows('create', Media::class),
                'delete' => $request->user()?->can('media.delete') ?? false,
                'manageIntegrations' => $request->user()?->can('site_settings.manage') ?? false,
            ],
        ]);
    }

    public function store(Request $request, CpanelMediaService $mediaService): RedirectResponse
    {
        Gate::authorize('create', Media::class);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif,pdf'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:500'],
        ]);

        $mediaService->storeUploadedFile(
            file: $request->file('file'),
            uploader: $request->user(),
            altText: $validated['alt_text'] ?? null,
            caption: $validated['caption'] ?? null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Media uploaded.')]);

        return to_route('media.index');
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        Gate::authorize('update', $media);

        $validated = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $media, $validated): void {
            $media->fill([
                'alt_text' => isset($validated['alt_text']) && trim($validated['alt_text']) !== ''
                    ? trim($validated['alt_text'])
                    : null,
                'caption' => isset($validated['caption']) && trim($validated['caption']) !== ''
                    ? trim($validated['caption'])
                    : null,
            ]);

            $dirty = array_keys($media->getDirty());
            $media->save();

            if ($dirty !== []) {
                app(RecordActivity::class)->record($request->user(), $media, 'media.updated', $dirty);
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Media details updated.')]);

        return back(303);
    }

    public function destroy(Request $request, Media $media, CpanelMediaService $mediaService): RedirectResponse
    {
        Gate::authorize('delete', $media);

        $mediaService->delete($media, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Media deleted.')]);

        return to_route('media.index');
    }
}
