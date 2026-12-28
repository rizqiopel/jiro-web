<?php

namespace App\Http\Controllers\Madrasah;

use App\Actions\RecordActivity;
use App\Http\Controllers\Controller;
use App\Models\Madrasah\MadrasahUnit;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class MadrasahUnitController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('madrasah.manage');

        $units = MadrasahUnit::query()
            ->with('heroMedia')
            ->withCount('staff')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('madrasah/units', [
            'units' => $units,
            'levels' => MadrasahUnit::LEVELS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $this->validateUnit($request);
        $slug = $this->uniqueSlug($validated['slug'] ?? null, $validated['name']);

        MadrasahUnit::create([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'level' => $validated['level'],
            'accreditation' => $this->nullableTrim($validated['accreditation'] ?? null),
            'headmaster' => $this->nullableTrim($validated['headmaster'] ?? null),
            'summary' => $this->nullableTrim($validated['summary'] ?? null),
            'description_markdown' => $this->nullableTrim($validated['description_markdown'] ?? null),
            'featured_programs' => $this->cleanStringList($validated['featured_programs'] ?? []),
            'facilities' => $this->cleanStringList($validated['facilities'] ?? []),
            'hero_media_id' => $validated['hero_media_id'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Educational unit created.')]);

        return to_route('madrasah.units.index');
    }

    public function update(Request $request, MadrasahUnit $unit): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $validated = $this->validateUnit($request, $unit);
        $slug = $this->uniqueSlug($validated['slug'] ?? null, $validated['name'], $unit->id);

        $unit->update([
            'name' => trim($validated['name']),
            'slug' => $slug,
            'level' => $validated['level'],
            'accreditation' => $this->nullableTrim($validated['accreditation'] ?? null),
            'headmaster' => $this->nullableTrim($validated['headmaster'] ?? null),
            'summary' => $this->nullableTrim($validated['summary'] ?? null),
            'description_markdown' => $this->nullableTrim($validated['description_markdown'] ?? null),
            'featured_programs' => $this->cleanStringList($validated['featured_programs'] ?? []),
            'facilities' => $this->cleanStringList($validated['facilities'] ?? []),
            'hero_media_id' => $validated['hero_media_id'] ?? null,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active' => (bool) ($validated['is_active'] ?? true),
        ]);

        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Educational unit updated.')]);

        return to_route('madrasah.units.index');
    }

    public function destroy(Request $request, MadrasahUnit $unit): RedirectResponse
    {
        Gate::authorize('madrasah.manage');

        $unit->delete();
        $this->recordChange($request);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Educational unit deleted.')]);

        return to_route('madrasah.units.index');
    }

    /** @return array<string, mixed> */
    private function validateUnit(Request $request, ?MadrasahUnit $unit = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => [
                'nullable',
                'string',
                'max:190',
                Rule::unique('madrasah_units', 'slug')->ignore($unit?->id),
            ],
            'level' => ['required', 'string', Rule::in(MadrasahUnit::LEVELS)],
            'accreditation' => ['nullable', 'string', 'max:40'],
            'headmaster' => ['nullable', 'string', 'max:160'],
            'summary' => ['nullable', 'string', 'max:1000'],
            'description_markdown' => ['nullable', 'string', 'max:50000'],
            'featured_programs' => ['nullable', 'array', 'max:20'],
            'featured_programs.*' => ['nullable', 'string', 'max:200'],
            'facilities' => ['nullable', 'array', 'max:30'],
            'facilities.*' => ['nullable', 'string', 'max:200'],
            'hero_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ]);
    }

    private function uniqueSlug(?string $rawSlug, string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug(trim((string) $rawSlug) ?: $name);
        if ($base === '') {
            $base = 'unit-'.now()->format('YmdHis');
        }

        $candidate = $base;
        $counter = 2;
        while (MadrasahUnit::query()
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where('slug', $candidate)
            ->exists()) {
            $candidate = Str::limit($base, 180, '').'-'.$counter;
            $counter++;
        }

        return $candidate;
    }

    /**
     * @param  array<int, mixed>  $items
     * @return list<string>
     */
    private function cleanStringList(array $items): array
    {
        return array_values(array_filter(
            array_map(fn ($v): string => trim((string) $v), $items),
            fn (string $v): bool => $v !== '',
        ));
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
