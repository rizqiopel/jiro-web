<?php

namespace App\Support\AiWriter;

use App\Actions\RecordActivity;
use App\Actions\ResolveSiteSettings;
use App\Models\Media;
use App\Models\User;
use App\Support\Media\CpanelMediaService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AiCoverImageService
{
    public function __construct(
        private readonly ResolveSiteSettings $siteSettings,
        private readonly CpanelMediaService $mediaService,
    ) {}

    public function generateAndStore(
        string $provider,
        string $prompt,
        ?string $altText,
        ?User $uploader,
    ): Media {
        $cleanPrompt = trim($prompt);
        if (mb_strlen($cleanPrompt) < 4) {
            throw ValidationException::withMessages([
                'prompt' => __('Enter a descriptive image prompt (at least 4 characters).'),
            ]);
        }

        [$bytes, $mimeType] = match ($provider) {
            'gemini' => $this->generateViaGemini($cleanPrompt),
            'openai' => $this->generateViaOpenAi($cleanPrompt),
            default => throw ValidationException::withMessages([
                'ai_provider' => __('Unsupported AI image provider. Choose Gemini or OpenAI.'),
            ]),
        };

        $ext = $mimeType === 'image/jpeg' ? 'jpg' : ($mimeType === 'image/webp' ? 'webp' : 'png');
        $slugBase = Str::slug(Str::limit($altText ?: $cleanPrompt, 50, '')) ?: 'ai-cover';

        $media = $this->mediaService->storeBinary(
            bytes: $bytes,
            originalName: "{$slugBase}.{$ext}",
            mimeType: $mimeType,
            uploader: $uploader,
            metadata: [
                'alt_text' => $altText !== null && trim($altText) !== ''
                    ? trim($altText)
                    : Str::limit($cleanPrompt, 180, ''),
                'caption' => null,
                'source' => 'ai',
                'attribution' => ucfirst($provider).' AI',
            ],
        );

        app(RecordActivity::class)->record(
            $uploader,
            $media,
            'ai.cover_generated',
            ['source', 'mime_type'],
        );

        return $media;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function generateViaGemini(string $prompt): array
    {
        $apiKey = $this->siteSettings->credential('gemini_api_key');
        if ($apiKey === null) {
            throw ValidationException::withMessages([
                'ai_provider' => __('Google Gemini API key is not configured in Public Site Settings.'),
            ]);
        }

        $model = (string) config('jiro.ai_models.gemini_image', 'imagen-3.0-generate-002');
        $res = Http::timeout(45)
            ->withHeaders(['x-goog-api-key' => $apiKey])
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:predict", [
                'instances' => [
                    ['prompt' => $prompt],
                ],
                'parameters' => [
                    'sampleCount' => 1,
                    'aspectRatio' => '16:9',
                ],
            ]);

        if (! $res->successful()) {
            throw ValidationException::withMessages([
                'ai_provider' => __('Gemini image generation failed (HTTP :code).', ['code' => $res->status()]),
            ]);
        }

        $data = $res->json();
        $prediction = is_array($data) ? ($data['predictions'][0] ?? null) : null;
        $b64 = is_array($prediction) ? ($prediction['bytesBase64Encoded'] ?? null) : null;
        $mime = is_array($prediction) && isset($prediction['mimeType']) && is_string($prediction['mimeType'])
            ? $prediction['mimeType']
            : 'image/png';

        if (! is_string($b64) || $b64 === '') {
            throw ValidationException::withMessages([
                'ai_provider' => __('Gemini image response did not include image bytes.'),
            ]);
        }

        $bytes = base64_decode($b64, true);
        if (! is_string($bytes) || $bytes === '') {
            throw ValidationException::withMessages([
                'ai_provider' => __('Failed to decode Gemini image payload.'),
            ]);
        }

        return [$bytes, $mime];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function generateViaOpenAi(string $prompt): array
    {
        $apiKey = $this->siteSettings->credential('openai_api_key');
        if ($apiKey === null) {
            throw ValidationException::withMessages([
                'ai_provider' => __('OpenAI API key is not configured in Public Site Settings.'),
            ]);
        }

        $model = (string) config('jiro.ai_models.openai_image', 'dall-e-3');
        $res = Http::timeout(60)
            ->withToken($apiKey)
            ->post('https://api.openai.com/v1/images/generations', [
                'model' => $model,
                'prompt' => $prompt,
                'n' => 1,
                'size' => '1792x1024',
                'response_format' => 'b64_json',
            ]);

        if (! $res->successful()) {
            throw ValidationException::withMessages([
                'ai_provider' => __('OpenAI image generation failed (HTTP :code).', ['code' => $res->status()]),
            ]);
        }

        $data = $res->json();
        $b64 = is_array($data) ? ($data['data'][0]['b64_json'] ?? null) : null;

        if (! is_string($b64) || $b64 === '') {
            throw ValidationException::withMessages([
                'ai_provider' => __('OpenAI image response did not include base64 data.'),
            ]);
        }

        $bytes = base64_decode($b64, true);
        if (! is_string($bytes) || $bytes === '') {
            throw ValidationException::withMessages([
                'ai_provider' => __('Failed to decode OpenAI image payload.'),
            ]);
        }

        return [$bytes, 'image/png'];
    }
}
