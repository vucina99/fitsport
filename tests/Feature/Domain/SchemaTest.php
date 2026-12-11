<?php

namespace Tests\Feature\Domain;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_remaining_tables_exist(): void
    {
        foreach ([
            'users', 'password_reset_tokens', 'sessions', 'cache', 'jobs', 'failed_jobs', 'media', 'news_posts',
            'contact_messages', 'complaints', 'complaint_notes', 'activity_logs',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
        }
    }

    public function test_site_content_tables_do_not_exist_on_a_fresh_database(): void
    {
        // Site content lives in resources/content since 03.12.2026.
        foreach ([
            'locations', 'opening_hours', 'price_categories', 'price_plans', 'training_types', 'trainers',
            'class_sessions', 'pages', 'faqs', 'partners', 'redirects', 'settings',
        ] as $table) {
            $this->assertFalse(Schema::hasTable($table), "Table {$table} should not exist");
        }
    }

    public function test_users_have_admin_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('users', ['role', 'is_active', 'last_login_at']));
    }

    public function test_news_posts_have_translation_review_and_publishing_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('news_posts', [
            'slug', 'title', 'excerpt', 'body', 'seo_title', 'seo_description', 'cover_media_id', 'author_id',
            'status', 'published_at', 'is_demo',
            'translation_status', 'translation_reviewed_at', 'translation_reviewed_by',
        ]));
    }

    public function test_media_is_no_longer_tied_to_a_club(): void
    {
        $this->assertTrue(Schema::hasColumns('media', ['disk', 'path', 'variants', 'alt', 'is_demo', 'collection', 'sort_order']));
        $this->assertFalse(Schema::hasColumn('media', 'location_id'));
    }

    public function test_messages_and_complaints_keep_the_club_id(): void
    {
        foreach (['contact_messages', 'complaints'] as $table) {
            $this->assertTrue(Schema::hasColumn($table, 'location_id'), "{$table}.location_id");
            $locationKeys = array_filter(
                Schema::getForeignKeys($table),
                fn (array $key) => in_array('location_id', $key['columns'], true),
            );
            $this->assertSame([], $locationKeys, "{$table}.location_id must not reference a table");
            $this->assertContains('location_id', array_merge(...array_column(Schema::getIndexes($table), 'columns')), "{$table}.location_id must be indexed");
        }
    }

    public function test_private_tables_store_ip_hash_not_raw_ip(): void
    {
        foreach (['contact_messages', 'complaints'] as $table) {
            $this->assertTrue(Schema::hasColumn($table, 'ip_hash'));
            $this->assertFalse(Schema::hasColumn($table, 'ip'));
            $this->assertFalse(Schema::hasColumn($table, 'ip_address'));
        }
    }
}
