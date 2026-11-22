<?php

namespace Tests\Feature\Admin;

use App\Enums\MediaCollection;
use App\Enums\TranslationStatus;
use App\Models\ActivityLog;
use App\Models\Media;
use App\Models\Partner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PartnerCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Queue::fake();
    }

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
            'name' => 'Sportska apoteka',
            'url' => 'https://partner.example',
            'description' => ['sr' => 'Opis partnera', 'en' => 'Partner description'],
            'benefit' => ['sr' => '10% popusta', 'en' => '10% off'],
            'logo_media_id' => null,
            'is_demo' => false,
            'admin_note' => 'Dozvola tražena mejlom, čeka odgovor.',
            'sort_order' => 2,
            'status' => 'draft',
            'english_confirmed' => false,
            'permission_confirmed' => false,
        ], $overrides);
    }

    public function test_guests_and_inactive_admins_cannot_access(): void
    {
        $this->get('/admin/partners')->assertRedirect('/admin/login');
        $this->post('/admin/partners', $this->payload())->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->inactive()->create())->get('/admin/partners/create')->assertRedirect('/admin/login');
        $this->assertDatabaseCount('partners', 0);
    }

    public function test_index_lists_and_searches(): void
    {
        Partner::factory()->create(['name' => 'Apoteka Zdravlje']);
        Partner::factory()->create(['name' => 'Pekara']);

        $this->actingAs($this->admin())->get('/admin/partners?q=Apoteka')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/partners/Index')
                ->has('partners.data', 1)
                ->where('partners.data.0.name', 'Apoteka Zdravlje'));
    }

    public function test_url_must_be_https(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/partners', $this->payload(['url' => 'http://partner.example']))
            ->assertSessionHasErrors(['url']);
        $this->actingAs($admin)->post('/admin/partners', $this->payload(['url' => 'javascript:alert(1)']))
            ->assertSessionHasErrors(['url']);
        $this->actingAs($admin)->post('/admin/partners', $this->payload(['name' => '']))
            ->assertSessionHasErrors(['name']);

        $this->assertDatabaseCount('partners', 0);
    }

    public function test_draft_is_saved_with_internal_note(): void
    {
        $this->actingAs($this->admin())->post('/admin/partners', $this->payload())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $partner = Partner::query()->sole();
        $this->assertSame('Sportska apoteka', $partner->name);
        $this->assertSame('https://partner.example', $partner->url);
        $this->assertSame('Dozvola tražena mejlom, čeka odgovor.', $partner->admin_note);
        $this->assertSame('10% off', $partner->getTranslation('benefit', 'en'));
        $this->assertSame('draft', $partner->status->value);
        // admin_note is hidden from serialisation so it never leaks to public props.
        $this->assertArrayNotHasKey('admin_note', $partner->toArray());
    }

    public function test_publishing_requires_permission_confirmation(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/partners', $this->payload(['status' => 'published', 'english_confirmed' => true]))
            ->assertSessionHasErrors(['permission_confirmed']);

        $this->assertDatabaseCount('partners', 0);
    }

    public function test_publishing_is_blocked_without_approved_english(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/partners', $this->payload(['status' => 'published', 'permission_confirmed' => true]))
            ->assertSessionHas('error');

        $this->assertSame('draft', Partner::query()->sole()->status->value);
    }

    public function test_publishing_with_permission_and_approved_english(): void
    {
        $logo = Media::factory()->create(['collection' => MediaCollection::Partner]);

        $this->actingAs($this->admin())
            ->post('/admin/partners', $this->payload([
                'status' => 'published', 'permission_confirmed' => true, 'english_confirmed' => true, 'logo_media_id' => $logo->id,
            ]))
            ->assertSessionHas('success');

        $partner = Partner::query()->sole();
        $this->assertSame('published', $partner->status->value);
        $this->assertSame(TranslationStatus::Approved, $partner->translation_status);
        $this->assertSame($logo->id, $partner->logo_media_id);
    }

    public function test_already_published_partner_can_be_resaved_without_reconfirming_permission(): void
    {
        $partner = Partner::factory()->published()->approved()->create();

        $this->actingAs($this->admin())
            ->put("/admin/partners/{$partner->id}", $this->payload([
                'name' => $partner->name,
                'description' => $partner->getTranslations('description'),
                'benefit' => ['sr' => null, 'en' => null],
                'status' => 'published',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame('published', $partner->refresh()->status->value);
    }

    public function test_logo_must_be_from_partner_or_general_collection(): void
    {
        $hero = Media::factory()->create(['collection' => MediaCollection::Hero]);

        $this->actingAs($this->admin())->post('/admin/partners', $this->payload(['logo_media_id' => $hero->id]))
            ->assertSessionHasErrors(['logo_media_id']);
    }

    public function test_edit_screen_and_delete(): void
    {
        $partner = Partner::factory()->create(['admin_note' => 'interno']);
        $admin = $this->admin();

        $this->actingAs($admin)->get("/admin/partners/{$partner->id}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/partners/Form')->where('partner.admin_note', 'interno'));

        $this->actingAs($admin)->delete("/admin/partners/{$partner->id}")->assertRedirect('/admin/partners');
        $this->assertModelMissing($partner);
        $this->assertTrue(ActivityLog::query()->where('action', 'content.deleted')->exists());
    }
}
