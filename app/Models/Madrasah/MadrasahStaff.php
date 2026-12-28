<?php

namespace App\Models\Madrasah;

use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MadrasahStaff extends Model
{
    protected $table = 'madrasah_staff';

    /** @var list<string> */
    public const GROUPS = ['yayasan', 'pimpinan', 'guru', 'staf_tu'];

    protected $fillable = [
        'name',
        'position',
        'group_type',
        'unit_id',
        'subject_or_role',
        'bio',
        'photo_media_id',
        'sort_order',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<MadrasahUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(MadrasahUnit::class, 'unit_id');
    }

    /** @return BelongsTo<Media, $this> */
    public function photoMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_media_id');
    }
}
