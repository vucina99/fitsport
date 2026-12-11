<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('type', 20);
            $table->string('name', 120)->nullable();
            $table->string('email');
            $table->string('phone', 50)->nullable();
            // The club the visitor picked: its id in resources/content/clubs.php.
            $table->unsignedBigInteger('location_id')->nullable()->index();
            $table->string('subject', 200);
            $table->text('message');
            $table->string('locale', 5)->default('sr');
            $table->string('status', 20)->default('new');
            $table->string('priority', 10)->default('normal');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('consent_at');
            $table->string('ip_hash', 64)->nullable(); // HMAC-SHA256 with the app key; the raw IP is never stored
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['type', 'status']);
            $table->index('resolved_at');
        });

        Schema::create('complaint_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('complaint_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body')->nullable();
            $table->string('kind', 20)->default('note'); // note | status_change
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['complaint_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_notes');
        Schema::dropIfExists('complaints');
    }
};
