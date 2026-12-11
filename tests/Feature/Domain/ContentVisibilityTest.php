<?php

namespace Tests\Feature\Domain;

use App\Content\Club;
use App\Content\ContentFiles;
use App\Content\Pages;
use App\Content\PriceList;
use App\Content\Programme;
use App\Content\Programmes;
use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\Media;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_news_drafts_are_never_public(): void
    {
        config(['fitsport.show_demo_content' => true]);
        $published = NewsPost::factory()->published()->create();
        NewsPost::factory()->draft()->create();
        NewsPost::factory()->draft()->demo()->create();

        $this->assertSame([$published->id], NewsPost::query()->published()->pluck('id')->all());
        $this->assertSame([$published->id], NewsPost::query()->visibleToPublic()->pluck('id')->all());
    }

    public function test_news_published_scope_handles_scheduling(): void
    {
        $live = NewsPost::factory()->published()->create();
        $scheduledPast = NewsPost::factory()->scheduled(now()->subHour())->create();
        $scheduledFuture = NewsPost::factory()->scheduled(now()->addDay())->create();
        NewsPost::factory()->create(['status' => 'published', 'published_at' => now()->addDay()]);
        NewsPost::factory()->draft()->create();

        $this->assertEqualsCanonicalizing([$live->id, $scheduledPast->id], NewsPost::query()->published()->pluck('id')->all());
        $this->assertTrue($scheduledPast->isLive());
        $this->assertFalse($scheduledFuture->isLive());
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

    public function test_media_demo_rule(): void
    {
        $real = Media::factory()->create();
        Media::factory()->demo()->create();

        config(['fitsport.show_demo_content' => false]);
        $this->assertSame([$real->id], Media::query()->visibleToPublic()->pluck('id')->all());

        config(['fitsport.show_demo_content' => true]);
        $this->assertSame(2, Media::query()->visibleToPublic()->count());
    }

    public function test_private_fields_are_hidden_from_serialization(): void
    {
        $message = ContactMessage::factory()->create();
        $message->forceFill(['ip_hash' => str_repeat('a', 64)])->save();
        $complaint = Complaint::factory()->create();
        $complaint->forceFill(['ip_hash' => str_repeat('b', 64)])->save();
        $user = User::factory()->create();

        $this->assertArrayNotHasKey('ip_hash', $message->fresh()->toArray());
        $this->assertArrayNotHasKey('ip_hash', $complaint->fresh()->toArray());
        $this->assertArrayNotHasKey('password', $user->toArray());
        $this->assertArrayNotHasKey('remember_token', $user->toArray());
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

    public function test_faqs_and_partners_leave_out_hidden_rows_and_internal_notes(): void
    {
        $files = app(ContentFiles::class);
        $files->set('faq', [
            ['category' => 'clanarina', 'question' => ['sr' => 'Prvo?', 'en' => 'First?'], 'answer' => ['sr' => 'Da.', 'en' => 'Yes.'], 'note' => 'interno'],
            ['category' => 'clanarina', 'hidden' => true, 'question' => ['sr' => 'Skriveno?', 'en' => 'Hidden?'], 'answer' => ['sr' => 'Ne.', 'en' => 'No.']],
            ['question' => ['sr' => 'Treće?', 'en' => 'Third?'], 'answer' => ['sr' => 'Može.', 'en' => 'Sure.']],
        ]);
        $files->set('partners', [
            ['name' => 'Skriveni partner', 'hidden' => true],
            ['name' => 'Partner', 'url' => 'https://example.com', 'note' => 'interno'],
        ]);
        $pages = app(Pages::class);

        $faqs = $pages->faqs();
        // Ids are positions in the file, so hiding a row never renumbers the others.
        $this->assertSame([1, 3], array_column($faqs, 'id'));
        $this->assertSame(['Prvo?', 'Treće?'], array_map(fn (array $faq) => $faq['question']['sr'], $faqs));
        $this->assertNull($faqs[1]['category']);
        $this->assertArrayNotHasKey('note', $faqs[0]);
        $this->assertArrayNotHasKey('hidden', $faqs[0]);

        $partners = $pages->partners();
        $this->assertSame([[
            'id' => 2,
            'name' => 'Partner',
            'group' => 'featured',
            'logo' => null,
            'surface' => 'light',
            'url' => 'https://example.com',
            'category' => null,
            'description' => null,
            'benefit' => null,
        ]], $partners);
    }

    public function test_programmes_and_coaches_skip_hidden_ones(): void
    {
        app(ContentFiles::class)->set('programmes', [
            'types' => [
                ['slug' => 'skriven', 'hidden' => true, 'name' => ['sr' => 'Skriven', 'en' => 'Hidden']],
                ['slug' => 'tae-bo', 'intensity' => 3, 'duration_minutes' => 60, 'name' => ['sr' => 'Tae Bo', 'en' => 'Tae Bo'], 'note' => 'interno'],
            ],
            'trainers' => [
                ['slug' => 'ana', 'name' => 'Ana'],
                ['slug' => 'marko', 'name' => 'Marko', 'hidden' => true],
            ],
        ]);
        $programmes = app(Programmes::class);

        $all = $programmes->all();
        $this->assertSame(['tae-bo'], array_map(fn (Programme $programme) => $programme->slug, $all));
        $this->assertSame(2, $all[0]->id);
        $this->assertSame(60, $all[0]->duration);
        $this->assertNull($programmes->find('skriven'));
        $this->assertSame('Tae Bo', $programmes->find('tae-bo')?->name('en'));
        $this->assertSame(['ana' => 'Ana'], $programmes->coaches());
    }

    public function test_prices_of_an_unverified_club_are_demo_and_only_shown_with_demo_content(): void
    {
        app(ContentFiles::class)->set('pricing', [
            'categories' => [['slug' => 'clanarine', 'name' => ['sr' => 'Članarine', 'en' => 'Memberships']]],
            'plans' => [
                'potvrdjen' => [['category' => 'clanarine', 'price' => 5000, 'unit' => 'month', 'name' => ['sr' => 'Mesečna', 'en' => 'Monthly']]],
                'probni' => [['category' => 'clanarine', 'price' => 4000, 'unit' => 'month', 'name' => ['sr' => 'Mesečna', 'en' => 'Monthly']]],
            ],
        ]);
        $prices = app(PriceList::class);
        $verified = $this->club('potvrdjen', verified: true);
        $unverified = $this->club('probni', verified: false);

        config(['fitsport.show_demo_content' => false]);
        $plans = $prices->forClub($verified);
        $this->assertCount(1, $plans);
        $this->assertSame(5000, $plans[0]->price);
        $this->assertFalse($plans[0]->demo);
        $this->assertSame([], $prices->forClub($unverified));

        config(['fitsport.show_demo_content' => true]);
        $plans = $prices->forClub($unverified);
        $this->assertCount(1, $plans);
        $this->assertSame(4000, $plans[0]->price);
        $this->assertSame(2, $plans[0]->id);
        $this->assertTrue($plans[0]->demo);
    }

    public function test_only_a_verified_indexable_club_is_indexable(): void
    {
        $this->assertTrue($this->club('a', verified: true)->isIndexable());
        $this->assertFalse($this->club('b', verified: true, indexable: false)->isIndexable());
        $this->assertFalse($this->club('c', verified: false)->isIndexable());
    }

    private function club(string $slug, bool $verified, bool $indexable = true): Club
    {
        return Club::fromContent([
            'id' => 1,
            'slug' => $slug,
            'accent' => 'orange',
            'verified' => $verified,
            'indexable' => $indexable,
            'name' => ['sr' => 'Teretana', 'en' => 'Gym'],
        ], null);
    }
}
