<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->id();
            $table->json('public_values');
            $table->text('encrypted_credentials')->nullable();
            $table->unsignedInteger('revision')->default(0);
            $table->timestamps();
        });

        DB::table('site_settings')->insert([
            'id' => 1,
            'public_values' => '{}',
            'encrypted_credentials' => null,
            'revision' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
