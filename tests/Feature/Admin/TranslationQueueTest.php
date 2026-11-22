<?php

namespace Tests\Feature\Admin;

use App\Enums\TranslationStatus;
use App\Models\Faq;
use App\Models\Location;
use App\Models\Page;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TranslationQueueTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_guests_and_inactive_admins_are_rejected(): void
    {
        $this->get('/admin/translations')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->inactive()->create())->get('/admin/translations')->assertRedirect('/admin/login');
    }

    public function test_queue_lists_only_records_with_pending_translation(): void
    {
        Location::factory()->create(['name' => ['sr' => 'Lokacija na čekanju', 'en' => 'Pending'], 'translation_status' => TranslationStatus::NeedsReview]);
        Location::factory()->approved()->create(['name' => ['sr' => 'Odobrena lokacija', 'en' => 'Approved']]);
        Page::factory()->create(['key' => 'about', 'title' => ['sr' => 'O nama', 'en' => 'About'], 'translation_status' => TranslationStatus::NeedsTranslation]);
        Faq::factory()->approved()->create();
        Trainer::factory()->create(['name' => 'Trener Test', 'translation_status' => TranslationStatus::MachineDraft]);

        $this->actingAs($this->admin())
            ->get('/admin/translations')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/translations/Index')
                ->has('items.data', 3)
                ->where('items.data', fn ($rows) => collect($rows)->pluck('title')->sort()->values()->all() === ['Lokacija na čekanju', 'O nama', 'Trener Test'])
                ->where('items.data', fn ($rows) => collect($rows)->every(fn ($r) => $r['status'] !== 'approved'))
                ->where('items.data', fn ($rows) => str_ends_with((string) collect($rows)->firstWhere('type', 'page')['edit_url'], '/admin/pages/about/edit')));
    }

    public function test_queue_filters_by_type_and_status(): void
    {
        Location::factory()->create(['translation_status' => TranslationStatus::NeedsReview]);
        Location::factory()->create(['translation_status' => TranslationStatus::NeedsTranslation]);
        Page::factory()->create(['translation_status' => TranslationStatus::NeedsReview]);

        $this->actingAs($this->admin())
            ->get('/admin/translations?type=location&status=needs_review')
            ->assertInertia(fn (Assert $page) => $page
                ->has('items.data', 1)
                ->where('items.data.0.type', 'location')
                ->where('items.data.0.status', 'needs_review')
                ->where('filters.type', 'location'));
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/translations?type=users&status=approved')
            ->assertSessionHasErrors(['type', 'status']);
    }

    public function test_types_without_translation_review_are_not_offered(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/translations')
            ->assertInertia(fn (Assert $page) => $page
                ->where('types', fn ($types) => ! collect($types)->pluck('value')->contains('opening_hour')
                    && collect($types)->pluck('value')->contains('location')));
    }

    public function test_queue_offers_no_quick_approval_endpoint(): void
    {
        $location = Location::factory()->create(['translation_status' => TranslationStatus::NeedsReview]);

        $this->actingAs($this->admin())->post('/admin/translations', ['id' => $location->id])->assertStatus(405);
        $this->assertSame(TranslationStatus::NeedsReview, $location->refresh()->translation_status);
    }

    public function test_queue_is_paginated(): void
    {
        Faq::factory()->count(35)->create(['translation_status' => TranslationStatus::NeedsTranslation]);

        $this->actingAs($this->admin())
            ->get('/admin/translations?page=2')
            ->assertInertia(fn (Assert $page) => $page->has('items.data', 5)->where('items.total', 35));
    }
}
