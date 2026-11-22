<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RedirectAdminTest extends TestCase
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
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'from_path' => '/stari-cenovnik',
            'to_path' => '/cenovnik',
            'status_code' => 301,
            'is_active' => true,
        ], $overrides);
    }

    public function test_guests_and_inactive_admins_are_rejected(): void
    {
        $this->get('/admin/redirects')->assertRedirect('/admin/login');
        $this->post('/admin/redirects', $this->payload())->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->inactive()->create())->get('/admin/redirects')->assertRedirect('/admin/login');
        $this->assertDatabaseCount('redirects', 0);
    }

    public function test_index_lists_redirects_with_hits_and_seo_overview(): void
    {
        config(['seo.allow_indexing' => false]);
        Redirect::factory()->create(['from_path' => '/stara', 'hits' => 0]);
        Redirect::query()->where('from_path', '/stara')->update(['hits' => 12, 'last_hit_at' => now()]);
        Location::factory()->verified()->approved()->create();
        Location::factory()->demo()->create();
        Page::factory()->published()->create(['key' => 'about']);
        Page::factory()->legal()->published()->create(['key' => 'privacy']);

        $this->actingAs($this->admin())
            ->get('/admin/redirects')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/redirects/Index')
                ->has('redirects.data', 1)
                ->where('redirects.data.0.hits', 12)
                ->whereNot('redirects.data.0.last_hit_at', null)
                ->where('seoOverview.allow_indexing', false)
                ->where('seoOverview.indexable_locations', 1)
                ->where('seoOverview.demo_locations', 1)
                ->where('seoOverview.indexable_pages', 1)
                ->where('seoOverview.sitemap_url', fn ($url) => str_ends_with($url, '/sitemap.xml')));
    }

    public function test_store_normalizes_the_source_path_and_logs(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/redirects', $this->payload(['from_path' => '/Stari-Cenovnik/?x=1']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $redirect = Redirect::query()->sole();
        $this->assertSame('/Stari-Cenovnik', $redirect->from_path);
        $this->assertSame(301, $redirect->status_code);
        $this->assertTrue(ActivityLog::query()->where('action', 'redirect.created')->exists());
    }

    public function test_store_validates_input(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/redirects', $this->payload(['from_path' => 'bez-kose-crte', 'to_path' => 'javascript:alert(1)', 'status_code' => 307]))
            ->assertSessionHasErrors(['from_path', 'to_path', 'status_code']);

        $this->actingAs($this->admin())
            ->post('/admin/redirects', $this->payload(['to_path' => '//evil.example.com']))
            ->assertSessionHasErrors('to_path');

        $this->assertDatabaseCount('redirects', 0);
    }

    public function test_duplicate_source_is_rejected(): void
    {
        Redirect::factory()->create(['from_path' => '/stari-cenovnik']);

        $this->actingAs($this->admin())
            ->post('/admin/redirects', $this->payload(['from_path' => '/stari-cenovnik/']))
            ->assertSessionHasErrors('from_path');
    }

    public function test_chains_and_loops_are_rejected(): void
    {
        Redirect::factory()->create(['from_path' => '/a', 'to_path' => '/cenovnik']);

        // Target is itself redirected: /b -> /a -> /cenovnik.
        $this->actingAs($this->admin())
            ->post('/admin/redirects', $this->payload(['from_path' => '/b', 'to_path' => '/a']))
            ->assertSessionHasErrors('to_path');

        // Something already points to the new source: /x -> /a would make /a's source a target.
        Redirect::factory()->create(['from_path' => '/c', 'to_path' => '/d']);
        $this->actingAs($this->admin())
            ->post('/admin/redirects', $this->payload(['from_path' => '/d', 'to_path' => '/kontakt']))
            ->assertSessionHasErrors('to_path');

        // Self loop.
        $this->actingAs($this->admin())
            ->post('/admin/redirects', $this->payload(['from_path' => '/e', 'to_path' => '/e/']))
            ->assertSessionHasErrors('to_path');

        $this->assertDatabaseCount('redirects', 2);
    }

    public function test_live_pages_and_admin_paths_cannot_be_redirected(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/redirects', $this->payload(['from_path' => '/kontakt', 'to_path' => '/o-nama']))
            ->assertSessionHasErrors('from_path');

        $this->actingAs($this->admin())
            ->post('/admin/redirects', $this->payload(['from_path' => '/admin/login', 'to_path' => '/o-nama']))
            ->assertSessionHasErrors('from_path');

        $this->actingAs($this->admin())
            ->post('/admin/redirects', $this->payload(['from_path' => '/', 'to_path' => '/o-nama']))
            ->assertSessionHasErrors('from_path');

        $this->assertDatabaseCount('redirects', 0);
    }

    public function test_external_target_is_allowed(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/redirects', $this->payload(['from_path' => '/instagram', 'to_path' => 'https://www.instagram.com/example', 'status_code' => 302]))
            ->assertSessionHasNoErrors();

        $this->assertSame(302, Redirect::query()->sole()->status_code);
    }

    public function test_update_and_destroy(): void
    {
        $redirect = Redirect::factory()->create(['from_path' => '/stara', 'to_path' => '/kontakt']);

        // Updating the same row does not count as a chain with itself.
        $this->actingAs($this->admin())
            ->put("/admin/redirects/{$redirect->id}", $this->payload(['from_path' => '/stara', 'to_path' => '/o-nama', 'is_active' => false]))
            ->assertSessionHasNoErrors();

        $redirect->refresh();
        $this->assertSame('/o-nama', $redirect->to_path);
        $this->assertFalse($redirect->is_active);

        $this->actingAs($this->admin())->delete("/admin/redirects/{$redirect->id}")->assertRedirect();
        $this->assertModelMissing($redirect);
        $this->assertTrue(ActivityLog::query()->where('action', 'redirect.deleted')->exists());
    }

    public function test_saved_redirect_is_served_publicly(): void
    {
        $this->actingAs($this->admin())->post('/admin/redirects', $this->payload(['from_path' => '/stara-stranica', 'to_path' => '/kontakt']));

        auth()->logout();
        $this->get('/stara-stranica')->assertRedirect('/kontakt')->assertStatus(301);
    }
}
