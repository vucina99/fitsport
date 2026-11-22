<?php

namespace Tests\Feature\Domain;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_domain_tables_exist(): void
    {
        foreach ([
            'locations', 'opening_hours', 'price_categories', 'price_plans', 'training_types', 'trainers',
            'class_sessions', 'pages', 'news_posts', 'faqs', 'partners', 'media', 'contact_messages',
            'complaints', 'complaint_notes', 'redirects', 'settings', 'activity_logs',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table {$table}");
        }
    }

    public function test_users_have_admin_columns(): void
    {
        $this->assertTrue(Schema::hasColumns('users', ['role', 'is_active', 'last_login_at']));
    }

    public function test_translatable_models_have_review_columns(): void
    {
        foreach (['locations', 'price_plans', 'training_types', 'trainers', 'pages', 'news_posts', 'faqs', 'partners'] as $table) {
            $this->assertTrue(
                Schema::hasColumns($table, ['translation_status', 'translation_reviewed_at', 'translation_reviewed_by']),
                "Missing translation columns on {$table}",
            );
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
