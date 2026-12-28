<?php

namespace App\Models\Madrasah;

use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MadrasahAlbumItem extends Model
{
    protected $table = 'madrasah_album_items';

    public const TYPE_PHOTO = 'photo';

    public const TYPE_YOUTUBE = 'youtube';

    protected $fillable = [
        'album_id',
        'type',
        'media_id',
        'youtube_url',
        'caption',
        'sort_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<MadrasahAlbum, $this> */
    public function album(): BelongsTo
    {
        return $this->belongsTo(MadrasahAlbum::class, 'album_id');
    }

    /** @return BelongsTo<Media, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    public function youtubeEmbedUrl(): ?string
    {
        if (! is_string($this->youtube_url) || trim($this->youtube_url) === '') {
            return null;
        }

        $id = self::extractYoutubeId($this->youtube_url);

        return $id !== null ? "https://www.youtube-nocookie.com/embed/{$id}" : null;
    }

    public static function extractYoutubeId(string $url): ?string
    {
        $trimmed = trim($url);
        $patterns = [
            '~^https?://(?:www\.)?youtube\.com/watch\?(?:[^#]*&)?v=([a-zA-Z0-9_-]{11})~',
            '~^https?://(?:www\.)?youtu\.be/([a-zA-Z0-9_-]{11})~',
            '~^https?://(?:www\.)?youtube(?:-nocookie)?\.com/(?:embed|shorts)/([a-zA-Z0-9_-]{11})~',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $trimmed, $match) === 1) {
                return $match[1];
            }
        }

        return null;
    }
}
