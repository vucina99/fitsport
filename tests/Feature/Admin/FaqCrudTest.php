<?php

namespace Tests\Feature\Admin;

use App\Enums\TranslationStatus;
use App\Models\ActivityLog;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FaqCrudTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'question' => ['sr' => 'Da li postoji parking?', 'en' => 'Is there parking?'],
            'answer' => ['sr' => 'Da, ispred centra je besplatan parking.', 'en' => 'Yes, there is free parking in front of the centre.'],
            'category' => 'dolazak',
            'sort_order' => 3,
            'status' => 'draft',
            'english_confirmed' => false,
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin/faqs')->assertRedirect('/admin/login');
        $this->post('/admin/faqs', $this->payload())->assertRedirect('/admin/login');
        $this->assertDatabaseCount('faqs', 0);
    }

    public function test_inactive_accounts_cannot_manage_content(): void
    {
        $user = User::factory()->inactive()->create();

        $this->actingAs($user)->get('/admin/faqs')->assertRedirect('/admin/login');
    }

    public function test_admin_sees_the_list_and_can_search(): void
    {
        Faq::factory()->create(['question' => ['sr' => 'Koliko košta članarina?', 'en' => 'How much is membership?']]);
        Faq::factory()->create(['question' => ['sr' => 'Radno vreme?', 'en' => 'Opening hours?']]);

        $this->actingAs($this->admin())
            ->get('/admin/faqs?q=članarina')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/faqs/Index')
                ->has('faqs.data', 1)
                ->where('faqs.data.0.question', 'Koliko košta članarina?'));
    }

    public function test_store_validates_required_serbian_fields(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/faqs', $this->payload(['question' => ['sr' => ''], 'status' => 'bogus']))
            ->assertSessionHasErrors(['question.sr', 'status']);

        $this->assertDatabaseCount('faqs', 0);
    }

    public function test_confirming_english_requires_english_text(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/faqs', $this->payload(['question' => ['en' => ''], 'english_confirmed' => true]))
            ->assertSessionHasErrors(['question.en']);
    }

    public function test_publishing_without_approved_english_keeps_a_draft_and_explains_why(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/faqs', $this->payload(['status' => 'published']))
            ->assertRedirect()
            ->assertSessionHas('error');

        $faq = Faq::query()->sole();
        $this->assertSame('draft', $faq->status->value);
        $this->assertNotSame(TranslationStatus::Approved, $faq->translation_status);
    }

    public function test_publishing_with_confirmed_english_goes_live_and_is_logged(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/admin/faqs', $this->payload(['status' => 'published', 'english_confirmed' => true]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $faq = Faq::query()->sole();
        $this->assertSame('published', $faq->status->value);
        $this->assertSame(TranslationStatus::Approved, $faq->translation_status);
        $this->assertSame($admin->id, $faq->translation_reviewed_by);
        $this->assertTrue(ActivityLog::query()->where('action', 'content.created')->where('subject_id', $faq->id)->exists());
    }

    public function test_editing_serbian_text_sends_english_back_to_review(): void
    {
        $faq = Faq::factory()->published()->approved()->create();

        $this->actingAs($this->admin())
            ->put("/admin/faqs/{$faq->id}", $this->payload([
                'question' => ['sr' => 'Novo pitanje na srpskom?', 'en' => $faq->getTranslation('question', 'en')],
                'answer' => ['sr' => $faq->getTranslation('answer', 'sr'), 'en' => $faq->getTranslation('answer', 'en')],
                'status' => 'published',
            ]))
            ->assertRedirect();

        $faq->refresh();
        $this->assertSame('Novo pitanje na srpskom?', $faq->getTranslation('question', 'sr'));
        $this->assertSame(TranslationStatus::NeedsTranslation, $faq->translation_status);
        // English is no longer approved, so the record cannot stay published.
        $this->assertSame('draft', $faq->status->value);
    }

    public function test_admin_can_delete(): void
    {
        $faq = Faq::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/admin/faqs/{$faq->id}")
            ->assertRedirect('/admin/faqs');

        $this->assertModelMissing($faq);
    }

    public function test_clearing_the_english_text_removes_it(): void
    {
        $faq = Faq::factory()->create();

        $this->actingAs($this->admin())
            ->put("/admin/faqs/{$faq->id}", $this->payload([
                'question' => ['sr' => $faq->getTranslation('question', 'sr'), 'en' => ''],
                'answer' => ['sr' => $faq->getTranslation('answer', 'sr'), 'en' => ''],
            ]))
            ->assertRedirect();

        $this->assertSame('', $faq->refresh()->getTranslation('question', 'en', false) ?? '');
    }

    public function test_confirming_unchanged_english_approves_it(): void
    {
        $faq = Faq::factory()->create(['translation_status' => TranslationStatus::NeedsReview]);

        $this->actingAs($this->admin())
            ->put("/admin/faqs/{$faq->id}", $this->payload([
                'question' => $faq->getTranslations('question'),
                'answer' => $faq->getTranslations('answer'),
                'english_confirmed' => true,
            ]))
            ->assertRedirect();

        $this->assertSame(TranslationStatus::Approved, $faq->refresh()->translation_status);
    }
}
