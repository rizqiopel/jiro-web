<?php

namespace App\Models\Madrasah;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MadrasahApplicant extends Model
{
    protected $table = 'madrasah_applicants';

    /** @var list<string> */
    public const STATUSES = ['new', 'reviewed', 'accepted', 'archived'];

    protected $fillable = [
        'admission_id',
        'unit_id',
        'student_name',
        'guardian_name',
        'whatsapp_number',
        'email',
        'previous_school',
        'notes',
        'status',
    ];

    /** @return BelongsTo<MadrasahAdmission, $this> */
    public function admission(): BelongsTo
    {
        return $this->belongsTo(MadrasahAdmission::class, 'admission_id');
    }

    /** @return BelongsTo<MadrasahUnit, $this> */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(MadrasahUnit::class, 'unit_id');
    }
}
