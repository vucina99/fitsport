<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('training_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('series_uuid')->nullable()->index();
            // Stored in UTC. dateTime (not timestamp) so MySQL never applies a session time zone.
            // Values are created from Europe/Belgrade wall-clock time by ClassScheduleService.
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->boolean('is_full')->default(false);
            $table->string('status', 20)->default('scheduled');
            $table->json('cancellation_reason')->nullable();
            $table->boolean('is_demo')->default(false);
            $table->json('note')->nullable();
            $table->timestamps();

            $table->index(['location_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_sessions');
    }
};
