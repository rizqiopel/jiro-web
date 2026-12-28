<?php

namespace Database\Factories;

use App\Models\Taxonomy;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Taxonomy>
 */
class TaxonomyFactory extends Factory
{
    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->word().' '.fake()->word());

        return [
            'type' => Taxonomy::TYPE_CATEGORY,
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'parent_id' => null,
            'meta_title' => null,
            'meta_description' => null,
        ];
    }

    public function tag(): static
    {
        return $this->state(fn (): array => ['type' => Taxonomy::TYPE_TAG]);
    }
}
