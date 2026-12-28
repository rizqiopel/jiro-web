<?php

namespace App\Http\Controllers\Madrasah;

use App\Actions\RecordActivity;
use App\Http\Controllers\Controller;
use App\Models\Madrasah\MadrasahAnnouncement;
use App\Models\Madrasah\MadrasahEvent;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MadrasahAnnouncementEventController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('madrasah.manage');

        $announcements = MadrasahAnnouncement::query()
            ->with(['attachmentMedia', 'author:id,name'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        $events = MadrasahEvent::query()
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('madrasah/announcements-events', [
            'announcements' => $announcements,
            'events' => $events,
            'eventCategories' => MadrasahEvent::CATEGORIES,
        ]);
    }

    public function storeAnnouncement(Request $request): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $this->validateAnnouncement($request);
        $slug = $this->uniqueAnnouncementSlug($validated['slug'] ?? null, $validated['title']);

        MadrasahAnnouncement::create([
            'title' => trim($validated['title']),
            'slug' => $slug,
            'excerpt' => $this->nullableTrim($validated['excerpt'] ?? null),
            'content_markdown' => $this->nullableTrim($validated['content_markdown'] ?? null),
            'attachment_media_id' => $validated['attachment_media_id'] ?? null,
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
            'status' => $validated['status'],
            'published_at' => $validated['status'] === MadrasahAnnouncement::STATUS_PUBLISHED
                ? ($validated['published_at'] ?? now())
                : null,
            'author_id' => $request->user()?->id,
        ]);

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Announcement saved.')]);

        return to_route('madrasah.announcements.index');
    }

    public function updateAnnouncement(Request $request, MadrasahAnnouncement $announcement): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $this->validateAnnouncement($request, $announcement);
        $slug = $this->uniqueAnnouncementSlug($validated['slug'] ?? null, $validated['title'], $announcement->id);

        $announcement->update([
            'title' => trim($validated['title']),
            'slug' => $slug,
            'excerpt' => $this->nullableTrim($validated['excerpt'] ?? null),
            'content_markdown' => $this->nullableTrim($validated['content_markdown'] ?? null),
            'attachment_media_id' => $validated['attachment_media_id'] ?? null,
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
            'status' => $validated['status'],
            'published_at' => $validated['status'] === MadrasahAnnouncement::STATUS_PUBLISHED
                ? ($validated['published_at'] ?? $announcement->published_at ?? now())
                : null,
        ]);

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Announcement updated.')]);

        return to_route('madrasah.announcements.index');
    }

    public function destroyAnnouncement(Request $request, MadrasahAnnouncement $announcement): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $announcement->delete();
        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Announcement deleted.')]);

        return to_route('madrasah.announcements.index');
    }

    public function storeEvent(Request $request): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $this->validateEvent($request);
        $slug = $this->uniqueEventSlug($validated['title']);

        MadrasahEvent::create([
            'title' => trim($validated['title']),
            'slug' => $slug,
            'category' => $validated['category'],
            'location' => $this->nullableTrim($validated['location'] ?? null),
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
            'description' => $this->nullableTrim($validated['description'] ?? null),
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ]);

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Agenda event added.')]);

        return to_route('madrasah.announcements.index');
    }

    public function updateEvent(Request $request, MadrasahEvent $event): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $this->validateEvent($request);

        $event->update([
            'title' => trim($validated['title']),
            'category' => $validated['category'],
            'location' => $this->nullableTrim($validated['location'] ?? null),
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'] ?? null,
            'description' => $this->nullableTrim($validated['description'] ?? null),
            'is_published' => (bool) ($validated['is_published'] ?? true),
        ]);

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Agenda event updated.')]);

        return to_route('madrasah.announcements.index');
    }

    public function destroyEvent(Request $request, MadrasahEvent $event): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $event->delete();
        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Agenda event deleted.')]);

        return to_route('madrasah.announcements.index');
    }

    /** @return array<string, mixed> */
    private function validateAnnouncement(Request $request, ?MadrasahAnnouncement $announcement = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => [
                'nullable',
                'string',
                'max:190',
                Rule::unique('madrasah_announcements', 'slug')->ignore($announcement?->id),
            ],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'content_markdown' => ['nullable', 'string', 'max:50000'],
            'attachment_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'is_pinned' => ['boolean'],
            'status' => ['required', 'string', Rule::in([MadrasahAnnouncement::STATUS_DRAFT, MadrasahAnnouncement::STATUS_PUBLISHED])],
            'published_at' => ['nullable', 'date'],
        ]);
    }

    /** @return array<string, mixed> */
    private function validateEvent(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category' => ['required', 'string', Rule::in(MadrasahEvent::CATEGORIES)],
            'location' => ['nullable', 'string', 'max:180'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'description' => ['nullable', 'string', 'max:3000'],
            'is_published' => ['boolean'],
        ]);
    }

    private function uniqueAnnouncementSlug(?string $rawSlug, string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug(trim((string) $rawSlug) ?: $title);
        if ($base === '') {
            $base = 'pengumuman-'.now()->format('YmdHis');
        }

        $candidate = $base;
        $counter = 2;
        while (MadrasahAnnouncement::query()
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where('slug', $candidate)
            ->exists()) {
            $candidate = Str::limit($base, 180, '').'-'.$counter;
            $counter++;
        }

        return $candidate;
    }

    private function uniqueEventSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'agenda-'.now()->format('YmdHis');
        $candidate = $base;
        $counter = 2;
        while (MadrasahEvent::query()->where('slug', $candidate)->exists()) {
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
