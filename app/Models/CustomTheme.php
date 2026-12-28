<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string, mixed> $tokens
 */
class CustomTheme extends Model
{
    protected $table = 'custom_themes';

    protected $fillable = [
        'slug',
        'name',
        'description',
        'base_theme_slug',
        'tokens',
        'custom_css',
        'created_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'tokens' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
