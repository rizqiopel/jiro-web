<?php

namespace App\Models;

use Database\Factories\MediaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property array<string, array{path?: string, width?: int, height?: int, mime_type?: string}>|null $variants
 * @property-read string $url
 * @property-read string|null $thumb_url
 * @property-read bool $is_image
 */
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasFactory;

    protected $table = 'media';

    protected $fillable = [
        'disk',
        'directory',
        'filename',
        'original_name',
        'path',
        'mime_type',
        'extension',
        'size',
        'width',
        'height',
        'variants',
        'alt_text',
        'caption',
        'source',
        'source_url',
        'attribution',
        'uploaded_by',
    ];

    /** @var list<string> */
    protected $appends = [
        'url',
        'thumb_url',
        'is_image',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'variants' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getUrlAttribute(): string
    {
        $diskName = $this->disk !== '' ? $this->disk : 'uploads';

        return Storage::disk($diskName)->url($this->path);
    }

    public function getThumbUrlAttribute(): ?string
    {
        $diskName = $this->disk !== '' ? $this->disk : 'uploads';
        $variants = $this->variants;

        if (is_array($variants) && isset($variants['thumb']['path']) && $variants['thumb']['path'] !== '') {
            return Storage::disk($diskName)->url($variants['thumb']['path']);
        }

        return $this->is_image ? $this->url : null;
    }

    public function getIsImageAttribute(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }
}
