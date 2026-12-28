<?php

namespace App\Models\Madrasah;

use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property list<array{title: string, description: string}>|null $flow_steps
 * @property list<string>|null $requirements
 */
class MadrasahAdmission extends Model
{
    protected $table = 'madrasah_admissions';

    /** @var list<string> */
    public const MODES = ['whatsapp', 'form', 'hybrid'];

    protected $fillable = [
        'academic_year',
        'is_open',
        'headline',
        'summary',
        'registration_mode',
        'committee_whatsapp',
        'brochure_media_id',
        'flow_steps',
        'requirements',
        'schedule_notes',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'flow_steps' => 'array',
            'requirements' => 'array',
        ];
    }

    /** @return BelongsTo<Media, $this> */
    public function brochureMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'brochure_media_id');
    }

    /** @return HasMany<MadrasahApplicant, $this> */
    public function applicants(): HasMany
    {
        return $this->hasMany(MadrasahApplicant::class, 'admission_id');
    }

    public static function current(): self
    {
        $year = (int) now()->format('Y');

        return self::query()->firstOrCreate(
            ['id' => 1],
            [
                'academic_year' => "{$year}/".($year + 1),
                'is_open' => false,
                'headline' => null,
                'summary' => null,
                'registration_mode' => 'hybrid',
                'committee_whatsapp' => null,
                'flow_steps' => [],
                'requirements' => [],
            ],
        );
    }

    public function whatsappUrl(?string $fallbackNumber = null): ?string
    {
        $raw = $this->committee_whatsapp ?: $fallbackNumber;
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $digits = preg_replace('/[^0-9]/', '', $raw);
        if (! is_string($digits) || $digits === '') {
            return null;
        }

        $text = rawurlencode("Assalamualaikum, saya ingin menanyakan informasi PPDB Tahun Ajaran {$this->academic_year}.");

        return "https://wa.me/{$digits}?text={$text}";
    }
}
