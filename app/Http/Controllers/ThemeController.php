<?php

namespace App\Http\Controllers;

use App\Actions\RecordActivity;
use App\Models\CustomTheme;
use App\Models\SiteSetting;
use App\Support\Themes\ThemeManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ThemeController extends Controller
{
    public function index(ThemeManager $themes): Response
    {
        Gate::authorize('themes.manage');

        return Inertia::render('themes/index', [
            'themes' => $themes->all(),
            'folderThemes' => $themes->folderThemes(),
            'activeSlug' => $themes->activeSlug(),
            'defaultTokens' => $themes->defaultTokens(),
        ]);
    }

    public function activate(Request $request, ThemeManager $themes): RedirectResponse
    {
        Gate::authorize('themes.manage');

        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:120'],
        ]);

        $slug = trim($validated['slug']);
        if (! $themes->exists($slug)) {
            throw ValidationException::withMessages([
                'slug' => __('The selected theme was not found.'),
            ]);
        }

        $settings = $this->siteSettingsRow();
        $values = is_array($settings->public_values) ? $settings->public_values : [];
        $values['active_theme'] = $slug;
        $settings->update([
            'public_values' => $values,
            'revision' => ((int) $settings->revision) + 1,
        ]);

        app(RecordActivity::class)->record($request->user(), $settings, 'theme.activated', ['active_theme']);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Public theme activated.')]);

        return to_route('themes.index');
    }

    public function store(Request $request, ThemeManager $themes): RedirectResponse
    {
        Gate::authorize('themes.manage');

        $folderSlugs = array_column($themes->folderThemes(), 'slug');
        $validated = $this->validateThemePayload($request, $folderSlugs);
        $slug = $this->uniqueCustomSlug($validated['slug'] ?? null, $validated['name'], $folderSlugs);

        $created = CustomTheme::create([
            'slug' => $slug,
            'name' => trim($validated['name']),
            'description' => $this->nullableTrim($validated['description'] ?? null),
            'base_theme_slug' => $validated['base_theme_slug'],
            'tokens' => $themes->normalizeTokens($validated['tokens'] ?? []),
            'custom_css' => $themes->sanitizeCustomCss((string) ($validated['custom_css'] ?? '')) ?: null,
            'created_by' => $request->user()?->id,
        ]);

        if (! empty($validated['activate_now'])) {
            $settings = $this->siteSettingsRow();
            $values = is_array($settings->public_values) ? $settings->public_values : [];
            $values['active_theme'] = $created->slug;
            $settings->update([
                'public_values' => $values,
                'revision' => ((int) $settings->revision) + 1,
            ]);
        }

        app(RecordActivity::class)->record($request->user(), $this->siteSettingsRow(), 'theme.created', []);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Custom theme created.')]);

        return to_route('themes.index');
    }

    public function update(Request $request, CustomTheme $theme, ThemeManager $themes): RedirectResponse
    {
        Gate::authorize('themes.manage');

        $folderSlugs = array_column($themes->folderThemes(), 'slug');
        $validated = $this->validateThemePayload($request, $folderSlugs);

        $theme->update([
            'name' => trim($validated['name']),
            'description' => $this->nullableTrim($validated['description'] ?? null),
            'base_theme_slug' => $validated['base_theme_slug'],
            'tokens' => $themes->normalizeTokens($validated['tokens'] ?? []),
            'custom_css' => $themes->sanitizeCustomCss((string) ($validated['custom_css'] ?? '')) ?: null,
        ]);

        app(RecordActivity::class)->record($request->user(), $this->siteSettingsRow(), 'theme.updated', []);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Custom theme updated.')]);

        return to_route('themes.index');
    }

    public function destroy(Request $request, CustomTheme $theme, ThemeManager $themes): RedirectResponse
    {
        Gate::authorize('themes.manage');

        $deletedSlug = $theme->slug;
        $theme->delete();

        $settings = $this->siteSettingsRow();
        $values = is_array($settings->public_values) ? $settings->public_values : [];
        if (($values['active_theme'] ?? null) === $deletedSlug) {
            $values['active_theme'] = $themes->defaultSlugForActivePreset();
            $settings->update([
                'public_values' => $values,
                'revision' => ((int) $settings->revision) + 1,
            ]);
        }

        app(RecordActivity::class)->record($request->user(), $settings, 'theme.deleted', []);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Custom theme deleted.')]);

        return to_route('themes.index');
    }

    public function export(string $slug, ThemeManager $themes): HttpResponse
    {
        Gate::authorize('themes.manage');

        $match = null;
        foreach ($themes->all() as $item) {
            if ($item['slug'] === $slug) {
                $match = $item;
                break;
            }
        }

        abort_if($match === null, 404);

        $payload = [
            'format' => 'jiro-web-theme-v1',
            'name' => $match['name'],
            'slug' => $match['slug'],
            'description' => $match['description'],
            'base_theme_slug' => $match['base_theme_slug'],
            'tokens' => $match['tokens'],
            'custom_css' => $match['custom_css'],
        ];

        $json = (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return response($json, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="jiro-theme-'.$match['slug'].'.json"',
        ]);
    }

    public function import(Request $request, ThemeManager $themes): RedirectResponse
    {
        Gate::authorize('themes.manage');

        $validated = $request->validate([
            'theme_json' => ['required', 'string', 'max:100000'],
        ]);

        $decoded = json_decode($validated['theme_json'], true);
        if (! is_array($decoded) || empty($decoded['name']) || ! is_string($decoded['name'])) {
            throw ValidationException::withMessages([
                'theme_json' => __('Invalid theme JSON format. Provide a valid Jiro Web theme export.'),
            ]);
        }

        $folderSlugs = array_column($themes->folderThemes(), 'slug');
        $rawBase = is_string($decoded['base_theme_slug'] ?? null) ? $decoded['base_theme_slug'] : 'editorial';
        $baseSlug = in_array($rawBase, $folderSlugs, true) ? $rawBase : 'editorial';
        $rawTokens = isset($decoded['tokens']) && is_array($decoded['tokens']) ? $decoded['tokens'] : [];

        $slug = $this->uniqueCustomSlug(
            is_string($decoded['slug'] ?? null) ? $decoded['slug'] : null,
            $decoded['name'],
            $folderSlugs,
        );

        CustomTheme::create([
            'slug' => $slug,
            'name' => Str::limit(trim($decoded['name']), 160, ''),
            'description' => is_string($decoded['description'] ?? null) ? Str::limit(trim($decoded['description']), 500, '') : null,
            'base_theme_slug' => $baseSlug,
            'tokens' => $themes->normalizeTokens($rawTokens),
            'custom_css' => is_string($decoded['custom_css'] ?? null)
                ? ($themes->sanitizeCustomCss($decoded['custom_css']) ?: null)
                : null,
            'created_by' => $request->user()?->id,
        ]);

        app(RecordActivity::class)->record($request->user(), $this->siteSettingsRow(), 'theme.created', []);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Theme imported successfully.')]);

        return to_route('themes.index');
    }

    /**
     * @param  list<string>  $folderSlugs
     * @return array<string, mixed>
     */
    private function validateThemePayload(Request $request, array $folderSlugs): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'base_theme_slug' => ['required', 'string', Rule::in($folderSlugs)],
            'tokens' => ['required', 'array'],
            'custom_css' => ['nullable', 'string', 'max:20000'],
            'activate_now' => ['boolean'],
        ]);
    }

    /** @param list<string> $folderSlugs */
    private function uniqueCustomSlug(?string $rawSlug, string $name, array $folderSlugs): string
    {
        $base = Str::slug(trim((string) $rawSlug) ?: $name);
        if ($base === '') {
            $base = 'custom-theme-'.now()->format('YmdHis');
        }

        $candidate = $base;
        $counter = 2;
        while (in_array($candidate, $folderSlugs, true) || CustomTheme::query()->where('slug', $candidate)->exists()) {
            $candidate = Str::limit($base, 108, '').'-'.$counter;
            $counter++;
        }

        return $candidate;
    }

    private function siteSettingsRow(): SiteSetting
    {
        return SiteSetting::query()->firstOrCreate(
            ['id' => 1],
            ['public_values' => [], 'encrypted_credentials' => null, 'revision' => 0],
        );
    }

    private function nullableTrim(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed === '' ? null : $trimmed;
    }
}
