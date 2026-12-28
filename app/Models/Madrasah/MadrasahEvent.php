<?php

namespace App\Models\Madrasah;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 */
class MadrasahEvent extends Model
{
    protected $table = 'madrasah_events';

    /** @var list<string> */
    public const CATEGORIES = ['akademik', 'kegiatan', 'libur', 'ppdb', 'umum'];

    protected $fillable = [
        'title',
        'slug',
        'category',
        'location',
        'starts_at',
        'ends_at',
        'description',
        'is_published',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_published' => 'boolean',
        ];
    }
}
