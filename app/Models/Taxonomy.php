<?php

namespace App\Models;

use App\Contracts\LlmIndexable;
use App\Contracts\Seoable;
use Database\Factories\TaxonomyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Taxonomy extends Model implements LlmIndexable, Seoable
{
    /** @use HasFactory<TaxonomyFactory> */
    use HasFactory;

    public const TYPE_CATEGORY = 'category';

    public const TYPE_TAG = 'tag';

    protected $fillable = [
        'type',
        'name',
        'slug',
        'description',
        'parent_id',
        'meta_title',
        'meta_description',
    ];

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<self, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return BelongsToMany<Entry, $this> */
    public function entries(): BelongsToMany
    {
        return $this->belongsToMany(Entry::class, 'entry_taxonomy');
    }

    public function publicUrl(): string
    {
        return $this->type === self::TYPE_CATEGORY
            ? route('public.categories.show', ['slug' => $this->slug])
            : route('public.tags.show', ['slug' => $this->slug]);
    }

    public function seoTitle(): string
    {
        return (is_string($this->meta_title) && $this->meta_title !== '') ? $this->meta_title : $this->name;
    }

    public function seoDescription(): string
    {
        if (is_string($this->meta_description) && $this->meta_description !== '') {
            return $this->meta_description;
        }

        return is_string($this->description) ? $this->description : '';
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
        return 'CollectionPage';
    }

    public function seoShouldIndex(): bool
    {
        return true;
    }

    public function llmTitle(): string
    {
        return $this->name;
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
        return $this->seoDescription();
    }
}
