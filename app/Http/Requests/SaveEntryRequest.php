<?php

namespace App\Http\Requests;

use App\Models\Entry;
use App\Models\Taxonomy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveEntryRequest extends FormRequest
{
    public function entryType(): string
    {
        return $this->routeIs('pages.*') ? Entry::TYPE_PAGE : Entry::TYPE_POST;
    }

    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null) {
            return false;
        }

        /** @var Entry|null $entry */
        $entry = $this->route('post') ?? $this->route('page');

        $canSave = $entry === null
            ? $user->can('entries.create')
            : $user->can('entries.update');

        if (! $canSave) {
            return false;
        }

        $requestedStatus = (string) $this->input('status', Entry::STATUS_DRAFT);
        $requiresPublishRight = in_array($requestedStatus, [Entry::STATUS_PUBLISHED, Entry::STATUS_SCHEDULED], true);

        if ($requiresPublishRight && ! $user->can('entry:publish')) {
            return false;
        }

        if ($entry !== null && $entry->status === Entry::STATUS_PUBLISHED && $requestedStatus !== Entry::STATUS_PUBLISHED && ! $user->can('entry:publish')) {
            return false;
        }

        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawSlug = trim((string) $this->input('slug', ''));
        $rawTitle = trim((string) $this->input('title', ''));
        $slug = Str::slug($rawSlug !== '' ? $rawSlug : $rawTitle);

        $this->merge([
            'slug' => $slug,
            'is_pinned' => $this->boolean('is_pinned'),
            'noindex' => $this->boolean('noindex'),
        ]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $type = $this->entryType();
        /** @var Entry|null $entry */
        $entry = $this->route('post') ?? $this->route('page');

        $slugRules = [
            'required',
            'string',
            'max:190',
            'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
            Rule::unique('entries', 'slug')
                ->where('type', $type)
                ->ignore($entry?->id),
        ];

        if ($type === Entry::TYPE_PAGE) {
            $slugRules[] = Rule::notIn(Entry::RESERVED_PAGE_SLUGS);
        }

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => $slugRules,
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'tldr' => ['nullable', 'string', 'max:1000'],
            'content_markdown' => ['nullable', 'string', 'max:200000'],
            'comparison_table' => ['nullable', 'array'],
            'comparison_table.caption' => ['nullable', 'string', 'max:200'],
            'comparison_table.headers' => ['nullable', 'array', 'max:10'],
            'comparison_table.headers.*' => ['required', 'string', 'max:120'],
            'comparison_table.rows' => ['nullable', 'array', 'max:50'],
            'comparison_table.rows.*' => ['required', 'array', 'max:10'],
            'comparison_table.rows.*.*' => ['nullable', 'string', 'max:500'],
            'faqs' => ['nullable', 'array', 'max:30'],
            'faqs.*.question' => ['nullable', 'string', 'max:300'],
            'faqs.*.answer' => ['nullable', 'string', 'max:3000'],
            'sources' => ['nullable', 'array', 'max:30'],
            'sources.*.title' => ['nullable', 'string', 'max:255'],
            'sources.*.url' => ['nullable', 'string', 'url:http,https', 'max:1000'],
            'sources.*.publisher' => ['nullable', 'string', 'max:160'],
            'page_template' => ['nullable', 'string', Rule::in(['default', 'full-width', 'contact'])],
            'status' => ['required', 'string', Rule::in([Entry::STATUS_DRAFT, Entry::STATUS_SCHEDULED, Entry::STATUS_PUBLISHED])],
            'is_pinned' => ['boolean'],
            'published_at' => [
                'nullable',
                'date',
                Rule::requiredIf(fn (): bool => $this->input('status') === Entry::STATUS_SCHEDULED),
            ],
            'primary_category_id' => [
                'nullable',
                'integer',
                Rule::exists('taxonomies', 'id')->where('type', Taxonomy::TYPE_CATEGORY),
            ],
            'category_ids' => ['nullable', 'array', 'max:20'],
            'category_ids.*' => [
                'integer',
                Rule::exists('taxonomies', 'id')->where('type', Taxonomy::TYPE_CATEGORY),
            ],
            'tag_ids' => ['nullable', 'array', 'max:30'],
            'tag_ids.*' => [
                'integer',
                Rule::exists('taxonomies', 'id')->where('type', Taxonomy::TYPE_TAG),
            ],
            'featured_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'canonical_url' => ['nullable', 'string', 'url:http,https', 'max:500'],
            'og_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'schema_type' => [
                'nullable',
                'string',
                Rule::in(['BlogPosting', 'Article', 'NewsArticle', 'WebPage', 'AboutPage', 'ContactPage', 'CreativeWork']),
            ],
            'noindex' => ['boolean'],
        ];
    }

    /** @return array<string, mixed> */
    public function normalizedEntryAttributes(?Entry $existing = null): array
    {
        $validated = $this->validated();
        $type = $this->entryType();
        $status = (string) $validated['status'];
        $publishedAt = $validated['published_at'] ?? $existing?->published_at;

        if ($status === Entry::STATUS_PUBLISHED && empty($publishedAt)) {
            $publishedAt = now();
        } elseif ($status === Entry::STATUS_DRAFT) {
            $publishedAt = null;
        }

        $table = null;
        if (isset($validated['comparison_table']) && is_array($validated['comparison_table'])) {
            $rawHeaders = $validated['comparison_table']['headers'] ?? [];
            $headers = is_array($rawHeaders)
                ? array_values(array_filter(array_map(fn ($h): string => trim((string) $h), $rawHeaders), fn (string $h): bool => $h !== ''))
                : [];

            $rawRows = $validated['comparison_table']['rows'] ?? [];
            $rows = [];
            if ($headers !== [] && is_array($rawRows)) {
                foreach ($rawRows as $rawRow) {
                    if (! is_array($rawRow)) {
                        continue;
                    }
                    $cells = array_map(fn ($c): string => trim((string) $c), array_slice($rawRow, 0, count($headers)));
                    if (implode('', $cells) !== '') {
                        $rows[] = array_pad($cells, count($headers), '');
                    }
                }
            }

            if ($headers !== [] && $rows !== []) {
                $caption = trim((string) ($validated['comparison_table']['caption'] ?? ''));
                $table = [
                    'caption' => $caption !== '' ? $caption : null,
                    'headers' => $headers,
                    'rows' => $rows,
                ];
            }
        }

        $faqs = [];
        if (isset($validated['faqs']) && is_array($validated['faqs'])) {
            foreach ($validated['faqs'] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $q = trim((string) ($item['question'] ?? ''));
                $a = trim((string) ($item['answer'] ?? ''));
                if ($q !== '' && $a !== '') {
                    $faqs[] = ['question' => $q, 'answer' => $a];
                }
            }
        }

        $sources = [];
        if (isset($validated['sources']) && is_array($validated['sources'])) {
            foreach ($validated['sources'] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $title = trim((string) ($item['title'] ?? ''));
                $url = trim((string) ($item['url'] ?? ''));
                $publisher = trim((string) ($item['publisher'] ?? ''));
                if ($title !== '' && $url !== '') {
                    $sourceRow = ['title' => $title, 'url' => $url];
                    if ($publisher !== '') {
                        $sourceRow['publisher'] = $publisher;
                    }
                    $sources[] = $sourceRow;
                }
            }
        }

        return [
            'type' => $type,
            'title' => trim((string) $validated['title']),
            'slug' => (string) $validated['slug'],
            'excerpt' => $this->nullIfBlank($validated['excerpt'] ?? null),
            'tldr' => $this->nullIfBlank($validated['tldr'] ?? null),
            'content_markdown' => $this->nullIfBlank($validated['content_markdown'] ?? null),
            'comparison_table' => $table,
            'faqs' => $faqs !== [] ? $faqs : null,
            'sources' => $sources !== [] ? $sources : null,
            'page_template' => $type === Entry::TYPE_PAGE ? (string) ($validated['page_template'] ?? 'default') : 'default',
            'status' => $status,
            'is_pinned' => $type === Entry::TYPE_POST && (bool) ($validated['is_pinned'] ?? false),
            'published_at' => $publishedAt,
            'primary_category_id' => $type === Entry::TYPE_POST ? ($validated['primary_category_id'] ?? null) : null,
            'featured_media_id' => $validated['featured_media_id'] ?? null,
            'meta_title' => $this->nullIfBlank($validated['meta_title'] ?? null),
            'meta_description' => $this->nullIfBlank($validated['meta_description'] ?? null),
            'canonical_url' => $this->nullIfBlank($validated['canonical_url'] ?? null),
            'og_media_id' => $validated['og_media_id'] ?? null,
            'schema_type' => $this->nullIfBlank($validated['schema_type'] ?? null),
            'noindex' => (bool) ($validated['noindex'] ?? false),
        ];
    }

    /** @return list<int> */
    public function normalizedTaxonomyIds(): array
    {
        if ($this->entryType() !== Entry::TYPE_POST) {
            return [];
        }

        $validated = $this->validated();
        $ids = [];

        foreach (['category_ids', 'tag_ids'] as $field) {
            if (isset($validated[$field]) && is_array($validated[$field])) {
                foreach ($validated[$field] as $id) {
                    $ids[] = (int) $id;
                }
            }
        }

        if (! empty($validated['primary_category_id'])) {
            $ids[] = (int) $validated['primary_category_id'];
        }

        $unique = array_values(array_unique($ids));
        sort($unique);

        return $unique;
    }

    private function nullIfBlank(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed !== '' ? $trimmed : null;
    }
}
