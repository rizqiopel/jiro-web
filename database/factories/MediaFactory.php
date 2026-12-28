<?php

namespace Database\Factories;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        $filename = Str::uuid()->toString().'.webp';

        return [
            'disk' => 'uploads',
            'directory' => '2026/12',
            'filename' => $filename,
            'original_name' => 'cover-photo.jpg',
            'path' => '2026/12/'.$filename,
            'mime_type' => 'image/webp',
            'extension' => 'webp',
            'size' => 48200,
            'width' => 1200,
            'height' => 630,
            'variants' => null,
            'alt_text' => 'Cover illustration',
            'caption' => null,
            'source' => 'upload',
            'source_url' => null,
            'attribution' => null,
            'uploaded_by' => User::factory(),
        ];
    }
}
