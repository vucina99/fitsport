<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->json('description')->nullable();
            $table->json('benefit')->nullable();
            $table->string('url', 2048)->nullable();
            $table->foreignId('logo_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('status', 20)->default('draft');
            $table->boolean('is_demo')->default(false);
            $table->text('admin_note')->nullable(); // internal only (permission status etc.)
            $table->string('translation_status', 20)->default('needs_translation')->index();
            $table->timestamp('translation_reviewed_at')->nullable();
            $table->foreignId('translation_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
