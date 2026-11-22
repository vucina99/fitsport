<?php

namespace Tests\Feature\Admin;

use App\Enums\TranslationStatus;
use App\Models\ActivityLog;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PageAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payloadFor(Page $page, array $overrides = []): array
    {
        $texts = fn (string $f) => ['sr' => (string) $page->getTranslation($f, 'sr', false), 'en' => (string) $page->getTranslation($f, 'en', false)];

        return array_merge([
            'title' => $texts('title'),
            'lead' => $texts('lead'),
            'body' => $texts('body'),
            'seo_title' => $texts('seo_title'),
            'seo_description' => $texts('seo_description'),
            'is_indexable' => $page->is_indexable,
            'status' => $page->status->value,
            'english_confirmed' => false,
        ], $overrides);
    }

    public function test_guests_and_inactive_admins_are_rejected(): void
    {
        $page = Page::factory()->create(['key' => 'about']);

        $this->get('/admin/pages')->assertRedirect('/admin/login');
        $this->put('/admin/pages/about', $this->payloadFor($page))->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->inactive()->create())->get('/admin/pages/about/edit')->assertRedirect('/admin/login');
    }

    public function test_index_lists_pages_in_registry_order_and_flags_legal_drafts(): void
    {
        Page::factory()->legal()->create(['key' => 'privacy']);
        Page::factory()->create(['key' => 'home']);

        $this->actingAs($this->admin())
            ->get('/admin/pages')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/pages/Index')
                ->has('pages', 2)
                ->where('pages.0.key', 'home')
                ->where('pages.1.key', 'privacy')
                ->where('pages.1.legal_draft', true)
                ->where('pages.1.is_indexable', false));
    }

    public function test_pages_cannot_be_created_or_deleted(): void
    {
        $page = Page::factory()->create(['key' => 'about']);

        $this->actingAs($this->admin())->get('/admin/pages/create')->assertStatus(405);
        $this->actingAs($this->admin())->post('/admin/pages', [])->assertStatus(405);
        $this->actingAs($this->admin())->delete('/admin/pages/about')->assertStatus(405);
        $this->assertModelExists($page);
    }

    public function test_edit_screen_uses_the_page_key(): void
    {
        Page::factory()->create(['key' => 'home', 'title' => ['sr' => 'Snaga|u pokretu', 'en' => 'Strength|in motion']]);

        $this->actingAs($this->admin())
            ->get('/admin/pages/home/edit')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/pages/Form')
                ->where('page.key', 'home')
                ->where('page.title.sr', 'Snaga|u pokretu'));
    }

    public function test_update_validates_input(): void
    {
        $page = Page::factory()->create(['key' => 'about']);

        $this->actingAs($this->admin())
            ->put('/admin/pages/about', $this->payloadFor($page, [
                'title' => ['sr' => '', 'en' => ''],
                'seo_description' => ['sr' => str_repeat('x', 171), 'en' => ''],
                'status' => 'archived',
            ]))
            ->assertSessionHasErrors(['title.sr', 'seo_description.sr', 'status']);

        $this->actingAs($this->admin())
            ->put('/admin/pages/about', $this->payloadFor($page, ['title' => ['sr' => 'O nama', 'en' => ''], 'english_confirmed' => true]))
            ->assertSessionHasErrors('title.en');
    }

    public function test_serbian_edit_sets_needs_translation_and_unpublishes(): void
    {
        $page = Page::factory()->published()->approved()->create(['key' => 'about']);

        $this->actingAs($this->admin())
            ->put('/admin/pages/about', $this->payloadFor($page, [
                'lead' => ['sr' => 'Novi uvod', 'en' => (string) $page->getTranslation('lead', 'en')],
                'status' => 'published',
            ]))
            ->assertSessionHas('error');

        $page->refresh();
        $this->assertSame('Novi uvod', $page->getTranslation('lead', 'sr'));
        $this->assertSame(TranslationStatus::NeedsTranslation, $page->translation_status);
        $this->assertSame('draft', $page->status->value);
    }

    public function test_confirmed_english_edit_approves_and_publishes(): void
    {
        $admin = $this->admin();
        $page = Page::factory()->create(['key' => 'about']);

        $this->actingAs($admin)
            ->put('/admin/pages/about', $this->payloadFor($page, [
                'body' => ['sr' => (string) $page->getTranslation('body', 'sr'), 'en' => '<p>Reviewed text</p>'],
                'status' => 'published',
                'english_confirmed' => true,
            ]))
            ->assertSessionHas('success');

        $page->refresh();
        $this->assertSame(TranslationStatus::Approved, $page->translation_status);
        $this->assertSame('published', $page->status->value);
        $this->assertSame($admin->id, $page->translation_reviewed_by);
        $this->assertTrue(ActivityLog::query()->where('action', 'content.updated')->where('subject_id', $page->id)->exists());
    }

    public function test_publish_is_blocked_without_approved_translation(): void
    {
        $page = Page::factory()->create(['key' => 'about']);

        $this->actingAs($this->admin())
            ->put('/admin/pages/about', $this->payloadFor($page, ['status' => 'published']))
            ->assertSessionHas('error', fn ($m) => str_starts_with($m, 'Sačuvano kao nacrt.'));

        $this->assertSame('draft', $page->refresh()->status->value);
    }

    public function test_rich_text_body_is_sanitized(): void
    {
        $page = Page::factory()->create(['key' => 'about']);

        $this->actingAs($this->admin())
            ->put('/admin/pages/about', $this->payloadFor($page, [
                'body' => ['sr' => '<p>Tekst</p><script>alert(1)</script>', 'en' => (string) $page->getTranslation('body', 'en')],
            ]));

        $this->assertStringNotContainsString('<script', (string) $page->refresh()->getTranslation('body', 'sr'));
    }

    public function test_legal_approval_requires_confirmation(): void
    {
        $page = Page::factory()->legal()->create(['key' => 'privacy']);

        $this->actingAs($this->admin())
            ->post('/admin/pages/privacy/legal-approve', [])
            ->assertSessionHasErrors('confirmed');

        $this->assertNull($page->refresh()->legal_approved_at);
        $this->assertTrue($page->isLegalDraft());
    }

    public function test_legal_approval_sets_timestamp_and_is_logged(): void
    {
        $page = Page::factory()->legal()->published()->approved()->create(['key' => 'privacy']);
        $this->assertFalse($page->isIndexableNow());

        $this->actingAs($this->admin())
            ->post('/admin/pages/privacy/legal-approve', ['confirmed' => true])
            ->assertRedirect('/admin/pages/privacy/edit')
            ->assertSessionHas('success');

        $page->refresh();
        $this->assertNotNull($page->legal_approved_at);
        $this->assertTrue($page->isIndexableNow());
        $this->assertTrue(ActivityLog::query()->where('action', 'page.legal_approved')->exists());
    }

    public function test_non_legal_page_cannot_be_legally_approved(): void
    {
        Page::factory()->create(['key' => 'about']);

        $this->actingAs($this->admin())
            ->post('/admin/pages/about/legal-approve', ['confirmed' => true])
            ->assertSessionHasErrors('confirmed');
    }

    public function test_editing_approved_legal_text_requires_new_approval(): void
    {
        $page = Page::factory()->legal()->create(['key' => 'cookies']);
        $page->forceFill(['legal_approved_at' => now()])->save();

        $this->actingAs($this->admin())
            ->put('/admin/pages/cookies', $this->payloadFor($page, [
                'body' => ['sr' => '<p>Izmenjeni uslovi</p>', 'en' => (string) $page->getTranslation('body', 'en')],
            ]))
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'novo pravno odobrenje'));

        $this->assertNull($page->refresh()->legal_approved_at);

        // SEO-only edits keep the approval.
        $page->forceFill(['legal_approved_at' => now()])->save();
        $this->actingAs($this->admin())
            ->put('/admin/pages/cookies', $this->payloadFor($page->refresh(), [
                'seo_title' => ['sr' => 'Novi SEO naslov', 'en' => (string) $page->getTranslation('seo_title', 'en')],
            ]));
        $this->assertNotNull($page->refresh()->legal_approved_at);
    }
}
