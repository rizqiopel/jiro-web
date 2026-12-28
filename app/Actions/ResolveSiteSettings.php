<?php

namespace App\Actions;

use App\Models\SiteSetting;

class ResolveSiteSettings
{
    /** @var list<string> */
    public const CREDENTIAL_KEYS = [
        'pexels_api_key',
        'unsplash_access_key',
        'pixabay_api_key',
        'gemini_api_key',
        'openai_api_key',
        'anthropic_api_key',
        'indexnow_key',
        'bing_api_key',
        'gsc_service_account_json',
    ];

    /** @return array<string, string|null> */
    public function publicDefaults(): array
    {
        return [
            'site_description' => null,
            'whatsapp_number' => null,
            'public_email' => null,
            'address' => null,
            'maps_embed_url' => null,
            'social_instagram' => null,
            'social_youtube' => null,
            'social_facebook' => null,
            'social_tiktok' => null,
            'social_x' => null,
            'social_linkedin' => null,
            'footer_notice' => null,
            'default_title_suffix' => null,
            'default_meta_description' => null,
            'gsc_verification_code' => null,
            'bing_verification_code' => null,
            'yandex_verification_code' => null,
            'gsc_property_url' => null,
            'allow_ai_crawlers' => '1',
            'auto_ping_on_publish' => '1',
            'active_theme' => null,
            'madrasah_scope' => 'yayasan',
        ];
    }

    /** @return array<string, string|null> */
    public function publicCurrent(): array
    {
        $row = SiteSetting::query()->find(1);
        $stored = is_array($row?->public_values) ? $row->public_values : [];
        $defaults = $this->publicDefaults();

        return array_replace($defaults, array_intersect_key($stored, $defaults));
    }

    /** @return array<string, bool> */
    public function credentialStatus(): array
    {
        $status = [];
        foreach (self::CREDENTIAL_KEYS as $key) {
            $status[$key] = $this->credential($key) !== null;
        }

        return $status;
    }

    public function credential(string $key): ?string
    {
        if (! in_array($key, self::CREDENTIAL_KEYS, true)) {
            return null;
        }

        $row = SiteSetting::query()->find(1);
        $stored = is_array($row?->encrypted_credentials) ? $row->encrypted_credentials : [];
        $value = $stored[$key] ?? null;

        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }

        $fallback = config("jiro.integrations.{$key}");

        return is_string($fallback) && trim($fallback) !== '' ? trim($fallback) : null;
    }
}
