<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('madrasah_units', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('slug', 190)->unique();
            $table->string('level', 40)->default('MI');
            $table->string('accreditation', 40)->nullable();
            $table->string('headmaster', 160)->nullable();
            $table->text('summary')->nullable();
            $table->longText('description_markdown')->nullable();
            $table->json('featured_programs')->nullable();
            $table->json('facilities')->nullable();
            $table->foreignId('hero_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('madrasah_staff', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('position', 160);
            $table->string('group_type', 40)->default('guru');
            $table->foreignId('unit_id')->nullable()->constrained('madrasah_units')->nullOnDelete();
            $table->string('subject_or_role', 160)->nullable();
            $table->text('bio')->nullable();
            $table->foreignId('photo_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'group_type', 'sort_order']);
        });

        Schema::create('madrasah_announcements', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 190)->unique();
            $table->text('excerpt')->nullable();
            $table->longText('content_markdown')->nullable();
            $table->foreignId('attachment_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('is_pinned')->default(false);
            $table->string('status', 20)->default('published');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'is_pinned', 'published_at']);
        });

        Schema::create('madrasah_events', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 190)->unique();
            $table->string('category', 40)->default('akademik');
            $table->string('location', 180)->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'starts_at']);
        });

        Schema::create('madrasah_admissions', function (Blueprint $table): void {
            $table->id();
            $table->string('academic_year', 40);
            $table->boolean('is_open')->default(false);
            $table->string('headline', 200)->nullable();
            $table->text('summary')->nullable();
            $table->string('registration_mode', 20)->default('hybrid');
            $table->string('committee_whatsapp', 40)->nullable();
            $table->foreignId('brochure_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->json('flow_steps')->nullable();
            $table->json('requirements')->nullable();
            $table->text('schedule_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('madrasah_applicants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('admission_id')->nullable()->constrained('madrasah_admissions')->nullOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('madrasah_units')->nullOnDelete();
            $table->string('student_name', 160);
            $table->string('guardian_name', 160);
            $table->string('whatsapp_number', 40);
            $table->string('email', 160)->nullable();
            $table->string('previous_school', 160)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('new');
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('madrasah_albums', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 190)->unique();
            $table->text('description')->nullable();
            $table->date('event_date')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['is_published', 'event_date']);
        });

        Schema::create('madrasah_album_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('album_id')->constrained('madrasah_albums')->cascadeOnDelete();
            $table->string('type', 20)->default('photo');
            $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('youtube_url', 500)->nullable();
            $table->string('caption', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['album_id', 'sort_order']);
        });

        Schema::create('madrasah_donation_programs', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 190)->unique();
            $table->text('summary')->nullable();
            $table->longText('description_markdown')->nullable();
            $table->json('bank_accounts')->nullable();
            $table->foreignId('qris_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->string('whatsapp_confirmation', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('madrasah_donation_programs');
        Schema::dropIfExists('madrasah_album_items');
        Schema::dropIfExists('madrasah_albums');
        Schema::dropIfExists('madrasah_applicants');
        Schema::dropIfExists('madrasah_admissions');
        Schema::dropIfExists('madrasah_events');
        Schema::dropIfExists('madrasah_announcements');
        Schema::dropIfExists('madrasah_staff');
        Schema::dropIfExists('madrasah_units');
    }
};
