<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Support\AiWriter\AiCoverImageService;
use App\Support\AiWriter\AiWriterService;
use App\Support\Media\CpanelMediaService;
use App\Support\Media\StockPhotoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CmsImageController extends Controller
{
    public function index(
        Request $request,
        StockPhotoService $stockPhotos,
        AiWriterService $aiWriter,
    ): JsonResponse {
        Gate::authorize('viewAny', Media::class);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'type' => ['nullable', 'string', Rule::in(['image', 'pdf', 'all'])],
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
        ]);

        $query = Media::query()->orderByDesc('id');
        $type = $validated['type'] ?? 'image';

        if ($type === 'image') {
            $query->where('mime_type', 'like', 'image/%');
        } elseif ($type === 'pdf') {
            $query->where('mime_type', 'application/pdf');
        }

        $search = trim((string) ($validated['search'] ?? ''));
        if ($search !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $query->where(function (Builder $builder) use ($pattern): void {
                $builder->whereRaw("LOWER(original_name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(COALESCE(alt_text, '')) LIKE LOWER(?) ESCAPE '!'", [$pattern]);
            });
        }

        return response()->json([
            'media' => $query->paginate(12),
            'stockProviders' => $stockPhotos->availableProviders(),
            'aiImageProviders' => $aiWriter->availableImageProviders(),
        ]);
    }

    public function store(
        Request $request,
        CpanelMediaService $mediaService,
        StockPhotoService $stockPhotos,
        AiCoverImageService $aiCoverImages,
    ): JsonResponse {
        Gate::authorize('create', Media::class);

        if ($request->hasFile('file')) {
            $validated = $request->validate([
                'file' => ['required', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif,pdf'],
                'alt_text' => ['nullable', 'string', 'max:255'],
                'caption' => ['nullable', 'string', 'max:500'],
            ]);

            $media = $mediaService->storeUploadedFile(
                file: $request->file('file'),
                uploader: $request->user(),
                altText: $validated['alt_text'] ?? null,
                caption: $validated['caption'] ?? null,
            );

            return response()->json(['media' => $media], 201);
        }

        if ($request->input('mode') === 'ai_generate' || $request->filled('ai_provider')) {
            Gate::authorize('ai.generate');

            $validated = $request->validate([
                'ai_provider' => ['required', 'string', Rule::in(['gemini', 'openai'])],
                'prompt' => ['required', 'string', 'min:4', 'max:1000'],
                'alt_text' => ['nullable', 'string', 'max:255'],
            ]);

            $media = $aiCoverImages->generateAndStore(
                provider: $validated['ai_provider'],
                prompt: $validated['prompt'],
                altText: $validated['alt_text'] ?? null,
                uploader: $request->user(),
            );

            return response()->json(['media' => $media], 201);
        }

        $validated = $request->validate([
            'provider' => ['required', 'string', Rule::in(['pexels', 'unsplash', 'pixabay'])],
            'download_url' => ['required', 'string', 'url:https', 'max:1000'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'photographer' => ['nullable', 'string', 'max:255'],
            'source_url' => ['nullable', 'string', 'url:https', 'max:1000'],
        ]);

        $media = $stockPhotos->import(
            provider: $validated['provider'],
            downloadUrl: $validated['download_url'],
            altText: $validated['alt_text'] ?? null,
            photographer: $validated['photographer'] ?? null,
            sourceUrl: $validated['source_url'] ?? null,
            uploader: $request->user(),
        );

        return response()->json(['media' => $media], 201);
    }

    public function searchStock(Request $request, StockPhotoService $stockPhotos): JsonResponse
    {
        Gate::authorize('create', Media::class);

        $validated = $request->validate([
            'provider' => ['required', 'string', Rule::in(['pexels', 'unsplash', 'pixabay'])],
            'q' => ['required', 'string', 'min:2', 'max:120'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:50'],
        ]);

        $result = $stockPhotos->search(
            provider: $validated['provider'],
            query: $validated['q'],
            page: (int) ($validated['page'] ?? 1),
        );

        return response()->json($result);
    }
}
