<?php

namespace App\Models;

use App\Contracts\LlmIndexable;
use App\Contracts\Seoable;
use Database\Factories\EntryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property Carbon|null $published_at
 * @property Carbon|null $last_indexed_at
 * @property array{caption?: string, headers?: list<string>, rows?: list<list<string>>}|null $comparison_table
 * @property list<array{question: string, answer: string}>|null $faqs
 * @property list<array{title: string, url: string, publisher?: string}>|null $sources
 */
class Entry extends Model implements LlmIndexable, Seoable
{
    /** @use HasFactory<EntryFactory> */
    use HasFactory;

    public const TYPE_POST = 'post';

    public const TYPE_PAGE = 'page';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_PUBLISHED = 'published';

    /** @var list<string> */
    public const RESERVED_PAGE_SLUGS = [
        'admin',
        'api',
        'blog',
        'kategori',
        'tag',
        'up',
        'preferences',
        'uploads',
        'storage',
        'theme-assets',
        'robots.txt',
        'sitemap.xml',
        'sitemap-live.xml',
        'llms.txt',
        'llms-full.txt',
        'unit',
        'guru-staf',
        'pengumuman',
        'agenda',
        'ppdb',
        'galeri',
        'donasi',
        'login',
        'logout',
        'register',
    ];

    protected $fillable = [
        'type',
        'title',
        'slug',
        'excerpt',
        'tldr',
        'content_markdown',
        'comparison_table',
        'faqs',
        'sources',
        'page_template',
        'status',
        'is_pinned',
        'published_at',
        'author_id',
        'primary_category_id',
        'featured_media_id',
        'meta_title',
        'meta_description',
        'canonical_url',
        'og_media_id',
        'schema_type',
        'noindex',
        'last_indexed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'comparison_table' => 'array',
            'faqs' => 'array',
            'sources' => 'array',
            'is_pinned' => 'boolean',
            'noindex' => 'boolean',
            'published_at' => 'datetime',
            'last_indexed_at' => 'datetime',
        ];
    }

    /**
     * Entries visible on the public website, including scheduled items whose timestamp has arrived.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePubliclyVisible(Builder $query): Builder
    {
        $now = now();

        return $query->where(function (Builder $outer) use ($now): void {
            $outer->where(function (Builder $published) use ($now): void {
                $published->where('status', self::STATUS_PUBLISHED)
                    ->where(function (Builder $timing) use ($now): void {
                        $timing->whereNull('published_at')
                            ->orWhere('published_at', '<=', $now);
                    });
            })->orWhere(function (Builder $scheduled) use ($now): void {
                $scheduled->where('status', self::STATUS_SCHEDULED)
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', $now);
            });
        });
    }

    public function isPubliclyVisible(): bool
    {
        if ($this->status === self::STATUS_PUBLISHED) {
            return $this->published_at === null || $this->published_at->lte(now());
        }

        if ($this->status === self::STATUS_SCHEDULED) {
            return $this->published_at !== null && $this->published_at->lte(now());
        }

        return false;
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return BelongsTo<Taxonomy, $this> */
    public function primaryCategory(): BelongsTo
    {
        return $this->belongsTo(Taxonomy::class, 'primary_category_id');
    }

    /** @return BelongsTo<Media, $this> */
    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_media_id');
    }

    /** @return BelongsTo<Media, $this> */
    public function ogMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_media_id');
    }

    /** @return BelongsToMany<Taxonomy, $this> */
    public function taxonomies(): BelongsToMany
    {
        return $this->belongsToMany(Taxonomy::class, 'entry_taxonomy');
    }

    /** @return BelongsToMany<Taxonomy, $this> */
    public function categories(): BelongsToMany
    {
        return $this->taxonomies()->where('taxonomies.type', Taxonomy::TYPE_CATEGORY);
    }

    /** @return BelongsToMany<Taxonomy, $this> */
    public function tags(): BelongsToMany
    {
        return $this->taxonomies()->where('taxonomies.type', Taxonomy::TYPE_TAG);
    }

    public function renderedBodyHtml(): string
    {
        $markdown = is_string($this->content_markdown) ? trim($this->content_markdown) : '';

        if ($markdown === '') {
            return '';
        }

        return Str::markdown($markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }

    public function publicUrl(): string
    {
        return $this->type === self::TYPE_POST
            ? route('public.posts.show', ['slug' => $this->slug])
            : route('public.pages.show', ['slug' => $this->slug]);
    }

    public function seoTitle(): string
    {
        return (is_string($this->meta_title) && $this->meta_title !== '') ? $this->meta_title : $this->title;
    }

    public function seoDescription(): string
    {
        if (is_string($this->meta_description) && $this->meta_description !== '') {
            return $this->meta_description;
        }

        if (is_string($this->tldr) && $this->tldr !== '') {
            return Str::limit(trim($this->tldr), 160);
        }

        if (is_string($this->excerpt) && $this->excerpt !== '') {
            return Str::limit(trim($this->excerpt), 160);
        }

        return Str::limit(trim(strip_tags($this->renderedBodyHtml())), 160);
    }

    public function seoCanonicalUrl(): string
    {
        if (is_string($this->canonical_url) && $this->canonical_url !== '') {
            return $this->canonical_url;
        }

        return $this->publicUrl();
    }

    public function seoImageUrl(): ?string
    {
        $media = $this->ogMedia ?? $this->featuredMedia;

        return $media ? url($media->url) : null;
    }

    public function seoSchemaType(): string
    {
        if (is_string($this->schema_type) && $this->schema_type !== '') {
            return $this->schema_type;
        }

        return $this->type === self::TYPE_POST ? 'BlogPosting' : 'WebPage';
    }

    public function seoShouldIndex(): bool
    {
        return ! $this->noindex && $this->isPubliclyVisible();
    }

    public function llmTitle(): string
    {
        return $this->title;
    }

    public function llmUrl(): string
    {
        return $this->publicUrl();
    }

    public function llmSummary(): string
    {
        if (is_string($this->tldr) && trim($this->tldr) !== '') {
            return trim($this->tldr);
        }

        return $this->seoDescription();
    }

    public function llmMarkdownBody(): string
    {
        $parts = [];

        if (is_string($this->tldr) && trim($this->tldr) !== '') {
            $parts[] = "**Ringkasan (TL;DR):**\n".trim($this->tldr);
        }

        if (is_string($this->content_markdown) && trim($this->content_markdown) !== '') {
            $parts[] = trim($this->content_markdown);
        }

        $table = $this->comparison_table;
        if (is_array($table) && ! empty($table['headers']) && ! empty($table['rows'])) {
            $headers = array_map(fn (string $cell): string => str_replace('|', '\\|', trim($cell)), $table['headers']);
            $divider = array_fill(0, count($headers), '---');
            $lines = [
                '| '.implode(' | ', $headers).' |',
                '| '.implode(' | ', $divider).' |',
            ];
            foreach ($table['rows'] as $row) {
                $cells = array_map(fn (string $cell): string => str_replace('|', '\\|', trim($cell)), $row);
                $lines[] = '| '.implode(' | ', array_pad($cells, count($headers), '')).' |';
            }
            $parts[] = implode("\n", $lines);
        }

        $faqs = $this->faqs;
        if (is_array($faqs) && $faqs !== []) {
            $faqLines = ['## FAQ'];
            foreach ($faqs as $faq) {
                if (! empty($faq['question']) && ! empty($faq['answer'])) {
                    $faqLines[] = '### '.trim($faq['question'])."\n".trim($faq['answer']);
                }
            }
            if (count($faqLines) > 1) {
                $parts[] = implode("\n\n", $faqLines);
            }
        }

        $sources = $this->sources;
        if (is_array($sources) && $sources !== []) {
            $sourceLines = ['## Sumber Referensi'];
            foreach ($sources as $source) {
                if (! empty($source['title']) && ! empty($source['url'])) {
                    $sourceLines[] = '- ['.trim($source['title']).']('.trim($source['url']).')';
                }
            }
            if (count($sourceLines) > 1) {
                $parts[] = implode("\n", $sourceLines);
            }
        }

        return implode("\n\n", $parts);
    }
}
