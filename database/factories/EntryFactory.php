<?php

namespace Database\Factories;

use App\Models\Entry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Entry>
 */
class EntryFactory extends Factory
{
    public function definition(): array
    {
        $title = rtrim(fake()->unique()->sentence(5), '.');

        return [
            'type' => Entry::TYPE_POST,
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => fake()->sentence(14),
            'tldr' => fake()->sentence(18),
            'content_markdown' => "## Ringkasan Topik\n\n".fake()->paragraph(4),
            'comparison_table' => null,
            'faqs' => null,
            'sources' => null,
            'page_template' => 'default',
            'status' => Entry::STATUS_PUBLISHED,
            'is_pinned' => false,
            'published_at' => now()->subHour(),
            'author_id' => User::factory(),
            'primary_category_id' => null,
            'featured_media_id' => null,
            'meta_title' => null,
            'meta_description' => null,
            'canonical_url' => null,
            'og_media_id' => null,
            'schema_type' => null,
            'noindex' => false,
            'last_indexed_at' => null,
        ];
    }

    public function page(): static
    {
        return $this->state(fn (): array => [
            'type' => Entry::TYPE_PAGE,
            'is_pinned' => false,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => Entry::STATUS_DRAFT,
            'published_at' => null,
        ]);
    }
}
