<?php

namespace App\Models\Madrasah;

use App\Contracts\LlmIndexable;
use App\Contracts\Seoable;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property Carbon|null $event_date
 */
class MadrasahAlbum extends Model implements LlmIndexable, Seoable
{
    protected $table = 'madrasah_albums';

    protected $fillable = [
        'title',
        'slug',
        'description',
        'event_date',
        'cover_media_id',
        'is_published',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'is_published' => 'boolean',
        ];
    }

    /** @return BelongsTo<Media, $this> */
    public function coverMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    /** @return HasMany<MadrasahAlbumItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(MadrasahAlbumItem::class, 'album_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function publicUrl(): string
    {
        return route('public.madrasah.albums.show', ['slug' => $this->slug]);
    }

    public function seoTitle(): string
    {
        return $this->title;
    }

    public function seoDescription(): string
    {
        if (is_string($this->description) && trim($this->description) !== '') {
            return Str::limit(trim($this->description), 160);
        }

        return $this->title;
    }

    public function seoCanonicalUrl(): string
    {
        return $this->publicUrl();
    }

    public function seoImageUrl(): ?string
    {
        return $this->coverMedia ? url($this->coverMedia->url) : null;
    }

    public function seoSchemaType(): string
    {
        return 'ImageGallery';
    }

    public function seoShouldIndex(): bool
    {
        return $this->is_published;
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
        if ($this->event_date !== null) {
            $parts[] = 'Tanggal Kegiatan: '.$this->event_date->format('Y-m-d');
        }
        if (is_string($this->description) && trim($this->description) !== '') {
            $parts[] = trim($this->description);
        }

        return implode("\n\n", $parts);
    }
}
