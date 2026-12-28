<?php

namespace App\Support\Seo;

use App\Actions\ResolveSiteSettings;
use App\Models\Entry;
use Illuminate\Support\Facades\Http;

class SearchConsoleService
{
    public function __construct(
        private readonly ResolveSiteSettings $siteSettings,
    ) {}

    /**
     * Audits published entries for real AIO, GEO, and SEO optimization gaps.
     *
     * @return list<array{
     *     entry_id: int,
     *     type: string,
     *     title: string,
     *     public_url: string,
     *     edit_url: string,
     *     gaps: list<string>,
     *     last_indexed_at: string|null
     * }>
     */
    public function analyzeContentOpportunities(): array
    {
        $entries = Entry::query()
            ->where('noindex', false)
            ->publiclyVisible()
            ->orderByDesc('published_at')
            ->limit(50)
            ->get();

        $opportunities = [];

        foreach ($entries as $entry) {
            $gaps = [];

            if ($entry->meta_description === null || trim($entry->meta_description) === '') {
                $gaps[] = 'missing_meta_description';
            }

            if ($entry->type === Entry::TYPE_POST) {
                if ($entry->tldr === null || trim($entry->tldr) === '') {
                    $gaps[] = 'missing_tldr';
                }
                if (empty($entry->faqs)) {
                    $gaps[] = 'missing_faqs';
                }
                if ($entry->featured_media_id === null) {
                    $gaps[] = 'missing_featured_image';
                }
            }

            if ($entry->last_indexed_at === null) {
                $gaps[] = 'not_indexed_yet';
            }

            if ($gaps !== []) {
                $opportunities[] = [
                    'entry_id' => $entry->id,
                    'type' => $entry->type,
                    'title' => $entry->title,
                    'public_url' => $entry->seoCanonicalUrl(),
                    'edit_url' => $entry->type === Entry::TYPE_POST
                        ? route('posts.edit', $entry)
                        : route('pages.edit', $entry),
                    'gaps' => $gaps,
                    'last_indexed_at' => $entry->last_indexed_at?->toAtomString(),
                ];
            }
        }

        return $opportunities;
    }

    /**
     * Fetches real Search Console query opportunities when GSC credentials and property URL are configured.
     *
     * @return array{
     *     connected: bool,
     *     property_url: string|null,
     *     rows: list<array{query: string, clicks: int, impressions: int, ctr: float, position: float}>,
     *     error: string|null
     * }
     */
    public function fetchQueryOpportunities(bool $executeRemote = false): array
    {
        $public = $this->siteSettings->publicCurrent();
        $propertyUrl = isset($public['gsc_property_url']) && trim($public['gsc_property_url']) !== ''
            ? trim($public['gsc_property_url'])
            : null;
        $rawCreds = $this->siteSettings->credential('gsc_service_account_json');

        if ($propertyUrl === null || $rawCreds === null) {
            return [
                'connected' => false,
                'property_url' => $propertyUrl,
                'rows' => [],
                'error' => null,
            ];
        }

        if (! $executeRemote) {
            return [
                'connected' => true,
                'property_url' => $propertyUrl,
                'rows' => [],
                'error' => null,
            ];
        }

        try {
            $token = $this->resolveAccessToken($rawCreds);
            $encodedSite = rawurlencode($propertyUrl);
            $res = Http::timeout(12)
                ->withToken($token)
                ->post("https://www.googleapis.com/webmasters/v3/sites/{$encodedSite}/searchAnalytics/query", [
                    'startDate' => now()->subDays(28)->toDateString(),
                    'endDate' => now()->subDay()->toDateString(),
                    'dimensions' => ['query'],
                    'rowLimit' => 25,
                ]);

            if (! $res->successful()) {
                return [
                    'connected' => true,
                    'property_url' => $propertyUrl,
                    'rows' => [],
                    'error' => __('Search Console API returned HTTP :code.', ['code' => $res->status()]),
                ];
            }

            $data = $res->json();
            $apiRows = is_array($data) && isset($data['rows']) && is_array($data['rows']) ? $data['rows'] : [];
            $rows = [];

            foreach ($apiRows as $row) {
                if (! is_array($row) || ! isset($row['keys']) || ! is_array($row['keys'])) {
                    continue;
                }
                $queryText = (string) ($row['keys'][0] ?? '');
                if ($queryText === '') {
                    continue;
                }
                $rows[] = [
                    'query' => $queryText,
                    'clicks' => (int) ($row['clicks'] ?? 0),
                    'impressions' => (int) ($row['impressions'] ?? 0),
                    'ctr' => round(((float) ($row['ctr'] ?? 0)) * 100, 2),
                    'position' => round((float) ($row['position'] ?? 0), 1),
                ];
            }

            return [
                'connected' => true,
                'property_url' => $propertyUrl,
                'rows' => $rows,
                'error' => null,
            ];
        } catch (\Throwable $e) {
            return [
                'connected' => true,
                'property_url' => $propertyUrl,
                'rows' => [],
                'error' => mb_substr($e->getMessage(), 0, 240),
            ];
        }
    }

    private function resolveAccessToken(string $rawCreds): string
    {
        $decoded = json_decode($rawCreds, true);
        if (! is_array($decoded)) {
            throw new \RuntimeException(__('Invalid Search Console JSON credentials.'));
        }

        if (isset($decoded['access_token']) && is_string($decoded['access_token']) && $decoded['access_token'] !== '') {
            return $decoded['access_token'];
        }

        $clientEmail = $decoded['client_email'] ?? null;
        $privateKey = $decoded['private_key'] ?? null;

        if (! is_string($clientEmail) || ! is_string($privateKey) || $clientEmail === '' || $privateKey === '') {
            throw new \RuntimeException(__('Service Account JSON must contain client_email and private_key.'));
        }

        $now = time();
        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode((string) json_encode([
            'iss' => $clientEmail,
            'scope' => 'https://www.googleapis.com/auth/webmasters.readonly',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $signingInput = "{$header}.{$claims}";
        $signature = '';
        $signed = openssl_sign($signingInput, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        if (! $signed) {
            throw new \RuntimeException(__('Failed to sign Search Console JWT assertion.'));
        }

        $jwt = "{$signingInput}.".$this->base64UrlEncode($signature);

        $tokenRes = Http::timeout(10)->asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        if (! $tokenRes->successful()) {
            throw new \RuntimeException(__('Failed to exchange Search Console OAuth token.'));
        }

        $payload = $tokenRes->json();
        $token = is_array($payload) ? ($payload['access_token'] ?? null) : null;

        if (! is_string($token) || $token === '') {
            throw new \RuntimeException(__('Empty Search Console access token response.'));
        }

        return $token;
    }

    private function base64UrlEncode(string $input): string
    {
        return rtrim(strtr(base64_encode($input), '+/', '-_'), '=');
    }
}
