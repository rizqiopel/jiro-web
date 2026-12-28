<?php

namespace App\Support\Media;

use App\Actions\ResolveSiteSettings;
use App\Models\Media;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockPhotoService
{
    /** @var array<string, list<string>> */
    private const ALLOWED_DOWNLOAD_HOSTS = [
        'pexels' => ['images.pexels.com'],
        'unsplash' => ['images.unsplash.com'],
        'pixabay' => ['pixabay.com', 'cdn.pixabay.com'],
    ];

    public function __construct(
        private readonly ResolveSiteSettings $settings,
        private readonly CpanelMediaService $mediaService,
    ) {}

    /** @return array{pexels: bool, unsplash: bool, pixabay: bool} */
    public function availableProviders(): array
    {
        return [
            'pexels' => $this->settings->credential('pexels_api_key') !== null,
            'unsplash' => $this->settings->credential('unsplash_access_key') !== null,
            'pixabay' => $this->settings->credential('pixabay_api_key') !== null,
        ];
    }

    /**
     * @return array{
     *     items: list<array{
     *         id: string,
     *         provider: string,
     *         preview_url: string,
     *         download_url: string,
     *         width: int,
     *         height: int,
     *         alt: string,
     *         photographer: string,
     *         source_url: string
     *     }>,
     *     has_more: bool
     * }
     */
    public function search(string $provider, string $query, int $page = 1): array
    {
        return match ($provider) {
            'pexels' => $this->searchPexels($query, $page),
            'unsplash' => $this->searchUnsplash($query, $page),
            'pixabay' => $this->searchPixabay($query, $page),
            default => throw ValidationException::withMessages([
                'provider' => __('Unsupported stock photo provider.'),
            ]),
        };
    }

    public function import(
        string $provider,
        string $downloadUrl,
        ?string $altText,
        ?string $photographer,
        ?string $sourceUrl,
        ?User $uploader,
    ): Media {
        if (! array_key_exists($provider, self::ALLOWED_DOWNLOAD_HOSTS)) {
            throw ValidationException::withMessages([
                'provider' => __('Unsupported stock photo provider.'),
            ]);
        }

        $parsedScheme = strtolower((string) parse_url($downloadUrl, PHP_URL_SCHEME));
        $parsedHost = strtolower((string) parse_url($downloadUrl, PHP_URL_HOST));

        if ($parsedScheme !== 'https' || ! in_array($parsedHost, self::ALLOWED_DOWNLOAD_HOSTS[$provider], true)) {
            throw ValidationException::withMessages([
                'download_url' => __('The stock photo URL is not from an allowed provider host.'),
            ]);
        }

        $response = Http::timeout(20)->maxRedirects(3)->get($downloadUrl);

        if (! $response->successful()) {
            throw ValidationException::withMessages([
                'download_url' => __('Failed to download the selected stock photo.'),
            ]);
        }

        $bytes = $response->body();
        if ($bytes === '' || strlen($bytes) > 12 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'download_url' => __('The remote image exceeds the 12 MB size limit.'),
            ]);
        }

        $mimeType = $response->header('Content-Type') ?: 'image/jpeg';
        $slugBase = Str::slug($altText ?: "{$provider}-photo") ?: "{$provider}-photo";

        return $this->mediaService->storeBinary(
            bytes: $bytes,
            originalName: "{$slugBase}.jpg",
            mimeType: $mimeType,
            uploader: $uploader,
            metadata: [
                'alt_text' => $altText,
                'caption' => $photographer ? "Photo by {$photographer} ({$provider})" : null,
                'source' => $provider,
                'source_url' => $sourceUrl,
                'attribution' => $photographer,
            ],
        );
    }

    /**
     * @return array{items: list<array{id: string, provider: string, preview_url: string, download_url: string, width: int, height: int, alt: string, photographer: string, source_url: string}>, has_more: bool}
     */
    private function searchPexels(string $query, int $page): array
    {
        $apiKey = $this->settings->credential('pexels_api_key');
        if ($apiKey === null) {
            throw ValidationException::withMessages([
                'provider' => __('Pexels API key is not configured in Site Settings.'),
            ]);
        }

        $res = Http::timeout(12)
            ->withHeaders(['Authorization' => $apiKey])
            ->get('https://api.pexels.com/v1/search', [
                'query' => $query,
                'per_page' => 12,
                'page' => $page,
            ]);

        if (! $res->successful()) {
            throw ValidationException::withMessages([
                'provider' => __('Pexels search failed. Check your API key or try again.'),
            ]);
        }

        $data = $res->json();
        $photos = is_array($data) && isset($data['photos']) && is_array($data['photos']) ? $data['photos'] : [];
        $items = [];

        foreach ($photos as $photo) {
            if (! is_array($photo) || ! isset($photo['src']) || ! is_array($photo['src'])) {
                continue;
            }
            $preview = (string) ($photo['src']['medium'] ?? '');
            $download = (string) ($photo['src']['large2x'] ?? $photo['src']['large'] ?? '');
            if ($preview === '' || $download === '') {
                continue;
            }
            $items[] = [
                'id' => (string) ($photo['id'] ?? ''),
                'provider' => 'pexels',
                'preview_url' => $preview,
                'download_url' => $download,
                'width' => (int) ($photo['width'] ?? 1200),
                'height' => (int) ($photo['height'] ?? 800),
                'alt' => (string) ($photo['alt'] ?? $query),
                'photographer' => (string) ($photo['photographer'] ?? 'Pexels'),
                'source_url' => (string) ($photo['url'] ?? ''),
            ];
        }

        return [
            'items' => $items,
            'has_more' => is_array($data) && ! empty($data['next_page']),
        ];
    }

    /**
     * @return array{items: list<array{id: string, provider: string, preview_url: string, download_url: string, width: int, height: int, alt: string, photographer: string, source_url: string}>, has_more: bool}
     */
    private function searchUnsplash(string $query, int $page): array
    {
        $accessKey = $this->settings->credential('unsplash_access_key');
        if ($accessKey === null) {
            throw ValidationException::withMessages([
                'provider' => __('Unsplash Access Key is not configured in Site Settings.'),
            ]);
        }

        $res = Http::timeout(12)
            ->withHeaders(['Authorization' => "Client-ID {$accessKey}"])
            ->get('https://api.unsplash.com/search/photos', [
                'query' => $query,
                'per_page' => 12,
                'page' => $page,
            ]);

        if (! $res->successful()) {
            throw ValidationException::withMessages([
                'provider' => __('Unsplash search failed. Check your Access Key or try again.'),
            ]);
        }

        $data = $res->json();
        $results = is_array($data) && isset($data['results']) && is_array($data['results']) ? $data['results'] : [];
        $items = [];

        foreach ($results as $photo) {
            if (! is_array($photo) || ! isset($photo['urls']) || ! is_array($photo['urls'])) {
                continue;
            }
            $preview = (string) ($photo['urls']['small'] ?? '');
            $download = (string) ($photo['urls']['regular'] ?? '');
            if ($preview === '' || $download === '') {
                continue;
            }
            $user = isset($photo['user']) && is_array($photo['user']) ? $photo['user'] : [];
            $links = isset($photo['links']) && is_array($photo['links']) ? $photo['links'] : [];
            $items[] = [
                'id' => (string) ($photo['id'] ?? ''),
                'provider' => 'unsplash',
                'preview_url' => $preview,
                'download_url' => $download,
                'width' => (int) ($photo['width'] ?? 1200),
                'height' => (int) ($photo['height'] ?? 800),
                'alt' => (string) ($photo['alt_description'] ?? $photo['description'] ?? $query),
                'photographer' => (string) ($user['name'] ?? 'Unsplash'),
                'source_url' => (string) ($links['html'] ?? ''),
            ];
        }

        $totalPages = is_array($data) ? (int) ($data['total_pages'] ?? 1) : 1;

        return [
            'items' => $items,
            'has_more' => $page < $totalPages,
        ];
    }

    /**
     * @return array{items: list<array{id: string, provider: string, preview_url: string, download_url: string, width: int, height: int, alt: string, photographer: string, source_url: string}>, has_more: bool}
     */
    private function searchPixabay(string $query, int $page): array
    {
        $apiKey = $this->settings->credential('pixabay_api_key');
        if ($apiKey === null) {
            throw ValidationException::withMessages([
                'provider' => __('Pixabay API key is not configured in Site Settings.'),
            ]);
        }

        $res = Http::timeout(12)->get('https://pixabay.com/api/', [
            'key' => $apiKey,
            'q' => $query,
            'image_type' => 'photo',
            'safesearch' => 'true',
            'per_page' => 12,
            'page' => $page,
        ]);

        if (! $res->successful()) {
            throw ValidationException::withMessages([
                'provider' => __('Pixabay search failed. Check your API key or try again.'),
            ]);
        }

        $data = $res->json();
        $hits = is_array($data) && isset($data['hits']) && is_array($data['hits']) ? $data['hits'] : [];
        $items = [];

        foreach ($hits as $photo) {
            if (! is_array($photo)) {
                continue;
            }
            $preview = (string) ($photo['webformatURL'] ?? '');
            $download = (string) ($photo['largeImageURL'] ?? $preview);
            if ($preview === '' || $download === '') {
                continue;
            }
            $items[] = [
                'id' => (string) ($photo['id'] ?? ''),
                'provider' => 'pixabay',
                'preview_url' => $preview,
                'download_url' => $download,
                'width' => (int) ($photo['imageWidth'] ?? 1200),
                'height' => (int) ($photo['imageHeight'] ?? 800),
                'alt' => (string) ($photo['tags'] ?? $query),
                'photographer' => (string) ($photo['user'] ?? 'Pixabay'),
                'source_url' => (string) ($photo['pageURL'] ?? ''),
            ];
        }

        $totalHits = is_array($data) ? (int) ($data['totalHits'] ?? 0) : 0;

        return [
            'items' => $items,
            'has_more' => ($page * 12) < $totalHits,
        ];
    }
}
