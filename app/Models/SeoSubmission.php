<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeoSubmission extends Model
{
    protected $fillable = [
        'url',
        'provider',
        'trigger',
        'status',
        'http_code',
        'message',
        'entry_id',
        'submitted_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'http_code' => 'integer',
        ];
    }

    /** @return BelongsTo<Entry, $this> */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class);
    }

    /** @return BelongsTo<User, $this> */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
