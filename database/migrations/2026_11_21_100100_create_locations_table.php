<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->json('name');
            $table->json('tagline')->nullable();
            $table->json('intro')->nullable();
            $table->json('story')->nullable();
            $table->json('highlights')->nullable();
            $table->json('amenities')->nullable();
            $table->string('address_line')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('phone', 50)->nullable();
            $table->string('email')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('map_url', 2048)->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_demo')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_indexable')->default(false);
            $table->text('verification_note')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            // The FK to media is added by the media migration (circular reference).
            $table->unsignedBigInteger('hero_media_id')->nullable()->index();
            $table->string('accent', 20)->default('orange');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('translation_status', 20)->default('needs_translation')->index();
            $table->timestamp('translation_reviewed_at')->nullable();
            $table->foreignId('translation_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('locations');
    }
};
