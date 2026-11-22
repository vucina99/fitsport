<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('disk', 32)->default('public');
            $table->string('path');
            $table->json('variants')->nullable();
            $table->string('mime', 100);
            $table->unsignedInteger('size')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->json('alt')->nullable();
            $table->json('caption')->nullable();
            $table->string('credit')->nullable();
            $table->string('license')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->boolean('is_demo')->default(false);
            $table->string('collection', 20)->default('general');
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['collection', 'sort_order']);
            $table->index(['location_id', 'sort_order']);
        });

        Schema::table('locations', function (Blueprint $table) {
            $table->foreign('hero_media_id')->references('id')->on('media')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->dropForeign(['hero_media_id']);
        });

        Schema::dropIfExists('media');
    }
};
