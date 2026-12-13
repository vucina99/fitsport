<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The editor decides per post whether it goes into Google (owner, 13.12.2026).
 * Off by default: notices such as holiday hours stay out of the index.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('news_posts', function (Blueprint $table) {
            $table->boolean('is_indexable')->default(false)->after('is_demo');
        });
    }

    public function down(): void
    {
        Schema::table('news_posts', function (Blueprint $table) {
            $table->dropColumn('is_indexable');
        });
    }
};
