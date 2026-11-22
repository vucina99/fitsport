<?php

namespace Tests\Feature\Domain;

use App\Models\ClassSession;
use App\Models\Faq;
use App\Models\Location;
use App\Models\Media;
use App\Models\NewsPost;
use App\Models\Page;
use App\Models\PricePlan;
use App\Models\TrainingType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_scope_excludes_drafts(): void
    {
        $published = TrainingType::factory()->published()->create();
        TrainingType::factory()->draft()->create();

        $this->assertSame([$published->id], TrainingType::query()->published()->pluck('id')->all());
    }

    public function test_demo_records_are_hidden_unless_demo_content_is_enabled(): void
    {
        $real = Faq::factory()->published()->create();
        $demo = Faq::factory()->published()->demo()->create();

        config(['fitsport.show_demo_content' => false]);
        $this->assertSame([$real->id], Faq::query()->visibleToPublic()->pluck('id')->all());

        config(['fitsport.show_demo_content' => true]);
        $this->assertEqualsCanonicalizing([$real->id, $demo->id], Faq::query()->visibleToPublic()->pluck('id')->all());
    }

    public function test_demo_locations_only_visible_with_demo_flag_even_though_draft(): void
    {
        $real = Location::factory()->verified()->create();
        $demo = Location::factory()->demo()->create();
        Location::factory()->draft()->create(); // real draft: never public

        config(['fitsport.show_demo_content' => false]);
        $this->assertSame([$real->id], Location::query()->visibleToPublic()->pluck('id')->all());

        config(['fitsport.show_demo_content' => true]);
        $this->assertEqualsCanonicalizing([$real->id, $demo->id], Location::query()->visibleToPublic()->pluck('id')->all());
    }

    public function test_indexable_scope_requires_published_verified_indexable_and_not_demo(): void
    {
        $good = Location::factory()->verified()->create();
        Location::factory()->verified()->create(['is_indexable' => false]);
        Location::factory()->verified()->create(['is_verified' => false]);
        Location::factory()->verified()->create(['status' => 'draft']);
        Location::factory()->verified()->create(['is_demo' => true]);
        Location::factory()->demo()->create();

        config(['fitsport.show_demo_content' => true]);

        $this->assertSame([$good->id], Location::query()->indexable()->pluck('id')->all());
        $this->assertTrue($good->isIndexable());
    }

    public function test_preview_only_and_structured_data_rules(): void
    {
        $real = Location::factory()->verified()->create();
        $demo = Location::factory()->demo()->create();
        $unverified = Location::factory()->published()->create(['is_verified' => false]);

        $this->assertFalse($real->isPreviewOnly());
        $this->assertTrue($real->allowsStructuredData());
        $this->assertTrue($demo->isPreviewOnly());
        $this->assertFalse($demo->allowsStructuredData());
        // A published real club awaiting verification is public, but not indexable and without schema.
        $this->assertFalse($unverified->isPreviewOnly());
        $this->assertFalse($unverified->isIndexable());
        $this->assertFalse($unverified->allowsStructuredData());
        $draft = Location::factory()->create(['status' => 'draft', 'is_demo' => false]);
        $this->assertTrue($draft->isPreviewOnly());
    }

    public function test_ordered_scope(): void
    {
        $b = Location::factory()->create(['sort_order' => 2]);
        $a = Location::factory()->create(['sort_order' => 1]);

        $this->assertSame([$a->id, $b->id], Location::query()->ordered()->pluck('id')->all());
    }

    public function test_price_plans_respect_validity_window(): void
    {
        config(['fitsport.show_demo_content' => false]);
        $open = PricePlan::factory()->published()->create();
        $current = PricePlan::factory()->published()->create(['valid_from' => now()->subMonth(), 'valid_until' => now()->addMonth()]);
        PricePlan::factory()->published()->create(['valid_until' => now()->subDay()]);
        PricePlan::factory()->published()->create(['valid_from' => now()->addWeek()]);
        PricePlan::factory()->published()->demo()->create();

        $this->assertEqualsCanonicalizing([$open->id, $current->id], PricePlan::query()->visibleToPublic()->pluck('id')->all());
    }

    public function test_news_published_scope_handles_scheduling(): void
    {
        $live = NewsPost::factory()->published()->create();
        $scheduledPast = NewsPost::factory()->scheduled(now()->subHour())->create();
        NewsPost::factory()->scheduled(now()->addDay())->create();
        NewsPost::factory()->create(['status' => 'published', 'published_at' => now()->addDay()]);
        NewsPost::factory()->draft()->create();

        $this->assertEqualsCanonicalizing([$live->id, $scheduledPast->id], NewsPost::query()->published()->pluck('id')->all());
        $this->assertTrue($scheduledPast->isLive());
    }

    public function test_news_demo_rule_and_localized_slug_lookup(): void
    {
        $demo = NewsPost::factory()->published()->demo()->create(['slug' => ['sr' => 'probna-vest', 'en' => 'sample-post']]);

        config(['fitsport.show_demo_content' => false]);
        $this->assertSame(0, NewsPost::query()->visibleToPublic()->count());

        config(['fitsport.show_demo_content' => true]);
        $this->assertSame($demo->id, NewsPost::query()->visibleToPublic()->whereLocalizedSlug('en', 'sample-post')->value('id'));
        $this->assertTrue(NewsPost::slugTaken('sr', 'probna-vest'));
        $this->assertFalse(NewsPost::slugTaken('sr', 'probna-vest', $demo->id));
        $this->assertFalse(NewsPost::slugTaken('en', 'probna-vest'));
    }

    public function test_pages_and_legal_drafts(): void
    {
        $page = Page::factory()->published()->create();
        $legal = Page::factory()->published()->legal()->create();

        $this->assertTrue($page->isIndexableNow());
        $this->assertTrue($legal->isLegalDraft());
        $this->assertFalse($legal->isIndexableNow());

        $legal->forceFill(['legal_approved_at' => now()])->save();
        $this->assertTrue($legal->fresh()->isIndexableNow());
        $this->assertSame(2, Page::query()->visibleToPublic()->count());
    }

    public function test_media_and_sessions_demo_rule(): void
    {
        Media::factory()->create();
        Media::factory()->demo()->create();
        ClassSession::factory()->create();
        ClassSession::factory()->demo()->create();

        config(['fitsport.show_demo_content' => false]);
        $this->assertSame(1, Media::query()->visibleToPublic()->count());
        $this->assertSame(1, ClassSession::query()->visibleToPublic()->count());

        config(['fitsport.show_demo_content' => true]);
        $this->assertSame(2, Media::query()->visibleToPublic()->count());
    }

    public function test_internal_notes_are_hidden_from_serialization(): void
    {
        $type = TrainingType::factory()->create(['admin_note' => 'interno']);
        $location = Location::factory()->create(['verification_note' => 'interno']);
        $plan = PricePlan::factory()->create(['confirmation_note' => 'interno']);

        $this->assertArrayNotHasKey('admin_note', $type->toArray());
        $this->assertArrayNotHasKey('verification_note', $location->toArray());
        $this->assertArrayNotHasKey('confirmation_note', $plan->toArray());
    }

    public function test_media_urls_and_srcset(): void
    {
        $media = Media::factory()->create();

        $this->assertStringEndsWith($media->path, $media->url);
        $this->assertStringEndsWith('-md.webp', $media->variantUrl('md'));
        $this->assertSame($media->url, $media->variantUrl('xl'));
        $this->assertStringContainsString('-sm.webp 480w', $media->srcset());
        $this->assertCount(4, $media->allPaths());
    }
}
