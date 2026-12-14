<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Newsletter (owner, 14.12.2026): visitors subscribe with their e-mail, confirm it
 * through a link (double opt-in) and get an e-mail when a new news post goes live.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newsletter_subscribers', function (Blueprint $table) {
            $table->id();
            $table->string('email', 190)->unique();
            $table->string('locale', 5)->default('sr');
            // Secret for the confirm and unsubscribe links; replaced on every new subscription.
            $table->string('token', 64)->unique();
            $table->timestamp('consent_at');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['confirmed_at', 'unsubscribed_at']);
        });

        Schema::table('news_posts', function (Blueprint $table) {
            $table->timestamp('newsletter_sent_at')->nullable()->after('published_at');
        });

        // Posts that already exist are never mailed: the newsletter starts with the next one.
        DB::table('news_posts')->update(['newsletter_sent_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('news_posts', function (Blueprint $table) {
            $table->dropColumn('newsletter_sent_at');
        });

        Schema::dropIfExists('newsletter_subscribers');
    }
};
