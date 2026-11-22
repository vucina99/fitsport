<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use App\Support\PublicContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SettingsAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  array<string, bool>  $verified
     * @return array<string, mixed>
     */
    private function payload(array $values = [], array $verified = []): array
    {
        return [
            'values' => array_merge([
                'site_name' => 'Fit Sport',
                'contact_phone' => '+381 13 000 000',
                'contact_email' => 'info@example.com',
                'social_instagram' => 'https://www.instagram.com/example',
                'social_facebook' => '',
                'social_tiktok' => '',
                'analytics_id' => '',
                'meta_pixel_id' => '',
            ], $values),
            'verified' => $verified,
        ];
    }

    public function test_guests_and_inactive_admins_are_rejected(): void
    {
        $this->get('/admin/settings')->assertRedirect('/admin/login');
        $this->put('/admin/settings', $this->payload())->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->inactive()->create())->get('/admin/settings')->assertRedirect('/admin/login');
        $this->assertDatabaseCount('settings', 0);
    }

    public function test_edit_shows_all_keys_with_verified_state(): void
    {
        Setting::query()->create(['key' => 'contact.phone', 'value' => '+381 13 111 111', 'is_verified' => true, 'note' => 'Sa starog sajta']);

        $this->actingAs($this->admin())
            ->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/settings/Edit')
                ->has('fields', 8)
                ->where('fields.1.key', 'contact.phone')
                ->where('fields.1.value', '+381 13 111 111')
                ->where('fields.1.is_verified', true)
                ->where('fields.1.note', 'Sa starog sajta')
                ->where('fields.7.field', 'meta_pixel_id')
                ->where('fields.7.key', 'meta.pixel_id')
                ->where('fields.7.label', 'Meta Pixel ID')
                ->where('fields.7.value', ''));
    }

    public function test_meta_pixel_id_accepts_only_digits(): void
    {
        foreach (['abc1234567890', '123456789', '123456789012345678901', '1234 5678 9012', '<script>1234567890</script>'] as $bad) {
            $this->actingAs($this->admin())
                ->put('/admin/settings', $this->payload(['meta_pixel_id' => $bad]))
                ->assertSessionHasErrors(['values.meta_pixel_id' => 'Meta Pixel ID sadrži samo cifre, od 10 do 20 cifara.']);
        }
        $this->assertNull(Setting::get('meta.pixel_id'));

        $this->actingAs($this->admin())
            ->put('/admin/settings', $this->payload(['meta_pixel_id' => ' 1234567890123456 ']))
            ->assertSessionHasNoErrors();

        $this->assertSame('1234567890123456', Setting::get('meta.pixel_id'));

        // Clearing the field removes the id again.
        $this->actingAs($this->admin())
            ->put('/admin/settings', $this->payload(['meta_pixel_id' => '']))
            ->assertSessionHasNoErrors();
        $this->assertNull(Setting::get('meta.pixel_id'));
    }

    public function test_blank_tracking_ids_are_shared_as_null(): void
    {
        Setting::query()->create(['key' => 'analytics.id', 'value' => '   ', 'is_verified' => false]);
        Setting::query()->create(['key' => 'meta.pixel_id', 'value' => null, 'is_verified' => false]);

        $this->assertSame(['gaId' => null, 'pixelId' => null], app(PublicContext::class)->tracking());
        $this->assertSame(['gaId' => null, 'pixelId' => null], app(PublicContext::class)->site('sr')['tracking']);
    }

    public function test_update_validates_values(): void
    {
        $this->actingAs($this->admin())
            ->put('/admin/settings', $this->payload([
                'site_name' => '',
                'contact_email' => 'nije-email',
                'social_instagram' => 'https://evil.example.com/profile',
                'analytics_id' => 'UA-123',
            ]))
            ->assertSessionHasErrors(['values.site_name', 'values.contact_email', 'values.social_instagram', 'values.analytics_id']);

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_tiktok_accepts_only_a_tiktok_profile_and_reaches_the_site(): void
    {
        foreach (['https://evil.example.com/@fitsport', 'http://www.tiktok.com/@fitsport', 'https://www.tiktok.com/video/123'] as $bad) {
            $this->actingAs($this->admin())
                ->put('/admin/settings', $this->payload(['social_tiktok' => $bad]))
                ->assertSessionHasErrors('values.social_tiktok');
        }

        $this->actingAs($this->admin())
            ->put('/admin/settings', $this->payload(['social_tiktok' => 'https://www.tiktok.com/@fitsport.test']))
            ->assertSessionHasNoErrors();

        $this->assertSame('https://www.tiktok.com/@fitsport.test', Setting::get('social.tiktok'));
        $socials = app(PublicContext::class)->site('sr')['socials'];
        $this->assertContains('tiktok', array_column($socials, 'key'));
    }

    public function test_empty_value_cannot_be_marked_verified(): void
    {
        $this->actingAs($this->admin())
            ->put('/admin/settings', $this->payload(['social_facebook' => ''], ['social_facebook' => true]))
            ->assertSessionHasErrors('verified.social_facebook');
    }

    public function test_update_persists_values_and_verified_flags(): void
    {
        Setting::query()->create(['key' => 'contact.email', 'value' => 'old@example.com', 'is_verified' => true]);

        $this->actingAs($this->admin())
            ->put('/admin/settings', $this->payload(['analytics_id' => 'G-ABC1234'], ['contact_phone' => true, 'contact_email' => false]))
            ->assertRedirect('/admin/settings')
            ->assertSessionHas('success');

        $this->assertSame('+381 13 000 000', Setting::get('contact.phone'));
        $this->assertSame('G-ABC1234', Setting::get('analytics.id'));
        $this->assertTrue(Setting::isVerified('contact.phone'));
        $this->assertFalse(Setting::isVerified('contact.email'));
        $this->assertNull(Setting::get('social.facebook'));

        // Only verified values reach structured data.
        $verified = Setting::verified();
        $this->assertArrayHasKey('contact.phone', $verified);
        $this->assertArrayNotHasKey('contact.email', $verified);

        $log = ActivityLog::query()->where('action', 'settings.updated')->sole();
        $this->assertContains('contact.phone', $log->properties['keys']);
        $this->assertStringNotContainsString('000 000', json_encode($log->properties));
    }

    public function test_verified_organization_data_appears_on_home_only_when_confirmed(): void
    {
        Setting::query()->create(['key' => 'contact.phone', 'value' => '+381 13 999 999', 'is_verified' => false]);

        $this->actingAs($this->admin())
            ->put('/admin/settings', $this->payload(['contact_phone' => '+381 13 999 999'], ['contact_phone' => true]));

        $this->assertSame(['contact.phone' => '+381 13 999 999'], array_intersect_key(Setting::verified(), ['contact.phone' => true]));
    }
}
