<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();
            $table->json('title');
            $table->json('lead')->nullable();
            $table->json('body')->nullable();
            $table->json('seo_title')->nullable();
            $table->json('seo_description')->nullable();
            $table->string('status', 20)->default('draft');
            $table->boolean('is_indexable')->default(true);
            $table->boolean('requires_legal_approval')->default(false);
            $table->timestamp('legal_approved_at')->nullable();
            $table->string('translation_status', 20)->default('needs_translation')->index();
            $table->timestamp('translation_reviewed_at')->nullable();
            $table->foreignId('translation_reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
