<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/*
 * The site's content moved from the database to code (resources/content,
 * owner, 03.12.2026). On a database that still has the old content tables
 * this drops them, keeps the club id on messages and complaints (same ids as
 * in clubs.php), and deletes the uploaded club photos, which now live in
 * public/img. Uploaded news covers stay. A fresh database never had these
 * tables, so there it does nothing.
 */
return new class extends Migration
{
    /** Child tables first, so no foreign key is left pointing at a dropped table. */
    private const TABLES = [
        'class_sessions', 'opening_hours', 'price_plans', 'price_categories', 'trainers', 'training_types',
        'faqs', 'partners', 'pages', 'redirects', 'settings',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('locations')) {
            return;
        }

        foreach (['contact_messages', 'complaints'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropForeign(['location_id']);
            });
        }

        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }

        // Club photos (gallery, heroes, coaches, partners and demo pictures) are no longer uploads.
        $photos = DB::table('media')
            ->where('collection', '!=', 'news')
            ->whereNotIn('id', DB::table('news_posts')->whereNotNull('cover_media_id')->select('cover_media_id'))
            ->get(['id', 'disk', 'path', 'variants']);

        foreach ($photos as $photo) {
            $paths = array_filter([$photo->path, ...array_values(json_decode((string) $photo->variants, true) ?: [])]);
            Storage::disk($photo->disk)->delete($paths);
        }
        DB::table('media')->whereIn('id', $photos->pluck('id'))->delete();

        Schema::table('locations', function (Blueprint $table) {
            $table->dropForeign(['hero_media_id']);
        });
        Schema::table('media', function (Blueprint $table) {
            $table->dropForeign(['location_id']);
            $table->dropIndex(['location_id', 'sort_order']);
            $table->dropColumn('location_id');
        });

        Schema::drop('locations');
    }

    public function down(): void
    {
        // The content lives in code now; there is nothing to restore into these tables.
    }
};
