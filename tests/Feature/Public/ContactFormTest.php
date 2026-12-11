<?php

namespace Tests\Feature\Public;

use App\Mail\ContactMessageReceivedMail;
use App\Models\ContactMessage;
use App\Support\LocalizedRoutes;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;

class ContactFormTest extends PublicTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->createPages();
    }

    /**
     * @return array<string, mixed>
     */
    private function valid(array $overrides = []): array
    {
        return [
            'name' => 'Marko Marković',
            'email' => 'marko@example.test',
            'phone' => '+381 64 123 4567',
            'subject' => 'Članarina',
            'message' => 'Zanima me cena mesečne članarine za studente.',
            'consent' => '1',
            'website' => '',
            ...$overrides,
        ];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function locales(): iterable
    {
        yield 'sr' => ['sr'];
        yield 'en' => ['en'];
    }

    #[DataProvider('locales')]
    public function test_valid_submission_is_stored_with_hashed_ip_and_queues_notification(string $locale): void
    {
        config(['fitsport.notifications.contact_email' => 'recepcija@example.test']);
        // Centar: clubs are referenced by their id in resources/content/clubs.php.
        $clubId = 3;
        $page = LocalizedRoutes::url('contact', $locale);

        $response = $this->from($page)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.7'])
            ->post(LocalizedRoutes::url('contact', $locale), $this->valid(['location_id' => $clubId]));

        $response->assertRedirect($page);
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success', trans('ui.contact.sent', [], $locale));

        $this->assertDatabaseCount('contact_messages', 1);
        $message = ContactMessage::query()->firstOrFail();
        $this->assertSame('marko@example.test', $message->email);
        $this->assertSame($clubId, $message->location_id);
        $this->assertSame('Centar', $message->club()?->name('sr'));
        $this->assertSame($locale, $message->locale);
        $this->assertNotNull($message->consent_at);
        $this->assertSame('new', $message->status->value);

        // Never a raw IP: only a keyed hash.
        $this->assertFalse(Schema::hasColumn('contact_messages', 'ip'));
        $this->assertFalse(Schema::hasColumn('contact_messages', 'ip_address'));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $message->getRawOriginal('ip_hash'));
        $this->assertNotSame('203.0.113.7', $message->getRawOriginal('ip_hash'));
        $this->assertDatabaseMissing('contact_messages', ['ip_hash' => '203.0.113.7']);

        Mail::assertQueued(ContactMessageReceivedMail::class, fn ($mail) => $mail->hasTo('recepcija@example.test'));
    }

    public function test_no_mail_is_queued_when_no_notification_address_is_configured(): void
    {
        $this->post(LocalizedRoutes::url('contact', 'sr'), $this->valid())->assertSessionHasNoErrors();

        $this->assertDatabaseCount('contact_messages', 1);
        Mail::assertNothingQueued();
        Mail::assertNothingSent();
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidPayloads(): iterable
    {
        yield 'missing email' => [['email' => ''], 'email'];
        yield 'invalid email' => [['email' => 'not-an-email'], 'email'];
        yield 'short message' => [['message' => 'Kratko'], 'message'];
        yield 'missing consent' => [['consent' => null], 'consent'];
        yield 'bad phone' => [['phone' => 'call me maybe'], 'phone'];
        yield 'missing name' => [['name' => ''], 'name'];
        yield 'unknown location' => [['location_id' => 999999], 'location_id'];
        yield 'oversized message' => [['message' => str_repeat('a', 5001)], 'message'];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    #[DataProvider('invalidPayloads')]
    public function test_invalid_submission_is_rejected_and_nothing_is_stored(array $overrides, string $field): void
    {
        $page = LocalizedRoutes::url('contact', 'sr');

        $response = $this->from($page)->post($page, $this->valid($overrides));

        $response->assertRedirect($page);
        $response->assertSessionHasErrors($field);
        $response->assertSessionMissing('success');
        $this->assertDatabaseCount('contact_messages', 0);
        Mail::assertNothingQueued();
    }

    public function test_english_validation_messages_are_in_english(): void
    {
        $page = LocalizedRoutes::url('contact', 'en');

        $response = $this->from($page)->post($page, $this->valid(['email' => '']));

        $response->assertSessionHasErrors('email');
        $error = session('errors')->first('email');
        $this->assertStringNotContainsString('validation.', $error, 'translation key leaked into message');
        $this->assertMatchesRegularExpression('/required|e-?mail/i', $error);
    }

    public function test_honeypot_returns_success_but_stores_nothing(): void
    {
        config(['fitsport.notifications.contact_email' => 'recepcija@example.test']);
        $page = LocalizedRoutes::url('contact', 'sr');

        $response = $this->from($page)->post($page, $this->valid(['website' => 'https://spam.example']));

        $response->assertRedirect($page);
        $response->assertSessionHas('success', trans('ui.contact.sent', [], 'sr'));
        $this->assertDatabaseCount('contact_messages', 0);
        Mail::assertNothingQueued();
    }

    public function test_fourth_submission_within_a_minute_is_throttled(): void
    {
        $url = LocalizedRoutes::url('contact', 'sr');

        for ($i = 0; $i < 3; $i++) {
            $this->post($url, $this->valid())->assertRedirect();
        }

        $this->post($url, $this->valid())->assertStatus(429);
        $this->assertDatabaseCount('contact_messages', 3);
    }

    public function test_throttle_is_shared_across_locales_and_forms(): void
    {
        $this->post(LocalizedRoutes::url('contact', 'sr'), $this->valid())->assertRedirect();
        $this->post(LocalizedRoutes::url('contact', 'en'), $this->valid())->assertRedirect();
        $this->post(LocalizedRoutes::url('feedback', 'sr'), [
            'type' => 'suggestion', 'email' => 'a@example.test', 'subject' => 'Tema', 'message' => 'Dovoljno dugačka poruka.', 'consent' => '1',
        ])->assertRedirect();

        $this->post(LocalizedRoutes::url('contact', 'en'), $this->valid())->assertStatus(429);
    }

    public function test_contact_page_does_not_expose_stored_messages(): void
    {
        ContactMessage::factory()->create(['email' => 'tajno@example.test', 'message' => 'Privatna poruka posetioca']);

        $this->get(LocalizedRoutes::url('contact', 'sr'))
            ->assertOk()
            ->assertDontSee('tajno@example.test', false)
            ->assertDontSee('Privatna poruka posetioca', false);
    }
}
