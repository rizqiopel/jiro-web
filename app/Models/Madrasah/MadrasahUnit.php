<?php

namespace App\Models\Madrasah;

use App\Contracts\LlmIndexable;
use App\Contracts\Seoable;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property list<string>|null $featured_programs
 * @property list<string>|null $facilities
 */
class MadrasahUnit extends Model implements LlmIndexable, Seoable
{
    protected $table = 'madrasah_units';

    /** @var list<string> */
    public const LEVELS = ['RA', 'MI', 'MTs', 'MA', 'Pondok', 'TPQ', 'Lainnya'];

    protected $fillable = [
        'name',
        'slug',
        'level',
        'accreditation',
        'headmaster',
        'summary',
        'description_markdown',
        'featured_programs',
        'facilities',
        'hero_media_id',
        'sort_order',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'featured_programs' => 'array',
            'facilities' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Media, $this> */
    public function heroMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'hero_media_id');
    }

    /** @return HasMany<MadrasahStaff, $this> */
    public function staff(): HasMany
    {
        return $this->hasMany(MadrasahStaff::class, 'unit_id');
    }

    public function renderedDescriptionHtml(): string
    {
        $markdown = is_string($this->description_markdown) ? trim($this->description_markdown) : '';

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
        return route('public.madrasah.units.show', ['slug' => $this->slug]);
    }

    public function seoTitle(): string
    {
        return $this->name;
    }

    public function seoDescription(): string
    {
        if (is_string($this->summary) && trim($this->summary) !== '') {
            return Str::limit(trim($this->summary), 160);
        }

        return Str::limit(trim(strip_tags($this->renderedDescriptionHtml())), 160) ?: $this->name;
    }

    public function seoCanonicalUrl(): string
    {
        return $this->publicUrl();
    }

    public function seoImageUrl(): ?string
    {
        return $this->heroMedia ? url($this->heroMedia->url) : null;
    }

    public function seoSchemaType(): string
    {
        return 'EducationalOrganization';
    }

    public function seoShouldIndex(): bool
    {
        return $this->is_active;
    }

    public function llmTitle(): string
    {
        return "{$this->name} ({$this->level})";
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

        $meta = ["Jenjang: {$this->level}"];
        if (is_string($this->accreditation) && $this->accreditation !== '') {
            $meta[] = "Akreditasi: {$this->accreditation}";
        }
        if (is_string($this->headmaster) && $this->headmaster !== '') {
            $meta[] = "Kepala Unit: {$this->headmaster}";
        }
        $parts[] = implode(' | ', $meta);

        if (is_string($this->summary) && trim($this->summary) !== '') {
            $parts[] = trim($this->summary);
        }

        if (is_string($this->description_markdown) && trim($this->description_markdown) !== '') {
            $parts[] = trim($this->description_markdown);
        }

        if (is_array($this->featured_programs) && $this->featured_programs !== []) {
            $lines = ['## Program Unggulan'];
            foreach ($this->featured_programs as $program) {
                $lines[] = '- '.trim($program);
            }
            $parts[] = implode("\n", $lines);
        }

        if (is_array($this->facilities) && $this->facilities !== []) {
            $lines = ['## Fasilitas'];
            foreach ($this->facilities as $facility) {
                $lines[] = '- '.trim($facility);
            }
            $parts[] = implode("\n", $lines);
        }

        return implode("\n\n", $parts);
    }
}
