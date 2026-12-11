<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email');
            $table->string('phone', 50)->nullable();
            $table->string('subject', 200)->nullable();
            $table->text('message');
            // The club the visitor picked: its id in resources/content/clubs.php.
            $table->unsignedBigInteger('location_id')->nullable()->index();
            $table->string('locale', 5)->default('sr');
            $table->timestamp('consent_at');
            $table->string('ip_hash', 64)->nullable(); // HMAC-SHA256 with the app key; the raw IP is never stored
            $table->string('status', 20)->default('new');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
