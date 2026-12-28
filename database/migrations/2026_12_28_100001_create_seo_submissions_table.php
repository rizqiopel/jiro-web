<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_submissions', function (Blueprint $table): void {
            $table->id();
            $table->string('url', 500);
            $table->string('provider', 32)->index();
            $table->string('trigger', 20)->default('manual');
            $table->string('status', 20)->index();
            $table->unsignedSmallInteger('http_code')->nullable();
            $table->string('message', 300)->nullable();
            $table->foreignId('entry_id')->nullable()->constrained('entries')->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_submissions');
    }
};
