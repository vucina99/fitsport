<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_types', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->json('name');
            $table->json('summary')->nullable();
            $table->json('description')->nullable();
            $table->unsignedTinyInteger('intensity')->default(2); // 1-3
            $table->unsignedSmallInteger('duration_minutes')->default(60);
            $table->string('status', 20)->default('draft');
            $table->boolean('is_demo')->default(false);
            $table->text('admin_note')->nullable(); // internal only, never rendered publicly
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
        Schema::dropIfExists('training_types');
    }
};
