<?php

namespace App\Support\AiWriter;

use App\Actions\ResolveSiteSettings;
use App\Models\Entry;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AiWriterService
{
    public function __construct(
        private readonly ResolveSiteSettings $siteSettings,
        private readonly SourceExtractorService $extractor,
    ) {}

    /** @return array{gemini: bool, openai: bool, anthropic: bool} */
    public function availableTextProviders(): array
    {
        return [
            'gemini' => $this->siteSettings->credential('gemini_api_key') !== null,
            'openai' => $this->siteSettings->credential('openai_api_key') !== null,
            'anthropic' => $this->siteSettings->credential('anthropic_api_key') !== null,
        ];
    }

    /** @return array{gemini: bool, openai: bool} */
    public function availableImageProviders(): array
    {
        return [
            'gemini' => $this->siteSettings->credential('gemini_api_key') !== null,
            'openai' => $this->siteSettings->credential('openai_api_key') !== null,
        ];
    }

    /**
     * @return list<array{id: int, type: string, title: string, url: string, summary: string}>
     */
    public function internalLinkCatalog(?int $excludeEntryId = null): array
    {
        return array_values(Entry::query()
            ->where('noindex', false)
            ->publiclyVisible()
            ->when($excludeEntryId !== null, fn ($q) => $q->whereKeyNot($excludeEntryId))
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->limit(60)
            ->get()
            ->map(fn (Entry $entry): array => [
                'id' => $entry->id,
                'type' => $entry->type,
                'title' => $entry->title,
                'url' => $entry->publicUrl(),
                'summary' => Str::limit($entry->llmSummary(), 140, ''),
            ])
            ->all());
    }

    /**
     * @param array{
     *     provider: string,
     *     source_type: string,
     *     topic?: string|null,
     *     source_url?: string|null,
     *     rss_item_title?: string|null,
     *     rss_item_link?: string|null,
     *     rss_item_summary?: string|null,
     *     language?: string,
     *     tone?: string,
     *     include_internal_links?: bool
     * } $params
     * @return array{
     *     title: string,
     *     slug: string,
     *     excerpt: string,
     *     tldr: string,
     *     content_markdown: string,
     *     comparison_table: array{caption: string|null, headers: list<string>, rows: list<list<string>>}|null,
     *     faqs: list<array{question: string, answer: string}>,
     *     sources: list<array{title: string, url: string, publisher?: string}>,
     *     meta_title: string,
     *     meta_description: string,
     *     cover_prompt: string
     * }
     */
    public function generateDraft(array $params): array
    {
        $provider = (string) $params['provider'];
        $sourceType = (string) $params['source_type'];
        $language = ($params['language'] ?? 'id') === 'en' ? 'English' : 'Bahasa Indonesia';
        $tone = (string) ($params['tone'] ?? 'editorial');
        $topicNotes = trim((string) ($params['topic'] ?? ''));

        $verifiedReference = null;
        $sourceContextLines = [];

        if ($sourceType === 'topic') {
            if ($topicNotes === '') {
                throw ValidationException::withMessages([
                    'topic' => __('Provide a topic or brief instructions to generate a draft.'),
                ]);
            }
            $sourceContextLines[] = "Primary Topic / Brief:\n{$topicNotes}";
        } elseif ($sourceType === 'url') {
            $rawUrl = trim((string) ($params['source_url'] ?? ''));
            $extracted = $this->extractor->extractFromUrl($rawUrl);
            $verifiedReference = [
                'title' => $extracted['title'] !== '' ? $extracted['title'] : $extracted['url'],
                'url' => $extracted['url'],
            ];
            $sourceContextLines[] = "Reference URL: {$extracted['url']}";
            $sourceContextLines[] = "Reference Title: {$extracted['title']}";
            if ($extracted['description'] !== '') {
                $sourceContextLines[] = "Reference Meta Description: {$extracted['description']}";
            }
            $sourceContextLines[] = "Extracted Source Material:\n{$extracted['excerpt_text']}";
            if ($topicNotes !== '') {
                $sourceContextLines[] = "Additional Editor Instructions:\n{$topicNotes}";
            }
        } elseif ($sourceType === 'rss') {
            $itemTitle = trim((string) ($params['rss_item_title'] ?? ''));
            $itemLink = trim((string) ($params['rss_item_link'] ?? ''));
            $itemSummary = trim((string) ($params['rss_item_summary'] ?? ''));

            if ($itemTitle === '') {
                $feedUrl = trim((string) ($params['source_url'] ?? ''));
                $feed = $this->extractor->fetchFeedItems($feedUrl);
                $first = $feed['items'][0];
                $itemTitle = $first['title'];
                $itemLink = $first['link'];
                $itemSummary = $first['summary'];
            }

            if ($itemLink !== '') {
                $verifiedReference = [
                    'title' => $itemTitle,
                    'url' => $itemLink,
                ];
            }

            $sourceContextLines[] = "RSS Item Title: {$itemTitle}";
            if ($itemLink !== '') {
                $sourceContextLines[] = "RSS Item URL: {$itemLink}";
            }
            $sourceContextLines[] = "RSS Item Summary:\n{$itemSummary}";
            if ($topicNotes !== '') {
                $sourceContextLines[] = "Additional Editor Instructions:\n{$topicNotes}";
            }
        } else {
            throw ValidationException::withMessages([
                'source_type' => __('Unsupported source type.'),
            ]);
        }

        $catalog = ! empty($params['include_internal_links']) ? $this->internalLinkCatalog() : [];
        if ($catalog !== []) {
            $catalogLines = ['Verified Internal Pages Available for Contextual Linking (use ONLY exact URLs from this list):'];
            foreach (array_slice($catalog, 0, 30) as $catItem) {
                $catalogLines[] = "- [{$catItem['title']}]({$catItem['url']}): {$catItem['summary']}";
            }
            $sourceContextLines[] = implode("\n", $catalogLines);
        }

        $systemPrompt = implode("\n", [
            "You are a senior subject-matter editor writing structured SEO, GEO, AIO, and LLMO content in {$language} with a {$tone} tone.",
            'Strict writing and accuracy rules:',
            '1. Never invent statistics, testimonials, security claims, or fictional URLs.',
            '2. Never use the em dash character in any text; use commas, periods, colons, or parentheses instead.',
            '3. Avoid hollow buzzwords (such as revolutionary, seamless, cutting-edge, game-changer, delve, unlock). Write clear, concrete prose.',
            '4. In `sources`, include ONLY verifiable reference URLs explicitly present in the provided source context. If no external URL was provided, return an empty array `[]` for `sources`.',
            '5. If internal pages were provided in the prompt, weave 1 to 4 natural Markdown links `[anchor](url)` into `content_markdown` using ONLY exact URLs from that verified internal catalog.',
            '6. Return strictly a valid JSON object matching this exact structure (no markdown code fences around the JSON):',
            '{',
            '  "title": "Clear specific headline (max 120 chars)",',
            '  "slug": "url-friendly-kebab-case-slug",',
            '  "excerpt": "1 to 2 sentence summary for archive cards (max 240 chars)",',
            '  "tldr": "Direct 2 to 3 sentence answer summary at the top of the article for AI answer engines",',
            '  "content_markdown": "Structured Markdown body using ## and ### headings, concrete paragraphs, and bullet lists where appropriate",',
            '  "comparison_table": { "caption": "Table title", "headers": ["Column 1", "Column 2", "Column 3"], "rows": [["Row 1A", "Row 1B", "Row 1C"]] },',
            '  "faqs": [ { "question": "Specific user question?", "answer": "Direct factual answer." } ],',
            '  "sources": [ { "title": "Source title", "url": "https://...", "publisher": "Publisher name" } ],',
            '  "meta_title": "Search title (max 65 chars)",',
            '  "meta_description": "Search snippet description (max 155 chars)",',
            '  "cover_prompt": "Clean editorial photograph or minimal illustration prompt in English for a 16:9 cover image, without text overlay"',
            '}',
        ]);

        $userPrompt = implode("\n\n", $sourceContextLines);
        $rawDecoded = $this->callProviderJson($provider, $systemPrompt, $userPrompt);

        return $this->normalizeDraft($rawDecoded, $verifiedReference, $catalog);
    }

    /**
     * Applies verified internal links from existing published entries into Markdown content.
     *
     * @return array{content_markdown: string, applied_links: list<array{title: string, url: string}>}
     */
    public function applyInternalLinks(
        string $markdown,
        ?string $provider = null,
        ?int $excludeEntryId = null,
    ): array {
        $trimmed = trim($markdown);
        if ($trimmed === '') {
            return ['content_markdown' => $markdown, 'applied_links' => []];
        }

        $catalog = $this->internalLinkCatalog($excludeEntryId);
        if ($catalog === []) {
            return ['content_markdown' => $markdown, 'applied_links' => []];
        }

        $candidates = array_values(array_filter(
            $catalog,
            fn (array $item): bool => ! str_contains($markdown, $item['url']),
        ));

        if ($candidates === []) {
            return ['content_markdown' => $markdown, 'applied_links' => []];
        }

        $providers = $this->availableTextProviders();
        $chosenProvider = is_string($provider) && isset($providers[$provider]) && $providers[$provider]
            ? $provider
            : null;

        if ($chosenProvider !== null) {
            $updated = $this->applyInternalLinksViaLlm($markdown, $candidates, $catalog, $chosenProvider);
        } else {
            $updated = $this->applyInternalLinksDeterministically($markdown, $candidates);
        }

        $applied = [];
        foreach ($candidates as $item) {
            if (str_contains($updated, ']('.$item['url'].')')) {
                $applied[] = [
                    'title' => $item['title'],
                    'url' => $item['url'],
                ];
            }
        }

        return [
            'content_markdown' => $updated,
            'applied_links' => $applied,
        ];
    }

    /**
     * @param  list<array{id: int, type: string, title: string, url: string, summary: string}>  $candidates
     * @param  list<array{id: int, type: string, title: string, url: string, summary: string}>  $fullCatalog
     */
    private function applyInternalLinksViaLlm(
        string $markdown,
        array $candidates,
        array $fullCatalog,
        string $provider,
    ): string {
        $catalogLines = [];
        foreach (array_slice($candidates, 0, 25) as $item) {
            $catalogLines[] = "- [{$item['title']}]({$item['url']}): {$item['summary']}";
        }

        $systemPrompt = implode("\n", [
            'You add contextual internal Markdown links to an existing article without changing its voice, headings, facts, or structure.',
            'Rules:',
            '1. Insert at most 5 natural `[anchor text](url)` links in body paragraphs (never inside `#` headings or code blocks).',
            '2. Use ONLY exact URLs from the provided Verified Internal Catalog. Never invent or alter URLs.',
            '3. Do not use em dashes.',
            '4. Return strictly JSON: { "content_markdown": "..." }',
        ]);

        $userPrompt = "Verified Internal Catalog:\n".implode("\n", $catalogLines)."\n\nExisting Markdown:\n".$markdown;
        $decoded = $this->callProviderJson($provider, $systemPrompt, $userPrompt);
        $candidateMarkdown = isset($decoded['content_markdown']) && is_string($decoded['content_markdown'])
            ? trim($decoded['content_markdown'])
            : '';

        if ($candidateMarkdown === '') {
            return $this->applyInternalLinksDeterministically($markdown, $candidates);
        }

        // Strip any newly hallucinated link not present in original markdown or verified catalog
        $allowedUrls = array_column($fullCatalog, 'url');
        if (preg_match_all('/\[[^\]]+\]\(([^)\s]+)\)/', $markdown, $existingMatches) > 0) {
            foreach ($existingMatches[1] as $existingUrl) {
                $allowedUrls[] = $existingUrl;
            }
        }

        $sanitized = preg_replace_callback(
            '/\[([^\]]+)\]\(([^)\s]+)\)/',
            fn (array $m): string => in_array($m[2], $allowedUrls, true) ? $m[0] : $m[1],
            $candidateMarkdown,
        );

        return is_string($sanitized) ? $this->scrubEmDashes($sanitized) : $markdown;
    }

    /**
     * @param  list<array{id: int, type: string, title: string, url: string, summary: string}>  $candidates
     */
    private function applyInternalLinksDeterministically(string $markdown, array $candidates): string
    {
        $lines = explode("\n", $markdown);
        $linkedCount = 0;

        foreach ($candidates as $candidate) {
            if ($linkedCount >= 5) {
                break;
            }

            $phrase = trim($candidate['title']);
            if (mb_strlen($phrase) < 4) {
                continue;
            }

            $pattern = '/(?<!\[)\b('.preg_quote($phrase, '/').')\b(?![^\[]*\])/iu';

            foreach ($lines as $idx => $line) {
                $trimmedLine = ltrim($line);
                if (
                    $trimmedLine === ''
                    || str_starts_with($trimmedLine, '#')
                    || str_starts_with($trimmedLine, '```')
                    || str_starts_with($trimmedLine, '|')
                ) {
                    continue;
                }

                if (preg_match($pattern, $line) === 1) {
                    $replaced = preg_replace($pattern, '[$1]('.$candidate['url'].')', $line, 1);
                    if (is_string($replaced) && $replaced !== $line) {
                        $lines[$idx] = $replaced;
                        $linkedCount++;
                        break;
                    }
                }
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @return array<string, mixed>
     */
    private function callProviderJson(string $provider, string $systemPrompt, string $userPrompt): array
    {
        $rawText = match ($provider) {
            'gemini' => $this->callGemini($systemPrompt, $userPrompt),
            'openai' => $this->callOpenAi($systemPrompt, $userPrompt),
            'anthropic' => $this->callAnthropic($systemPrompt, $userPrompt),
            default => throw ValidationException::withMessages([
                'provider' => __('Unsupported AI provider.'),
            ]),
        };

        return $this->decodeJsonObject($rawText, $provider);
    }

    private function callGemini(string $systemPrompt, string $userPrompt): string
    {
        $apiKey = $this->siteSettings->credential('gemini_api_key');
        if ($apiKey === null) {
            throw ValidationException::withMessages([
                'provider' => __('Google Gemini API key is not configured in Public Site Settings.'),
            ]);
        }

        $model = (string) config('jiro.ai_models.gemini_text', 'gemini-2.5-flash');
        $res = Http::timeout(45)
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'systemInstruction' => [
                    'parts' => [['text' => $systemPrompt]],
                ],
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $userPrompt]],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.4,
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if (! $res->successful()) {
            throw ValidationException::withMessages([
                'provider' => __('Gemini API request failed (HTTP :code).', ['code' => $res->status()]),
            ]);
        }

        $data = $res->json();
        $text = is_array($data) ? ($data['candidates'][0]['content']['parts'][0]['text'] ?? null) : null;

        if (! is_string($text) || trim($text) === '') {
            throw ValidationException::withMessages([
                'provider' => __('Gemini returned an empty response.'),
            ]);
        }

        return $text;
    }

    private function callOpenAi(string $systemPrompt, string $userPrompt): string
    {
        $apiKey = $this->siteSettings->credential('openai_api_key');
        if ($apiKey === null) {
            throw ValidationException::withMessages([
                'provider' => __('OpenAI API key is not configured in Public Site Settings.'),
            ]);
        }

        $model = (string) config('jiro.ai_models.openai_text', 'gpt-4o-mini');
        $res = Http::timeout(45)
            ->withToken($apiKey)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => $model,
                'temperature' => 0.4,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ]);

        if (! $res->successful()) {
            throw ValidationException::withMessages([
                'provider' => __('OpenAI API request failed (HTTP :code).', ['code' => $res->status()]),
            ]);
        }

        $data = $res->json();
        $text = is_array($data) ? ($data['choices'][0]['message']['content'] ?? null) : null;

        if (! is_string($text) || trim($text) === '') {
            throw ValidationException::withMessages([
                'provider' => __('OpenAI returned an empty response.'),
            ]);
        }

        return $text;
    }

    private function callAnthropic(string $systemPrompt, string $userPrompt): string
    {
        $apiKey = $this->siteSettings->credential('anthropic_api_key');
        if ($apiKey === null) {
            throw ValidationException::withMessages([
                'provider' => __('Anthropic API key is not configured in Public Site Settings.'),
            ]);
        }

        $model = (string) config('jiro.ai_models.anthropic_text', 'claude-3-5-sonnet-latest');
        $res = Http::timeout(45)
            ->withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => '2023-06-01',
            ])
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => $model,
                'max_tokens' => 4096,
                'temperature' => 0.4,
                'system' => $systemPrompt,
                'messages' => [
                    ['role' => 'user', 'content' => $userPrompt],
                ],
            ]);

        if (! $res->successful()) {
            throw ValidationException::withMessages([
                'provider' => __('Anthropic API request failed (HTTP :code).', ['code' => $res->status()]),
            ]);
        }

        $data = $res->json();
        $text = is_array($data) ? ($data['content'][0]['text'] ?? null) : null;

        if (! is_string($text) || trim($text) === '') {
            throw ValidationException::withMessages([
                'provider' => __('Anthropic returned an empty response.'),
            ]);
        }

        return $text;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeJsonObject(string $raw, string $provider): array
    {
        $cleaned = trim($raw);

        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/is', $cleaned, $fenceMatch) === 1) {
            $cleaned = $fenceMatch[1];
        } elseif (! str_starts_with($cleaned, '{')) {
            $firstBrace = strpos($cleaned, '{');
            $lastBrace = strrpos($cleaned, '}');
            if ($firstBrace !== false && $lastBrace !== false && $lastBrace > $firstBrace) {
                $cleaned = substr($cleaned, $firstBrace, $lastBrace - $firstBrace + 1);
            }
        }

        $decoded = json_decode($cleaned, true);
        if (! is_array($decoded)) {
            throw ValidationException::withMessages([
                'provider' => __('The :provider model returned malformed JSON. Try generating again.', ['provider' => ucfirst($provider)]),
            ]);
        }

        return $decoded;
    }

    /**
     * @param  array<string, mixed>  $raw
     * @param  array{title: string, url: string}|null  $verifiedReference
     * @param  list<array{id: int, type: string, title: string, url: string, summary: string}>  $catalog
     * @return array{
     *     title: string,
     *     slug: string,
     *     excerpt: string,
     *     tldr: string,
     *     content_markdown: string,
     *     comparison_table: array{caption: string|null, headers: list<string>, rows: list<list<string>>}|null,
     *     faqs: list<array{question: string, answer: string}>,
     *     sources: list<array{title: string, url: string, publisher?: string}>,
     *     meta_title: string,
     *     meta_description: string,
     *     cover_prompt: string
     * }
     */
    private function normalizeDraft(array $raw, ?array $verifiedReference, array $catalog): array
    {
        $title = $this->scrubEmDashes(Str::limit(trim((string) ($raw['title'] ?? 'Untitled Draft')), 200, ''));
        if ($title === '') {
            $title = 'Untitled Draft';
        }

        $rawSlug = trim((string) ($raw['slug'] ?? ''));
        $slug = Str::slug($rawSlug !== '' ? $rawSlug : $title);
        if ($slug === '') {
            $slug = 'draft-'.now()->format('YmdHis');
        }

        $excerpt = $this->scrubEmDashes(Str::limit(trim((string) ($raw['excerpt'] ?? '')), 900, ''));
        $tldr = $this->scrubEmDashes(Str::limit(trim((string) ($raw['tldr'] ?? '')), 900, ''));
        $markdown = $this->scrubEmDashes(trim((string) ($raw['content_markdown'] ?? '')));

        if ($catalog !== [] && $markdown !== '') {
            $allowedUrls = array_column($catalog, 'url');
            if ($verifiedReference !== null) {
                $allowedUrls[] = $verifiedReference['url'];
            }
            $sanitizedMd = preg_replace_callback(
                '/\[([^\]]+)\]\(([^)\s]+)\)/',
                fn (array $m): string => in_array($m[2], $allowedUrls, true) ? $m[0] : $m[1],
                $markdown,
            );
            if (is_string($sanitizedMd)) {
                $markdown = $sanitizedMd;
            }
        }

        $table = null;
        if (isset($raw['comparison_table']) && is_array($raw['comparison_table'])) {
            $rawHeaders = $raw['comparison_table']['headers'] ?? [];
            $headers = is_array($rawHeaders)
                ? array_values(array_filter(
                    array_map(fn ($h): string => $this->scrubEmDashes(trim((string) $h)), $rawHeaders),
                    fn (string $h): bool => $h !== '',
                ))
                : [];
            $rawRows = $raw['comparison_table']['rows'] ?? [];
            $rows = [];
            if ($headers !== [] && is_array($rawRows)) {
                foreach (array_slice($rawRows, 0, 20) as $row) {
                    if (! is_array($row)) {
                        continue;
                    }
                    $cells = array_map(
                        fn ($c): string => $this->scrubEmDashes(trim((string) $c)),
                        array_slice(array_values($row), 0, count($headers)),
                    );
                    if (implode('', $cells) !== '') {
                        $rows[] = array_pad($cells, count($headers), '');
                    }
                }
            }
            if ($headers !== [] && $rows !== []) {
                $cap = $this->scrubEmDashes(trim((string) ($raw['comparison_table']['caption'] ?? '')));
                $table = [
                    'caption' => $cap !== '' ? $cap : null,
                    'headers' => $headers,
                    'rows' => $rows,
                ];
            }
        }

        $faqs = [];
        if (isset($raw['faqs']) && is_array($raw['faqs'])) {
            foreach (array_slice($raw['faqs'], 0, 15) as $faq) {
                if (! is_array($faq)) {
                    continue;
                }
                $q = $this->scrubEmDashes(trim((string) ($faq['question'] ?? '')));
                $a = $this->scrubEmDashes(trim((string) ($faq['answer'] ?? '')));
                if ($q !== '' && $a !== '') {
                    $faqs[] = ['question' => $q, 'answer' => $a];
                }
            }
        }

        $sources = [];
        if ($verifiedReference !== null) {
            $sources[] = [
                'title' => $this->scrubEmDashes($verifiedReference['title']),
                'url' => $verifiedReference['url'],
            ];
        } elseif (isset($raw['sources']) && is_array($raw['sources'])) {
            foreach (array_slice($raw['sources'], 0, 10) as $src) {
                if (! is_array($src)) {
                    continue;
                }
                $sTitle = $this->scrubEmDashes(trim((string) ($src['title'] ?? '')));
                $sUrl = trim((string) ($src['url'] ?? ''));
                $sPub = $this->scrubEmDashes(trim((string) ($src['publisher'] ?? '')));
                $scheme = strtolower((string) parse_url($sUrl, PHP_URL_SCHEME));
                if ($sTitle !== '' && in_array($scheme, ['http', 'https'], true)) {
                    $entry = ['title' => $sTitle, 'url' => $sUrl];
                    if ($sPub !== '') {
                        $entry['publisher'] = $sPub;
                    }
                    $sources[] = $entry;
                }
            }
        }

        $metaTitle = $this->scrubEmDashes(Str::limit(trim((string) ($raw['meta_title'] ?? $title)), 160, ''));
        $metaDesc = $this->scrubEmDashes(Str::limit(trim((string) ($raw['meta_description'] ?? ($tldr !== '' ? $tldr : $excerpt))), 320, ''));
        $coverPrompt = trim((string) ($raw['cover_prompt'] ?? "Editorial cover image illustrating {$title}, clean natural lighting, no text"));

        return [
            'title' => $title,
            'slug' => $slug,
            'excerpt' => $excerpt,
            'tldr' => $tldr,
            'content_markdown' => $markdown,
            'comparison_table' => $table,
            'faqs' => $faqs,
            'sources' => $sources,
            'meta_title' => $metaTitle,
            'meta_description' => $metaDesc,
            'cover_prompt' => $coverPrompt,
        ];
    }

    private function scrubEmDashes(string $text): string
    {
        $emDash = "\u{2014}";

        return str_replace([" {$emDash} ", $emDash], [', ', ', '], $text);
    }
}
