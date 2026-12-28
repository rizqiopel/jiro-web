<?php

namespace App\Http\Controllers;

use App\Actions\RecordActivity;
use App\Actions\ResolveSiteSettings;
use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SiteSettingsController extends Controller
{
    public function edit(ResolveSiteSettings $resolver): Response
    {
        Gate::authorize('site_settings.manage');

        $row = SiteSetting::query()->firstOrCreate(
            ['id' => 1],
            ['public_values' => [], 'encrypted_credentials' => null, 'revision' => 0],
        );

        return Inertia::render('site-settings', [
            'publicSettings' => $resolver->publicCurrent(),
            'credentialStatus' => $resolver->credentialStatus(),
            'revision' => $row->revision,
        ]);
    }

    public function update(Request $request, ResolveSiteSettings $resolver): RedirectResponse
    {
        Gate::authorize('site_settings.manage');

        $validated = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'site_description' => ['nullable', 'string', 'max:400'],
            'whatsapp_number' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'public_email' => ['nullable', 'string', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'maps_embed_url' => [
                'nullable',
                'string',
                'url:https',
                'max:1000',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || $value === '') {
                        return;
                    }
                    $host = strtolower((string) parse_url($value, PHP_URL_HOST));
                    if (! in_array($host, ['www.google.com', 'maps.google.com', 'google.com'], true)) {
                        $fail(__('Google Maps embed URL must use an official https://www.google.com/maps/embed URL.'));
                    }
                },
            ],
            'social_instagram' => ['nullable', 'string', 'url:https', 'max:500'],
            'social_youtube' => ['nullable', 'string', 'url:https', 'max:500'],
            'social_facebook' => ['nullable', 'string', 'url:https', 'max:500'],
            'social_tiktok' => ['nullable', 'string', 'url:https', 'max:500'],
            'social_x' => ['nullable', 'string', 'url:https', 'max:500'],
            'social_linkedin' => ['nullable', 'string', 'url:https', 'max:500'],
            'footer_notice' => ['nullable', 'string', 'max:300'],
            'madrasah_scope' => ['nullable', 'string', Rule::in(['yayasan', 'single'])],
            'gsc_verification_code' => ['nullable', 'string', 'max:160'],
            'bing_verification_code' => ['nullable', 'string', 'max:160'],
            'credentials' => ['nullable', 'array'],
            'credentials.pexels_api_key' => ['nullable', 'string', 'max:255'],
            'credentials.unsplash_access_key' => ['nullable', 'string', 'max:255'],
            'credentials.pixabay_api_key' => ['nullable', 'string', 'max:255'],
            'credentials.gemini_api_key' => ['nullable', 'string', 'max:255'],
            'credentials.openai_api_key' => ['nullable', 'string', 'max:255'],
            'credentials.anthropic_api_key' => ['nullable', 'string', 'max:255'],
            'credentials.indexnow_key' => ['nullable', 'string', 'max:255'],
            'credentials.bing_api_key' => ['nullable', 'string', 'max:255'],
            'clear_credentials' => ['nullable', 'array'],
            'clear_credentials.*' => ['string'],
        ]);

        DB::transaction(function () use ($request, $resolver, $validated): void {
            $row = SiteSetting::query()->lockForUpdate()->firstOrCreate(
                ['id' => 1],
                ['public_values' => [], 'encrypted_credentials' => null, 'revision' => 0],
            );

            if ($row->revision !== (int) $validated['revision']) {
                throw ValidationException::withMessages([
                    'revision' => __('Settings changed in another session. Reload before saving.'),
                ]);
            }

            $oldPublic = $resolver->publicCurrent();
            $newPublic = [];
            $changedFields = [];

            foreach (array_keys($oldPublic) as $key) {
                if (! array_key_exists($key, $validated)) {
                    $newPublic[$key] = $oldPublic[$key];

                    continue;
                }

                $raw = $validated[$key];
                $clean = is_string($raw) && trim($raw) !== '' ? trim($raw) : null;
                $newPublic[$key] = $clean;
                if ($oldPublic[$key] !== $clean) {
                    $changedFields[] = $key;
                }
            }

            $storedCredentials = is_array($row->encrypted_credentials) ? $row->encrypted_credentials : [];
            $incomingCredentials = isset($validated['credentials']) && is_array($validated['credentials'])
                ? $validated['credentials']
                : [];
            $clearList = isset($validated['clear_credentials']) && is_array($validated['clear_credentials'])
                ? $validated['clear_credentials']
                : [];

            foreach (ResolveSiteSettings::CREDENTIAL_KEYS as $credKey) {
                if (in_array($credKey, $clearList, true)) {
                    if (! empty($storedCredentials[$credKey])) {
                        unset($storedCredentials[$credKey]);
                        $changedFields[] = $credKey;
                    }

                    continue;
                }

                $provided = $incomingCredentials[$credKey] ?? null;
                if (is_string($provided) && trim($provided) !== '') {
                    $trimmed = trim($provided);
                    if (($storedCredentials[$credKey] ?? null) !== $trimmed) {
                        $storedCredentials[$credKey] = $trimmed;
                        $changedFields[] = $credKey;
                    }
                }
            }

            if ($changedFields !== []) {
                $row->update([
                    'public_values' => $newPublic,
                    'encrypted_credentials' => $storedCredentials !== [] ? $storedCredentials : null,
                    'revision' => $row->revision + 1,
                ]);

                app(RecordActivity::class)->record(
                    $request->user(),
                    $row,
                    'site_settings.updated',
                    $changedFields,
                );
            }
        }, 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Public site settings saved.')]);

        return to_route('site-settings.edit');
    }
}
