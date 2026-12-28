<?php

namespace App\Support\Media;

use App\Actions\RecordActivity;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CpanelMediaService
{
    public const DISK = 'uploads';

    /** @var array<string, string> */
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'application/pdf' => 'pdf',
    ];

    public function storeUploadedFile(
        UploadedFile $file,
        ?User $uploader,
        ?string $altText = null,
        ?string $caption = null,
    ): Media {
        $bytes = file_get_contents($file->getRealPath() ?: $file->getPathname());
        if (! is_string($bytes) || $bytes === '') {
            throw ValidationException::withMessages([
                'file' => __('The uploaded file could not be read.'),
            ]);
        }

        $detectedMime = $file->getMimeType() ?: $file->getClientMimeType();

        return $this->storeBinary(
            bytes: $bytes,
            originalName: $file->getClientOriginalName() ?: 'upload',
            mimeType: $detectedMime,
            uploader: $uploader,
            metadata: [
                'alt_text' => $altText,
                'caption' => $caption,
                'source' => 'upload',
            ],
        );
    }

    /**
     * @param array{
     *     alt_text?: string|null,
     *     caption?: string|null,
     *     source?: string,
     *     source_url?: string|null,
     *     attribution?: string|null
     * } $metadata
     */
    public function storeBinary(
        string $bytes,
        string $originalName,
        string $mimeType,
        ?User $uploader,
        array $metadata = [],
    ): Media {
        $normalizedMime = strtolower(trim(explode(';', $mimeType)[0]));

        if (! array_key_exists($normalizedMime, self::ALLOWED_MIMES)) {
            throw ValidationException::withMessages([
                'file' => __('Only JPG, PNG, WebP, GIF images and PDF documents are supported.'),
            ]);
        }

        $width = null;
        $height = null;

        if (str_starts_with($normalizedMime, 'image/')) {
            $imageInfo = @getimagesizefromstring($bytes);
            if (! is_array($imageInfo) || $imageInfo[0] < 1 || $imageInfo[1] < 1) {
                throw ValidationException::withMessages([
                    'file' => __('The uploaded image file is invalid or corrupted.'),
                ]);
            }
            $actualMime = strtolower($imageInfo['mime']);
            if (! array_key_exists($actualMime, self::ALLOWED_MIMES) || ! str_starts_with($actualMime, 'image/')) {
                throw ValidationException::withMessages([
                    'file' => __('The uploaded image format is not supported.'),
                ]);
            }
            $normalizedMime = $actualMime;
            $width = $imageInfo[0];
            $height = $imageInfo[1];
        } elseif ($normalizedMime === 'application/pdf') {
            if (! str_starts_with($bytes, '%PDF-')) {
                throw ValidationException::withMessages([
                    'file' => __('The uploaded PDF document is invalid.'),
                ]);
            }
        }

        $extension = self::ALLOWED_MIMES[$normalizedMime];
        $directory = now()->format('Y/m');
        $baseUuid = Str::uuid()->toString();
        $filename = "{$baseUuid}.{$extension}";
        $path = "{$directory}/{$filename}";

        $storage = Storage::disk(self::DISK);
        $storage->put($path, $bytes);

        $variants = null;
        if ($width !== null && $normalizedMime !== 'image/gif') {
            $variants = $this->generateImageVariants($bytes, $directory, $baseUuid, $width, $height);
        }

        $cleanOriginal = Str::limit(basename($originalName), 240, '');

        return DB::transaction(function () use (
            $directory,
            $filename,
            $cleanOriginal,
            $path,
            $normalizedMime,
            $extension,
            $bytes,
            $width,
            $height,
            $variants,
            $metadata,
            $uploader,
        ): Media {
            $media = Media::create([
                'disk' => self::DISK,
                'directory' => $directory,
                'filename' => $filename,
                'original_name' => $cleanOriginal !== '' ? $cleanOriginal : $filename,
                'path' => $path,
                'mime_type' => $normalizedMime,
                'extension' => $extension,
                'size' => strlen($bytes),
                'width' => $width,
                'height' => $height,
                'variants' => $variants,
                'alt_text' => isset($metadata['alt_text']) && trim((string) $metadata['alt_text']) !== ''
                    ? Str::limit(trim((string) $metadata['alt_text']), 255, '')
                    : null,
                'caption' => isset($metadata['caption']) && trim((string) $metadata['caption']) !== ''
                    ? Str::limit(trim((string) $metadata['caption']), 500, '')
                    : null,
                'source' => $metadata['source'] ?? 'upload',
                'source_url' => $metadata['source_url'] ?? null,
                'attribution' => isset($metadata['attribution']) && trim((string) $metadata['attribution']) !== ''
                    ? Str::limit(trim((string) $metadata['attribution']), 255, '')
                    : null,
                'uploaded_by' => $uploader?->id,
            ]);

            app(RecordActivity::class)->record(
                $uploader,
                $media,
                'media.uploaded',
                ['source', 'mime_type'],
            );

            return $media;
        });
    }

    public function delete(Media $media, ?User $actor): void
    {
        $diskName = $media->disk !== '' ? $media->disk : self::DISK;
        $pathsToDelete = [$media->path];

        if (is_array($media->variants)) {
            foreach ($media->variants as $variant) {
                if (isset($variant['path']) && $variant['path'] !== '') {
                    $pathsToDelete[] = $variant['path'];
                }
            }
        }

        DB::transaction(function () use ($media, $actor): void {
            app(RecordActivity::class)->record($actor, $media, 'media.deleted');
            $media->delete();
        });

        Storage::disk($diskName)->delete(array_values(array_unique($pathsToDelete)));
    }

    /**
     * @param  int<1, max>  $sourceWidth
     * @param  int<1, max>  $sourceHeight
     * @return array<string, array{path: string, width: int, height: int, mime_type: string}>|null
     */
    private function generateImageVariants(
        string $bytes,
        string $directory,
        string $baseUuid,
        int $sourceWidth,
        int $sourceHeight,
    ): ?array {
        if (! extension_loaded('gd') || ! function_exists('imagecreatefromstring')) {
            return null;
        }

        $source = @imagecreatefromstring($bytes);
        if ($source === false) {
            return null;
        }

        $targets = [
            'thumb' => 400,
            'medium' => 960,
        ];

        $supportsWebp = function_exists('imagewebp');
        $ext = $supportsWebp ? 'webp' : 'jpg';
        $mime = $supportsWebp ? 'image/webp' : 'image/jpeg';
        $storage = Storage::disk(self::DISK);
        $variants = [];

        foreach ($targets as $label => $maxWidth) {
            if ($label === 'medium' && $sourceWidth <= $maxWidth) {
                continue;
            }

            $targetWidth = max(1, min($sourceWidth, $maxWidth));
            $targetHeight = max(1, (int) round($sourceHeight * ($targetWidth / $sourceWidth)));

            $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
            if ($canvas === false) {
                continue;
            }

            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 255, 255, 255, 127);
            if ($transparent !== false) {
                imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);
            }

            imagecopyresampled(
                $canvas,
                $source,
                0,
                0,
                0,
                0,
                $targetWidth,
                $targetHeight,
                $sourceWidth,
                $sourceHeight,
            );

            ob_start();
            $encoded = $supportsWebp
                ? imagewebp($canvas, null, 82)
                : imagejpeg($canvas, null, 84);
            $variantBytes = ob_get_clean();

            if ($encoded && is_string($variantBytes) && $variantBytes !== '') {
                $variantPath = "{$directory}/{$baseUuid}-{$label}.{$ext}";
                $storage->put($variantPath, $variantBytes);
                $variants[$label] = [
                    'path' => $variantPath,
                    'width' => $targetWidth,
                    'height' => $targetHeight,
                    'mime_type' => $mime,
                ];
            }

            imagedestroy($canvas);
        }

        imagedestroy($source);

        return $variants !== [] ? $variants : null;
    }
}
