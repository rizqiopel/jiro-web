<?php

namespace App\Support\Seo;

use App\Actions\ResolveSiteSettings;
use App\Models\Entry;
use App\Models\SeoSubmission;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class InstantIndexingService
{
    public function __construct(
        private readonly ResolveSiteSettings $siteSettings,
    ) {}

    /**
     * @param  list<string>  $urls
     * @return list<SeoSubmission>
     */
    public function submitUrls(
        array $urls,
        string $trigger = 'manual',
        ?Entry $entry = null,
        ?User $actor = null,
    ): array {
        $siteHost = strtolower((string) parse_url(url('/'), PHP_URL_HOST));
        $validUrls = [];

        foreach ($urls as $rawUrl) {
            $trimmed = trim($rawUrl);
            if ($trimmed === '') {
                continue;
            }
            if (str_starts_with($trimmed, '/')) {
                $trimmed = url($trimmed);
            }
            $urlHost = strtolower((string) parse_url($trimmed, PHP_URL_HOST));
            $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
            if (! in_array($scheme, ['http', 'https'], true) || $urlHost !== $siteHost) {
                throw ValidationException::withMessages([
                    'urls' => __('Only URLs belonging to this website host (:host) can be submitted.', ['host' => $siteHost]),
                ]);
            }
            $validUrls[] = $trimmed;
        }

        $validUrls = array_values(array_unique($validUrls));
        if ($validUrls === []) {
            return [];
        }

        $indexNowKey = $this->siteSettings->credential('indexnow_key');
        $bingApiKey = $this->siteSettings->credential('bing_api_key');
        $records = [];
        $anySuccess = false;

        if ($indexNowKey === null && $bingApiKey === null) {
            foreach ($validUrls as $targetUrl) {
                $records[] = SeoSubmission::create([
                    'url' => $targetUrl,
                    'provider' => 'indexnow',
                    'trigger' => $trigger,
                    'status' => 'skipped',
                    'http_code' => null,
                    'message' => __('Configure an IndexNow key or Bing Webmaster API key first.'),
                    'entry_id' => $entry?->id,
                    'submitted_by' => $actor?->id,
                ]);
            }

            return $records;
        }

        if ($indexNowKey !== null) {
            try {
                $res = Http::timeout(10)->post('https://api.indexnow.org/indexnow', [
                    'host' => $siteHost,
                    'key' => $indexNowKey,
                    'keyLocation' => url("/{$indexNowKey}.txt"),
                    'urlList' => $validUrls,
                ]);
                $ok = in_array($res->status(), [200, 202], true);
                if ($ok) {
                    $anySuccess = true;
                }
                foreach ($validUrls as $targetUrl) {
                    $records[] = SeoSubmission::create([
                        'url' => $targetUrl,
                        'provider' => 'indexnow',
                        'trigger' => $trigger,
                        'status' => $ok ? 'success' : 'failed',
                        'http_code' => $res->status(),
                        'message' => $ok ? 'Accepted by IndexNow' : 'HTTP '.$res->status(),
                        'entry_id' => $entry?->id,
                        'submitted_by' => $actor?->id,
                    ]);
                }
            } catch (\Throwable $e) {
                foreach ($validUrls as $targetUrl) {
                    $records[] = SeoSubmission::create([
                        'url' => $targetUrl,
                        'provider' => 'indexnow',
                        'trigger' => $trigger,
                        'status' => 'failed',
                        'http_code' => null,
                        'message' => mb_substr($e->getMessage(), 0, 280),
                        'entry_id' => $entry?->id,
                        'submitted_by' => $actor?->id,
                    ]);
                }
            }
        }

        if ($bingApiKey !== null) {
            try {
                $endpoint = 'https://ssl.bing.com/webmaster/api.svc/json/SubmitUrlbatch?apikey='.urlencode($bingApiKey);
                $res = Http::timeout(10)->post($endpoint, [
                    'siteUrl' => url('/'),
                    'urlList' => $validUrls,
                ]);
                $ok = $res->successful();
                if ($ok) {
                    $anySuccess = true;
                }
                foreach ($validUrls as $targetUrl) {
                    $records[] = SeoSubmission::create([
                        'url' => $targetUrl,
                        'provider' => 'bing_webmaster',
                        'trigger' => $trigger,
                        'status' => $ok ? 'success' : 'failed',
                        'http_code' => $res->status(),
                        'message' => $ok ? 'Accepted by Bing Webmaster' : 'HTTP '.$res->status(),
                        'entry_id' => $entry?->id,
                        'submitted_by' => $actor?->id,
                    ]);
                }
            } catch (\Throwable $e) {
                foreach ($validUrls as $targetUrl) {
                    $records[] = SeoSubmission::create([
                        'url' => $targetUrl,
                        'provider' => 'bing_webmaster',
                        'trigger' => $trigger,
                        'status' => 'failed',
                        'http_code' => null,
                        'message' => mb_substr($e->getMessage(), 0, 280),
                        'entry_id' => $entry?->id,
                        'submitted_by' => $actor?->id,
                    ]);
                }
            }
        }

        if ($anySuccess && $entry !== null) {
            $entry->forceFill(['last_indexed_at' => now()])->saveQuietly();
        }

        return $records;
    }

    public function queueAutoPingForEntry(Entry $entry, ?User $actor = null): void
    {
        $public = $this->siteSettings->publicCurrent();
        if (($public['auto_ping_on_publish'] ?? '1') === '0') {
            return;
        }

        if (! $entry->seoShouldIndex()) {
            return;
        }

        $hasKey = $this->siteSettings->credential('indexnow_key') !== null
            || $this->siteSettings->credential('bing_api_key') !== null;

        if (! $hasKey) {
            return;
        }

        $targetUrl = $entry->seoCanonicalUrl();

        if (app()->runningUnitTests()) {
            $this->submitUrls([$targetUrl], 'auto', $entry, $actor);

            return;
        }

        app()->terminating(function () use ($targetUrl, $entry, $actor): void {
            $this->submitUrls([$targetUrl], 'auto', $entry, $actor);
        });
    }
}
