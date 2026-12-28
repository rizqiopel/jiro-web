<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string, string|null>|null $public_values
 * @property array<string, string|null>|null $encrypted_credentials
 */
class SiteSetting extends Model
{
    protected $fillable = [
        'public_values',
        'encrypted_credentials',
        'revision',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'public_values' => 'array',
            'encrypted_credentials' => 'encrypted:array',
            'revision' => 'integer',
        ];
    }
}
