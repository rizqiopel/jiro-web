<?php

namespace App\Models\Madrasah;

use App\Contracts\LlmIndexable;
use App\Contracts\Seoable;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property list<array{bank: string, account_number: string, account_name: string}>|null $bank_accounts
 */
class MadrasahDonationProgram extends Model implements LlmIndexable, Seoable
{
    protected $table = 'madrasah_donation_programs';

    protected $fillable = [
        'title',
        'slug',
        'summary',
        'description_markdown',
        'bank_accounts',
        'qris_media_id',
        'whatsapp_confirmation',
        'is_active',
        'sort_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'bank_accounts' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Media, $this> */
    public function qrisMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'qris_media_id');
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

    public function whatsappUrl(?string $fallbackNumber = null): ?string
    {
        $raw = $this->whatsapp_confirmation ?: $fallbackNumber;
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $raw);
        if (! is_string($digits) || $digits === '') {
            return null;
        }

        $text = rawurlencode("Assalamualaikum, saya ingin mengonfirmasi donasi untuk program {$this->title}.");

        return "https://wa.me/{$digits}?text={$text}";
    }

    public function publicUrl(): string
    {
        return route('public.madrasah.donations.index').'#'.$this->slug;
    }

    public function seoTitle(): string
    {
        return $this->title;
    }

    public function seoDescription(): string
    {
        if (is_string($this->summary) && trim($this->summary) !== '') {
            return Str::limit(trim($this->summary), 160);
        }

        return $this->title;
    }

    public function seoCanonicalUrl(): string
    {
        return route('public.madrasah.donations.index');
    }

    public function seoImageUrl(): ?string
    {
        return $this->qrisMedia ? url($this->qrisMedia->url) : null;
    }

    public function seoSchemaType(): string
    {
        return 'WebPage';
    }

    public function seoShouldIndex(): bool
    {
        return $this->is_active;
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
        if (is_string($this->summary) && trim($this->summary) !== '') {
            $parts[] = trim($this->summary);
        }
        if (is_string($this->description_markdown) && trim($this->description_markdown) !== '') {
            $parts[] = trim($this->description_markdown);
        }
        if (is_array($this->bank_accounts) && $this->bank_accounts !== []) {
            $lines = ['## Rekening Resmi'];
            foreach ($this->bank_accounts as $acc) {
                $lines[] = "- {$acc['bank']}: {$acc['account_number']} a.n. {$acc['account_name']}";
            }
            $parts[] = implode("\n", $lines);
        }

        return implode("\n\n", $parts);
    }
}
