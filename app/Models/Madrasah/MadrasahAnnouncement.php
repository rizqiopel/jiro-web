<?php

namespace App\Models\Madrasah;

use App\Contracts\LlmIndexable;
use App\Contracts\Seoable;
use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property Carbon|null $published_at
 */
class MadrasahAnnouncement extends Model implements LlmIndexable, Seoable
{
    protected $table = 'madrasah_announcements';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content_markdown',
        'attachment_media_id',
        'is_pinned',
        'status',
        'published_at',
        'author_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PUBLISHED)
            ->where(function (Builder $timing): void {
                $timing->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    /** @return BelongsTo<Media, $this> */
    public function attachmentMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'attachment_media_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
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
        return route('public.madrasah.announcements.show', ['slug' => $this->slug]);
    }

    public function seoTitle(): string
    {
        return $this->title;
    }

    public function seoDescription(): string
    {
        if (is_string($this->excerpt) && trim($this->excerpt) !== '') {
            return Str::limit(trim($this->excerpt), 160);
        }

        return Str::limit(trim(strip_tags($this->renderedBodyHtml())), 160) ?: $this->title;
    }

    public function seoCanonicalUrl(): string
    {
        return $this->publicUrl();
    }

    public function seoImageUrl(): ?string
    {
        return null;
    }

    public function seoSchemaType(): string
    {
        return 'NewsArticle';
    }

    public function seoShouldIndex(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && ($this->published_at === null || $this->published_at->lte(now()));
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
        return $this->seoDescription();
    }

    public function llmMarkdownBody(): string
    {
        $parts = [];

        if (is_string($this->excerpt) && trim($this->excerpt) !== '') {
            $parts[] = trim($this->excerpt);
        }

        if (is_string($this->content_markdown) && trim($this->content_markdown) !== '') {
            $parts[] = trim($this->content_markdown);
        }

        if ($this->attachmentMedia !== null) {
            $parts[] = 'Lampiran Resmi: ['.($this->attachmentMedia->original_name).']('.url($this->attachmentMedia->url).')';
        }

        return implode("\n\n", $parts);
    }
}
