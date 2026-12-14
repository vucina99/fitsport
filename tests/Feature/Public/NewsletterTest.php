<?php

namespace Tests\Feature\Public;

use App\Mail\NewsletterConfirmMail;
use App\Models\NewsletterSubscriber;
use App\Support\LocalizedRoutes;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;

class NewsletterTest extends PublicTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function locales(): iterable
    {
        yield 'sr' => ['sr'];
        yield 'en' => ['en'];
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function valid(array $overrides = []): array
    {
        return ['email' => 'Ana@Example.test', 'consent' => '1', 'website' => '', ...$overrides];
    }

    #[DataProvider('locales')]
    public function test_sign_up_stores_a_pending_subscriber_and_queues_the_confirmation_in_the_visitors_language(string $locale): void
    {
        $page = LocalizedRoutes::url('news', $locale);

        $this->from($page)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->post(LocalizedRoutes::url('newsletter', $locale), $this->valid())
            ->assertRedirect($page)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('newsletter', 'pending');

        $subscriber = NewsletterSubscriber::query()->sole();
        $this->assertSame('ana@example.test', $subscriber->email);
        $this->assertSame($locale, $subscriber->locale);
        $this->assertSame('pending', $subscriber->status());
        $this->assertNotNull($subscriber->consent_at);
        $this->assertSame(64, strlen($subscriber->token));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $subscriber->ip_hash);
        $this->assertDatabaseMissing('newsletter_subscribers', ['ip_hash' => '203.0.113.9']);

        Mail::assertQueued(NewsletterConfirmMail::class, function (NewsletterConfirmMail $mail) use ($locale, $subscriber) {
            $html = $mail->render();

            return $mail->hasTo('ana@example.test')
                && $mail->locale === $locale
                && str_contains($html, LocalizedRoutes::url('newsletter.confirm', $locale, ['token' => $subscriber->token]))
                && str_contains($html, e(trans('newsletter.confirm.button', [], $locale)));
        });
    }

    public function test_the_answer_is_the_same_for_an_address_already_on_the_list_and_nothing_is_mailed(): void
    {
        $active = NewsletterSubscriber::factory()->confirmed()->create(['email' => 'ana@example.test']);
        $token = $active->token;

        $this->post(LocalizedRoutes::url('newsletter', 'sr'), $this->valid())
            ->assertSessionHasNoErrors()
            ->assertSessionHas('newsletter', 'pending');

        $this->assertSame($token, $active->refresh()->token);
        $this->assertTrue($active->isActive());
        $this->assertDatabaseCount('newsletter_subscribers', 1);
        Mail::assertNothingQueued();
    }

    public function test_signing_up_again_after_unsubscribing_starts_a_new_confirmation_with_a_new_token(): void
    {
        $old = NewsletterSubscriber::factory()->unsubscribed()->create(['email' => 'ana@example.test']);
        $oldToken = $old->token;

        $this->post(LocalizedRoutes::url('newsletter', 'en'), $this->valid())->assertSessionHasNoErrors();

        $old->refresh();
        $this->assertSame('pending', $old->status());
        $this->assertSame('en', $old->locale);
        $this->assertNotSame($oldToken, $old->token);
        Mail::assertQueued(NewsletterConfirmMail::class, 1);
    }

    public function test_validation_needs_a_real_address_and_consent_and_uses_its_own_error_bag(): void
    {
        $this->post(LocalizedRoutes::url('newsletter', 'sr'), ['email' => 'nije-adresa', 'website' => ''])
            ->assertSessionHasErrorsIn('newsletter', ['email', 'consent']);

        $this->post(LocalizedRoutes::url('newsletter', 'sr'), $this->valid(['email' => str_repeat('a', 185).'@x.test']))
            ->assertSessionHasErrorsIn('newsletter', ['email']);

        $this->assertDatabaseCount('newsletter_subscribers', 0);
        Mail::assertNothingQueued();
    }

    public function test_honeypot_answers_like_a_success_and_stores_nothing(): void
    {
        $this->post(LocalizedRoutes::url('newsletter', 'sr'), $this->valid(['website' => 'http://spam.test']))
            ->assertSessionHas('newsletter', 'pending');

        $this->assertDatabaseCount('newsletter_subscribers', 0);
        Mail::assertNothingQueued();
    }

    public function test_sign_up_is_rate_limited(): void
    {
        config(['fitsport.rate_limits.forms_per_minute' => 2]);

        foreach (['a@example.test', 'b@example.test'] as $email) {
            $this->post(LocalizedRoutes::url('newsletter', 'sr'), $this->valid(['email' => $email]))->assertRedirect();
        }

        $this->post(LocalizedRoutes::url('newsletter', 'sr'), $this->valid(['email' => 'c@example.test']))->assertStatus(429);
        $this->assertDatabaseCount('newsletter_subscribers', 2);
    }

    #[DataProvider('locales')]
    public function test_the_confirmation_link_activates_the_subscription_on_a_noindex_page(string $locale): void
    {
        $subscriber = NewsletterSubscriber::factory()->create(['locale' => $locale]);

        $response = $this->get(LocalizedRoutes::url('newsletter.confirm', $locale, ['token' => $subscriber->token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('public/Newsletter')->where('state', 'confirmed'));

        $this->assertStringContainsString('<meta name="robots" content="noindex', (string) $response->getContent());
        $this->assertTrue($subscriber->refresh()->isActive());

        // A second click changes nothing and still says it worked.
        $confirmedAt = $subscriber->confirmed_at;
        $this->get(LocalizedRoutes::url('newsletter.confirm', $locale, ['token' => $subscriber->token]))
            ->assertInertia(fn (Assert $page) => $page->where('state', 'confirmed'));
        $this->assertEquals($confirmedAt, $subscriber->refresh()->confirmed_at);
    }

    public function test_unknown_expired_or_unsubscribed_confirmation_links_do_nothing(): void
    {
        $this->get(LocalizedRoutes::url('newsletter.confirm', 'sr', ['token' => str_repeat('x', 64)]))
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('public/Newsletter')->where('state', 'invalid'));
        $this->get(LocalizedRoutes::url('newsletter.confirm', 'sr', ['token' => 'kratko']))->assertNotFound();

        $expired = NewsletterSubscriber::factory()->create();
        $expired->forceFill(['updated_at' => now()->subDays(NewsletterSubscriber::CONFIRM_DAYS + 1)])->saveQuietly();
        $this->get(LocalizedRoutes::url('newsletter.confirm', 'sr', ['token' => $expired->token]))->assertNotFound();
        $this->assertNull($expired->refresh()->confirmed_at);

        $left = NewsletterSubscriber::factory()->unsubscribed()->create();
        $this->get(LocalizedRoutes::url('newsletter.confirm', 'sr', ['token' => $left->token]))->assertNotFound();
        $this->assertNotNull($left->refresh()->unsubscribed_at);
    }

    public function test_opening_the_unsubscribe_link_only_asks_and_the_button_unsubscribes(): void
    {
        $subscriber = NewsletterSubscriber::factory()->confirmed()->create();
        $url = LocalizedRoutes::url('newsletter.unsubscribe', 'sr', ['token' => $subscriber->token]);

        // Mail scanners open links on their own: GET must not unsubscribe.
        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('state', 'unsubscribe'));
        $this->assertTrue($subscriber->refresh()->isActive());

        // The page's button posts without a CSRF token (the route is exempt; the token in the URL is the proof).
        $this->post($url)->assertRedirect($url);
        $this->assertNotNull($subscriber->refresh()->unsubscribed_at);

        $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where('state', 'unsubscribed'));
    }

    public function test_one_click_unsubscribe_from_a_mail_app_works_without_a_session(): void
    {
        $subscriber = NewsletterSubscriber::factory()->confirmed()->create(['locale' => 'en']);

        $this->post(
            LocalizedRoutes::url('newsletter.unsubscribe', 'en', ['token' => $subscriber->token]),
            ['List-Unsubscribe' => 'One-Click'],
        )->assertNoContent();

        $this->assertFalse($subscriber->refresh()->isActive());
    }

    public function test_only_the_unsubscribe_links_skip_the_csrf_check(): void
    {
        // Laravel skips the CSRF check while running tests, so assert on the exclusion list itself.
        $excluded = app(PreventRequestForgery::class)->getExcludedPaths();

        $this->assertContains('newsletter/odjava/*', $excluded);
        $this->assertContains('en/newsletter/unsubscribe/*', $excluded);
        $this->assertSame(['newsletter/odjava/*', 'en/newsletter/unsubscribe/*'], array_values(array_filter(
            $excluded,
            fn (string $path) => str_contains($path, 'newsletter'),
        )));
    }
}
