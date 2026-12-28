<?php

namespace App\Http\Controllers\Madrasah;

use App\Actions\RecordActivity;
use App\Http\Controllers\Controller;
use App\Models\Madrasah\MadrasahAlbum;
use App\Models\Madrasah\MadrasahAlbumItem;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MadrasahAlbumController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('madrasah.manage');

        $albums = MadrasahAlbum::query()
            ->with(['coverMedia', 'items.media'])
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('madrasah/albums', [
            'albums' => $albums,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $this->validateAlbum($request);
        $slug = $this->uniqueSlug($validated['slug'] ?? null, $validated['title']);

        MadrasahAlbum::create([
            'title' => trim($validated['title']),
            'slug' => $slug,
            'description' => $this->nullableTrim($validated['description'] ?? null),
            'event_date' => $validated['event_date'] ?? null,
            'cover_media_id' => $validated['cover_media_id'] ?? null,
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ]);

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Gallery album created.')]);

        return to_route('madrasah.albums.index');
    }

    public function update(Request $request, MadrasahAlbum $album): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $this->validateAlbum($request, $album);
        $slug = $this->uniqueSlug($validated['slug'] ?? null, $validated['title'], $album->id);

        $album->update([
            'title' => trim($validated['title']),
            'slug' => $slug,
            'description' => $this->nullableTrim($validated['description'] ?? null),
            'event_date' => $validated['event_date'] ?? null,
            'cover_media_id' => $validated['cover_media_id'] ?? null,
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ]);

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Gallery album updated.')]);

        return to_route('madrasah.albums.index');
    }

    public function destroy(Request $request, MadrasahAlbum $album): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $album->delete();
        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Gallery album deleted.')]);

        return to_route('madrasah.albums.index');
    }

    public function storeItem(Request $request, MadrasahAlbum $album): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in([MadrasahAlbumItem::TYPE_PHOTO, MadrasahAlbumItem::TYPE_YOUTUBE])],
            'media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'youtube_url' => ['nullable', 'string', 'url:http,https', 'max:500'],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validated['type'] === MadrasahAlbumItem::TYPE_PHOTO && empty($validated['media_id'])) {
            throw ValidationException::withMessages([
                'media_id' => __('Select an image from the media library.'),
            ]);
        }

        if ($validated['type'] === MadrasahAlbumItem::TYPE_YOUTUBE) {
            $url = trim((string) ($validated['youtube_url'] ?? ''));
            if ($url === '' || MadrasahAlbumItem::extractYoutubeId($url) === null) {
                throw ValidationException::withMessages([
                    'youtube_url' => __('Enter a valid YouTube video URL (youtube.com or youtu.be).'),
                ]);
            }
        }

        $nextOrder = (int) ($album->items()->max('sort_order') ?? 0) + 1;

        $album->items()->create([
            'type' => $validated['type'],
            'media_id' => $validated['type'] === MadrasahAlbumItem::TYPE_PHOTO ? $validated['media_id'] : null,
            'youtube_url' => $validated['type'] === MadrasahAlbumItem::TYPE_YOUTUBE ? trim((string) $validated['youtube_url']) : null,
            'caption' => $this->nullableTrim($validated['caption'] ?? null),
            'sort_order' => $nextOrder,
        ]);

        if ($album->cover_media_id === null && $validated['type'] === MadrasahAlbumItem::TYPE_PHOTO && ! empty($validated['media_id'])) {
            $album->update(['cover_media_id' => $validated['media_id']]);
        }

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Item added to album.')]);

        return to_route('madrasah.albums.index');
    }

    public function destroyItem(Request $request, MadrasahAlbum $album, MadrasahAlbumItem $item): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        abort_unless($item->album_id === $album->id, 404);

        $item->delete();
        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Item removed from album.')]);

        return to_route('madrasah.albums.index');
    }

    /** @return array<string, mixed> */
    private function validateAlbum(Request $request, ?MadrasahAlbum $album = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'nullable',
                'string',
                'max:190',
                Rule::unique('madrasah_albums', 'slug')->ignore($album?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'event_date' => ['nullable', 'date'],
            'cover_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'is_published' => ['boolean'],
        ]);
    }

    private function uniqueSlug(?string $rawSlug, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug(trim((string) $rawSlug) ?: $title);
        if ($base === '') {
            $base = 'album-'.now()->format('YmdHis');
        }

        $candidate = $base;
        $counter = 2;
        while (MadrasahAlbum::query()
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where('slug', $candidate)
            ->exists()) {
            $candidate = Str::limit($base, 180, '').'-'.$counter;
            $counter++;
        }

        return $candidate;
    }

    private function nullableTrim(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed === '' ? null : $trimmed;
    }

    private function recordChange(Request $request): void
    {
        $settings = SiteSetting::query()->firstOrCreate(
            ['id' => 1],
            ['public_values' => [], 'encrypted_credentials' => null, 'revision' => 0],
        );
        app(RecordActivity::class)->record($request->user(), $settings, 'madrasah.updated', []);
    }
}
