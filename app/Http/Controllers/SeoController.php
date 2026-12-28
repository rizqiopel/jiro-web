<?php

namespace App\Http\Controllers;

use App\Actions\RecordActivity;
use App\Actions\ResolveSiteSettings;
use App\Models\Entry;
use App\Models\SeoSubmission;
use App\Models\SiteSetting;
use App\Support\Seo\InstantIndexingService;
use App\Support\Seo\SearchConsoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class SeoController extends Controller
{
    public function index(
        Request $request,
        ResolveSiteSettings $siteSettings,
        SearchConsoleService $searchConsole,
    ): Response {
        Gate::authorize('seo.manage');

        $row = SiteSetting::query()->firstOrCreate(
            ['id' => 1],
            ['public_values' => [], 'encrypted_credentials' => null, 'revision' => 0],
        );

        $public = $siteSettings->publicCurrent();
        $indexNowKey = $siteSettings->credential('indexnow_key');
        $fetchRemoteGsc = $request->boolean('fetch_gsc');

        $submissions = SeoSubmission::query()
            ->with(['submitter:id,name', 'entry:id,type,title,slug'])
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $publishedEntries = Entry::query()
            ->where('noindex', false)
            ->publiclyVisible()
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get(['id', 'type', 'title', 'slug', 'last_indexed_at'])
            ->map(fn (Entry $entry): array => [
                'id' => $entry->id,
                'type' => $entry->type,
                'title' => $entry->title,
                'url' => $entry->seoCanonicalUrl(),
                'last_indexed_at' => $entry->last_indexed_at?->toAtomString(),
            ])
            ->values()
            ->all();

        return Inertia::render('seo/index', [
            'seoSettings' => [
                'default_title_suffix' => $public['default_title_suffix'] ?? '',
                'default_meta_description' => $public['default_meta_description'] ?? '',
                'gsc_verification_code' => $public['gsc_verification_code'] ?? '',
                'bing_verification_code' => $public['bing_verification_code'] ?? '',
                'yandex_verification_code' => $public['yandex_verification_code'] ?? '',
                'gsc_property_url' => $public['gsc_property_url'] ?? '',
                'allow_ai_crawlers' => ($public['allow_ai_crawlers'] ?? '1') !== '0',
                'auto_ping_on_publish' => ($public['auto_ping_on_publish'] ?? '1') !== '0',
            ],
            'credentialStatus' => $siteSettings->credentialStatus(),
            'revision' => $row->revision,
            'discoveryUrls' => [
                'robots' => route('public.robots'),
                'sitemap' => route('public.sitemap.live'),
                'llms' => route('public.llms.txt'),
                'llms_full' => route('public.llms.full'),
                'indexnow_key_file' => $indexNowKey !== null ? url("/{$indexNowKey}.txt") : null,
            ],
            'submissions' => $submissions,
            'contentOpportunities' => $searchConsole->analyzeContentOpportunities(),
            'gscReport' => $searchConsole->fetchQueryOpportunities($fetchRemoteGsc),
            'publishedEntries' => $publishedEntries,
            'can' => [
                'manage' => true,
                'publish' => $request->user()?->can('entry:publish') ?? false,
            ],
        ]);
    }

    public function updateSettings(Request $request, ResolveSiteSettings $resolver): RedirectResponse
    {
        Gate::authorize('seo.manage');

        $validated = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'default_title_suffix' => ['nullable', 'string', 'max:80'],
            'default_meta_description' => ['nullable', 'string', 'max:320'],
            'gsc_verification_code' => ['nullable', 'string', 'max:160'],
            'bing_verification_code' => ['nullable', 'string', 'max:160'],
            'yandex_verification_code' => ['nullable', 'string', 'max:160'],
            'gsc_property_url' => ['nullable', 'string', 'max:255'],
            'allow_ai_crawlers' => ['required', 'boolean'],
            'auto_ping_on_publish' => ['required', 'boolean'],
            'indexnow_key' => ['nullable', 'string', 'min:16', 'max:64', 'regex:/^[a-zA-Z0-9-]+$/'],
            'generate_indexnow_key' => ['nullable', 'boolean'],
            'bing_api_key' => ['nullable', 'string', 'max:255'],
            'gsc_service_account_json' => ['nullable', 'string', 'max:12000'],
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

            $publicValues = $resolver->publicCurrent();
            $changed = [];

            $stringFields = [
                'default_title_suffix',
                'default_meta_description',
                'gsc_verification_code',
                'bing_verification_code',
                'yandex_verification_code',
                'gsc_property_url',
            ];

            foreach ($stringFields as $field) {
                $raw = $validated[$field] ?? null;
                $clean = is_string($raw) && trim($raw) !== '' ? trim($raw) : null;
                if (($publicValues[$field] ?? null) !== $clean) {
                    $publicValues[$field] = $clean;
                    $changed[] = $field;
                }
            }

            $allowAi = $validated['allow_ai_crawlers'] ? '1' : '0';
            if (($publicValues['allow_ai_crawlers'] ?? '1') !== $allowAi) {
                $publicValues['allow_ai_crawlers'] = $allowAi;
                $changed[] = 'allow_ai_crawlers';
            }

            $autoPing = $validated['auto_ping_on_publish'] ? '1' : '0';
            if (($publicValues['auto_ping_on_publish'] ?? '1') !== $autoPing) {
                $publicValues['auto_ping_on_publish'] = $autoPing;
                $changed[] = 'auto_ping_on_publish';
            }

            $creds = is_array($row->encrypted_credentials) ? $row->encrypted_credentials : [];
            $clearList = isset($validated['clear_credentials']) && is_array($validated['clear_credentials'])
                ? $validated['clear_credentials']
                : [];

            foreach (['indexnow_key', 'bing_api_key', 'gsc_service_account_json'] as $credKey) {
                if (in_array($credKey, $clearList, true)) {
                    if (! empty($creds[$credKey])) {
                        unset($creds[$credKey]);
                        $changed[] = $credKey;
                    }

                    continue;
                }

                if ($credKey === 'indexnow_key' && ! empty($validated['generate_indexnow_key'])) {
                    $creds['indexnow_key'] = bin2hex(random_bytes(16));
                    $changed[] = 'indexnow_key';

                    continue;
                }

                $provided = $validated[$credKey] ?? null;
                if (is_string($provided) && trim($provided) !== '') {
                    $trimmed = trim($provided);
                    if (($creds[$credKey] ?? null) !== $trimmed) {
                        $creds[$credKey] = $trimmed;
                        $changed[] = $credKey;
                    }
                }
            }

            if ($changed !== []) {
                $row->update([
                    'public_values' => $publicValues,
                    'encrypted_credentials' => $creds !== [] ? $creds : null,
                    'revision' => $row->revision + 1,
                ]);

                app(RecordActivity::class)->record(
                    $request->user(),
                    $row,
                    'seo.settings_updated',
                    array_values(array_unique($changed)),
                );
            }
        }, 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('SEO and indexing settings saved.')]);

        return to_route('seo.index');
    }

    public function submitUrls(Request $request, InstantIndexingService $indexing): RedirectResponse
    {
        Gate::authorize('entry:publish');

        $validated = $request->validate([
            'entry_id' => ['nullable', 'integer', 'exists:entries,id'],
            'urls' => ['nullable', 'string', 'max:4000'],
        ]);

        $entry = null;
        $urlList = [];

        if (! empty($validated['entry_id'])) {
            $entry = Entry::query()->findOrFail((int) $validated['entry_id']);
            if (! $entry->isPubliclyVisible()) {
                throw ValidationException::withMessages([
                    'entry_id' => __('Only published entries can be submitted to search engines.'),
                ]);
            }
            $urlList[] = $entry->seoCanonicalUrl();
        }

        if (isset($validated['urls']) && trim($validated['urls']) !== '') {
            $lines = preg_split('/[\r\n]+/', trim($validated['urls'])) ?: [];
            foreach (array_slice($lines, 0, 20) as $line) {
                if (trim($line) !== '') {
                    $urlList[] = trim($line);
                }
            }
        }

        if ($urlList === []) {
            throw ValidationException::withMessages([
                'urls' => __('Select a published entry or enter at least one URL to submit.'),
            ]);
        }

        $records = $indexing->submitUrls(
            urls: $urlList,
            trigger: 'manual',
            entry: $entry,
            actor: $request->user(),
        );

        $row = SiteSetting::query()->firstOrCreate(
            ['id' => 1],
            ['public_values' => [], 'encrypted_credentials' => null, 'revision' => 0],
        );

        app(RecordActivity::class)->record(
            $request->user(),
            $entry ?? $row,
            'seo.urls_submitted',
            [],
        );

        $successCount = count(array_filter($records, fn (SeoSubmission $s): bool => $s->status === 'success'));
        $skippedCount = count(array_filter($records, fn (SeoSubmission $s): bool => $s->status === 'skipped'));

        if ($skippedCount > 0 && $successCount === 0) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Configure an IndexNow key or Bing Webmaster API key before submitting URLs.'),
            ]);
        } else {
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('Instant indexing submission processed.'),
            ]);
        }

        return to_route('seo.index');
    }
}
