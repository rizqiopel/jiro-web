<?php

namespace App\Support\AiWriter;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SourceExtractorService
{
    /**
     * Validates that an external URL uses HTTP/HTTPS and does not target loopback, private, or link-local hosts.
     */
    public function assertSafeExternalUrl(string $url, string $field = 'source_url'): string
    {
        $trimmed = trim($url);
        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($trimmed, PHP_URL_HOST));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw ValidationException::withMessages([
                $field => __('Enter a valid HTTP or HTTPS URL.'),
            ]);
        }

        if (
            in_array($host, ['localhost', '0.0.0.0', '::1', '[::1]'], true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
            || str_ends_with($host, '.localhost')
        ) {
            throw ValidationException::withMessages([
                $field => __('Local or private network URLs are not allowed.'),
            ]);
        }

        $cleanHost = trim($host, '[]');
        if (filter_var($cleanHost, FILTER_VALIDATE_IP) !== false) {
            $publicIp = filter_var(
                $cleanHost,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
            );
            if ($publicIp === false) {
                throw ValidationException::withMessages([
                    $field => __('Private or reserved IP addresses are not allowed.'),
                ]);
            }
        } elseif (! app()->runningUnitTests()) {
            $resolvedIps = @gethostbynamel($cleanHost);
            if (is_array($resolvedIps)) {
                foreach ($resolvedIps as $ip) {
                    $publicIp = filter_var(
                        $ip,
                        FILTER_VALIDATE_IP,
                        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE,
                    );
                    if ($publicIp === false) {
                        throw ValidationException::withMessages([
                            $field => __('The URL resolves to a private or reserved IP address.'),
                        ]);
                    }
                }
            }
        }

        return $trimmed;
    }

    /**
     * Fetches and extracts readable text and metadata from a reference web page.
     *
     * @return array{url: string, title: string, description: string, excerpt_text: string}
     */
    public function extractFromUrl(string $url): array
    {
        $safeUrl = $this->assertSafeExternalUrl($url, 'source_url');

        $response = Http::timeout(15)
            ->maxRedirects(3)
            ->withUserAgent('JiroWeb-AIStudio/1.0')
            ->get($safeUrl);

        if (! $response->successful()) {
            throw ValidationException::withMessages([
                'source_url' => __('Failed to fetch the source URL (HTTP :code).', ['code' => $response->status()]),
            ]);
        }

        $rawHtml = substr($response->body(), 0, 2 * 1024 * 1024);

        $title = '';
        if (preg_match('~<title[^>]*>(.*?)</title>~is', $rawHtml, $titleMatch) === 1) {
            $title = trim(html_entity_decode(strip_tags($titleMatch[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $description = '';
        if (preg_match('~<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']+)["\']~is', $rawHtml, $descMatch) === 1) {
            $description = trim(html_entity_decode($descMatch[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        } elseif (preg_match('~<meta[^>]+content=["\']([^"\']+)["\'][^>]+name=["\']description["\']~is', $rawHtml, $descMatch2) === 1) {
            $description = trim(html_entity_decode($descMatch2[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $cleaned = preg_replace(
            '~<(script|style|noscript|svg|nav|footer|header|aside|form)[^>]*>.*?</\1>~is',
            ' ',
            $rawHtml,
        );
        $plain = strip_tags(is_string($cleaned) ? $cleaned : $rawHtml);
        $plain = html_entity_decode($plain, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/\s+/u', ' ', $plain);
        $text = Str::limit(trim(is_string($normalized) ? $normalized : $plain), 12000, '');

        return [
            'url' => $safeUrl,
            'title' => $title,
            'description' => $description,
            'excerpt_text' => $text,
        ];
    }

    /**
     * Parses RSS 2.0 or Atom XML feed items safely without external entity expansion.
     *
     * @return array{feed_title: string, items: list<array{title: string, link: string, summary: string, published_at: string}>}
     */
    public function fetchFeedItems(string $feedUrl): array
    {
        $safeUrl = $this->assertSafeExternalUrl($feedUrl, 'feed_url');

        $response = Http::timeout(15)
            ->maxRedirects(3)
            ->withUserAgent('JiroWeb-AIStudio/1.0')
            ->get($safeUrl);

        if (! $response->successful()) {
            throw ValidationException::withMessages([
                'feed_url' => __('Failed to fetch the RSS/Atom feed (HTTP :code).', ['code' => $response->status()]),
            ]);
        }

        $rawXml = substr($response->body(), 0, 2 * 1024 * 1024);
        $previousLibxml = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($rawXml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxml);

        if ($xml === false) {
            throw ValidationException::withMessages([
                'feed_url' => __('The URL did not return a valid RSS or Atom XML feed.'),
            ]);
        }

        $items = [];
        $feedTitle = '';

        // RSS 2.0 (<rss><channel><item>)
        if (isset($xml->channel)) {
            $feedTitle = trim((string) ($xml->channel->title ?? 'RSS Feed'));
            foreach ($xml->channel->item as $item) {
                $title = trim((string) ($item->title ?? ''));
                $link = trim((string) ($item->link ?? ''));
                $rawDesc = (string) ($item->description ?? '');
                $summary = Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($rawDesc)) ?? ''), 1500, '');
                $pubDate = trim((string) ($item->pubDate ?? ''));

                if ($title !== '') {
                    $items[] = [
                        'title' => html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                        'link' => $link,
                        'summary' => html_entity_decode($summary, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                        'published_at' => $pubDate,
                    ];
                }
                if (count($items) >= 15) {
                    break;
                }
            }
        } else {
            // Atom (<feed><entry>)
            $feedTitle = trim((string) ($xml->title ?? 'Atom Feed'));
            foreach ($xml->entry as $entry) {
                $title = trim((string) ($entry->title ?? ''));
                $link = '';
                foreach ($entry->link as $linkEl) {
                    $attrs = $linkEl->attributes();
                    $href = isset($attrs['href']) ? trim((string) $attrs['href']) : '';
                    $rel = isset($attrs['rel']) ? trim((string) $attrs['rel']) : 'alternate';
                    if ($href !== '' && ($rel === 'alternate' || $link === '')) {
                        $link = $href;
                    }
                }
                $rawSummary = (string) ($entry->summary ?? $entry->content ?? '');
                $summary = Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($rawSummary)) ?? ''), 1500, '');
                $updated = trim((string) ($entry->updated ?? $entry->published ?? ''));

                if ($title !== '') {
                    $items[] = [
                        'title' => html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                        'link' => $link,
                        'summary' => html_entity_decode($summary, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                        'published_at' => $updated,
                    ];
                }
                if (count($items) >= 15) {
                    break;
                }
            }
        }

        if ($items === []) {
            throw ValidationException::withMessages([
                'feed_url' => __('No readable items were found in this feed.'),
            ]);
        }

        return [
            'feed_title' => $feedTitle !== '' ? $feedTitle : 'RSS Feed',
            'items' => $items,
        ];
    }
}
