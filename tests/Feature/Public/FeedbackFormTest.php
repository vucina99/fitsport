<?php

namespace Tests\Feature\Public;

use App\Mail\ComplaintReceivedMail;
use App\Models\Complaint;
use App\Support\LocalizedRoutes;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class FeedbackFormTest extends PublicTestCase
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
            'type' => 'complaint',
            'name' => 'Jelena',
            'email' => 'jelena@example.test',
            'phone' => '',
            'subject' => 'Klima u sali',
            'message' => 'Klima uređaj u velikoj sali ne radi već nedelju dana.',
            'consent' => '1',
            'website' => '',
            ...$overrides,
        ];
    }

    public function test_valid_complaint_is_stored_and_reference_is_shown_in_flash(): void
    {
        config(['fitsport.notifications.complaint_email' => 'uprava@example.test']);
        $page = LocalizedRoutes::url('feedback', 'sr');

        $response = $this->from($page)->post($page, $this->valid());

        $response->assertRedirect($page);
        $response->assertSessionHasNoErrors();

        $complaint = Complaint::query()->sole();
        $this->assertMatchesRegularExpression('/^FS-\d{4}-[2-9A-HJKMNP-Z]{4}$/', $complaint->reference);
        $this->assertSame('complaint', $complaint->type->value);
        $this->assertSame('new', $complaint->status->value);
        $this->assertSame('sr', $complaint->locale);
        $this->assertNotNull($complaint->consent_at);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $complaint->getRawOriginal('ip_hash'));
        $this->assertFalse(Schema::hasColumn('complaints', 'ip'));

        $flash = session('success');
        $this->assertSame(trans('ui.feedback.sent', ['reference' => $complaint->reference], 'sr'), $flash);
        $this->assertStringContainsString($complaint->reference, $flash);

        Mail::assertQueued(ComplaintReceivedMail::class, fn ($mail) => $mail->hasTo('uprava@example.test'));
    }

    public function test_english_submission_stores_english_locale_and_english_flash(): void
    {
        $page = LocalizedRoutes::url('feedback', 'en');

        $this->from($page)->post($page, $this->valid(['type' => 'praise', 'name' => '']))->assertRedirect($page);

        $complaint = Complaint::query()->sole();
        $this->assertSame('en', $complaint->locale);
        $this->assertNull($complaint->name);
        $this->assertSame(trans('ui.feedback.sent', ['reference' => $complaint->reference], 'en'), session('success'));
    }

    public function test_invalid_type_is_rejected(): void
    {
        $page = LocalizedRoutes::url('feedback', 'sr');

        $this->from($page)->post($page, $this->valid(['type' => 'threat']))
            ->assertRedirect($page)
            ->assertSessionHasErrors('type');

        $this->assertDatabaseCount('complaints', 0);
    }

    public function test_missing_email_subject_and_consent_are_rejected(): void
    {
        $page = LocalizedRoutes::url('feedback', 'sr');

        $this->from($page)->post($page, $this->valid(['email' => '', 'subject' => '', 'consent' => null]))
            ->assertSessionHasErrors(['email', 'subject', 'consent']);

        $this->assertDatabaseCount('complaints', 0);
        Mail::assertNothingQueued();
    }

    public function test_honeypot_returns_generic_success_and_stores_nothing(): void
    {
        $page = LocalizedRoutes::url('feedback', 'sr');

        $response = $this->from($page)->post($page, $this->valid(['website' => 'x']));

        $response->assertRedirect($page)->assertSessionHas('success');
        $this->assertDatabaseCount('complaints', 0);
    }

    public function test_feedback_form_is_throttled(): void
    {
        $url = LocalizedRoutes::url('feedback', 'sr');
        for ($i = 0; $i < 3; $i++) {
            $this->post($url, $this->valid())->assertRedirect();
        }

        $this->post($url, $this->valid())->assertStatus(429);
        $this->assertDatabaseCount('complaints', 3);
    }

    public function test_complaint_data_is_never_present_in_public_pages_or_props(): void
    {
        config(['seo.allow_indexing' => true]);
        $complaint = Complaint::factory()->create([
            'reference' => 'FS-2611-QQQQ',
            'subject' => 'Strogo poverljiva žalba',
            'email' => 'poverljivo@example.test',
            'message' => 'Detalji koje javnost ne sme da vidi.',
        ]);

        $needles = [$complaint->reference, 'Strogo poverljiva žalba', 'poverljivo@example.test', 'Detalji koje javnost ne sme da vidi.'];

        foreach (LocalizedRoutes::LOCALES as $locale) {
            foreach (['home', 'feedback', 'contact', 'news', 'faq'] as $key) {
                $response = $this->get(LocalizedRoutes::url($key, $locale));
                $response->assertOk();
                $props = json_encode($this->props($response), JSON_UNESCAPED_UNICODE);
                foreach ($needles as $needle) {
                    $this->assertStringNotContainsString($needle, $props, "{$locale}.{$key} props leak complaint data");
                    $response->assertDontSee($needle, false);
                }
                $this->assertArrayNotHasKey('adminBadges', $this->props($response));
            }
        }

        $sitemap = $this->get('/sitemap.xml')->getContent();
        foreach ($needles as $needle) {
            $this->assertStringNotContainsString($needle, $sitemap);
        }
    }
}
