<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entries', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 20)->index();
            $table->string('title', 200);
            $table->string('slug', 190);
            $table->text('excerpt')->nullable();
            $table->text('tldr')->nullable();
            $table->longText('content_markdown')->nullable();
            $table->json('comparison_table')->nullable();
            $table->json('faqs')->nullable();
            $table->json('sources')->nullable();
            $table->string('page_template', 40)->default('default');
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_pinned')->default(false)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('primary_category_id')->nullable()->constrained('taxonomies')->nullOnDelete();
            $table->foreignId('featured_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('meta_title', 160)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->string('canonical_url', 500)->nullable();
            $table->foreignId('og_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('schema_type', 60)->nullable();
            $table->boolean('noindex')->default(false);
            $table->timestamp('last_indexed_at')->nullable();
            $table->timestamps();

            $table->unique(['type', 'slug']);
            $table->index(['type', 'status', 'published_at']);
        });

        Schema::create('entry_taxonomy', function (Blueprint $table): void {
            $table->foreignId('entry_id')->constrained('entries')->cascadeOnDelete();
            $table->foreignId('taxonomy_id')->constrained('taxonomies')->cascadeOnDelete();

            $table->primary(['entry_id', 'taxonomy_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entry_taxonomy');
        Schema::dropIfExists('entries');
    }
};
