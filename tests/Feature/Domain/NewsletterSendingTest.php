<?php

namespace Tests\Feature\Domain;

use App\Mail\NewsPostNewsletterMail;
use App\Models\NewsletterSubscriber;
use App\Models\NewsPost;
use App\Support\LocalizedRoutes;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewsletterSendingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function livePost(array $attributes = []): NewsPost
    {
        return NewsPost::factory()->published()->create([
            'title' => ['sr' => 'Nova grupa joge', 'en' => 'New yoga group'],
            'slug' => ['sr' => 'nova-grupa-joge', 'en' => 'new-yoga-group'],
            'excerpt' => ['sr' => 'Počinjemo u ponedeljak.', 'en' => 'We start on Monday.'],
            'published_at' => now()->subMinutes(5),
            ...$attributes,
        ]);
    }

    public function test_a_post_that_goes_live_is_mailed_once_to_active_subscribers_in_their_language(): void
    {
        $sr = NewsletterSubscriber::factory()->confirmed()->create(['email' => 'sr@example.test', 'locale' => 'sr']);
        $en = NewsletterSubscriber::factory()->confirmed()->create(['email' => 'en@example.test', 'locale' => 'en']);
        NewsletterSubscriber::factory()->create(['email' => 'pending@example.test']);
        NewsletterSubscriber::factory()->unsubscribed()->create(['email' => 'left@example.test']);
        $post = $this->livePost();

        $this->artisan('fitsport:newsletter')->assertSuccessful();

        Mail::assertQueued(NewsPostNewsletterMail::class, 2);
        Mail::assertQueued(NewsPostNewsletterMail::class, function (NewsPostNewsletterMail $mail) use ($sr) {
            $html = $mail->render();

            return $mail->hasTo('sr@example.test')
                && $mail->hasSubject('Nova vest: Nova grupa joge')
                && str_contains($html, LocalizedRoutes::url('news.show', 'sr', ['slug' => 'nova-grupa-joge']))
                && str_contains($html, LocalizedRoutes::url('newsletter.unsubscribe', 'sr', ['token' => $sr->token]))
                && str_contains($html, 'Počinjemo u ponedeljak.');
        });
        Mail::assertQueued(NewsPostNewsletterMail::class, function (NewsPostNewsletterMail $mail) use ($en) {
            $headers = $mail->headers()->text;

            return $mail->hasTo('en@example.test')
                && $mail->hasSubject('News: New yoga group')
                && str_contains($mail->render(), LocalizedRoutes::url('news.show', 'en', ['slug' => 'new-yoga-group']))
                && $headers['List-Unsubscribe'] === '<'.LocalizedRoutes::url('newsletter.unsubscribe', 'en', ['token' => $en->token]).'>'
                && $headers['List-Unsubscribe-Post'] === 'List-Unsubscribe=One-Click';
        });
        Mail::assertNotQueued(NewsPostNewsletterMail::class, fn ($mail) => $mail->hasTo('pending@example.test') || $mail->hasTo('left@example.test'));

        $this->assertNotNull($post->refresh()->newsletter_sent_at);

        // The next run (and every run after it) leaves the post alone.
        $this->artisan('fitsport:newsletter')->assertSuccessful();
        Mail::assertQueued(NewsPostNewsletterMail::class, 2);
    }

    public function test_marking_a_post_as_sent_keeps_its_updated_at_for_the_sitemap(): void
    {
        NewsletterSubscriber::factory()->confirmed()->create();
        $post = $this->livePost();
        $post->forceFill(['updated_at' => now()->subDays(2)])->saveQuietly();
        $updatedAt = $post->refresh()->updated_at;

        $this->artisan('fitsport:newsletter');

        $this->assertEquals($updatedAt, $post->refresh()->updated_at);
    }

    public function test_drafts_future_posts_and_demo_posts_are_never_mailed(): void
    {
        NewsletterSubscriber::factory()->confirmed()->create();
        $draft = NewsPost::factory()->create();
        $future = NewsPost::factory()->scheduled(now()->addHour())->create();
        $demo = $this->livePost(['is_demo' => true]);

        $this->artisan('fitsport:newsletter')->assertSuccessful();

        Mail::assertNothingQueued();
        $this->assertNull($draft->refresh()->newsletter_sent_at);
        $this->assertNull($future->refresh()->newsletter_sent_at);
        $this->assertNull($demo->refresh()->newsletter_sent_at);
    }

    public function test_a_scheduled_post_is_mailed_once_its_time_has_come(): void
    {
        NewsletterSubscriber::factory()->confirmed()->create();
        $post = NewsPost::factory()->scheduled(now()->addMinutes(10))->create();

        $this->artisan('fitsport:newsletter');
        Mail::assertNothingQueued();

        $this->travel(11)->minutes();
        $this->artisan('fitsport:newsletter');

        Mail::assertQueued(NewsPostNewsletterMail::class, 1);
        $this->assertNotNull($post->refresh()->newsletter_sent_at);
    }

    public function test_a_post_that_has_been_live_for_days_is_marked_handled_without_mail(): void
    {
        NewsletterSubscriber::factory()->confirmed()->create();
        $old = $this->livePost(['published_at' => now()->subDays(10)]);

        $this->artisan('fitsport:newsletter');

        Mail::assertNothingQueued();
        $this->assertNotNull($old->refresh()->newsletter_sent_at);
    }

    public function test_the_newsletter_runs_every_minute_from_the_scheduler(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn ($event) => str_contains((string) $event->command, 'fitsport:newsletter'));

        $this->assertCount(1, $events);
        $this->assertSame('* * * * *', $events->first()->expression);
    }

    public function test_unconfirmed_and_unsubscribed_addresses_are_pruned(): void
    {
        $stale = NewsletterSubscriber::factory()->create();
        $stale->forceFill(['updated_at' => now()->subDays(NewsletterSubscriber::CONFIRM_DAYS + 1)])->saveQuietly();
        $fresh = NewsletterSubscriber::factory()->create();
        $active = NewsletterSubscriber::factory()->confirmed()->create();
        $active->forceFill(['updated_at' => now()->subYear()])->saveQuietly();
        $left = NewsletterSubscriber::factory()->unsubscribed()->create();
        $left->forceFill(['unsubscribed_at' => now()->subDays(NewsletterSubscriber::UNSUBSCRIBED_DAYS + 1)])->saveQuietly();
        $justLeft = NewsletterSubscriber::factory()->unsubscribed()->create();

        $this->artisan('model:prune', ['--model' => [NewsletterSubscriber::class]])->assertSuccessful();

        $this->assertModelMissing($stale);
        $this->assertModelMissing($left);
        $this->assertModelExists($fresh);
        $this->assertModelExists($active);
        $this->assertModelExists($justLeft);
    }
}
