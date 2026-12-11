<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_admin_url_renders_a_translated_error_page(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/does-not-exist')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/Error')
                ->where('status', 404)
                // `t` is a flat dictionary with dotted keys.
                ->where('t', fn ($t) => ($t['errors.404_title'] ?? null) === 'Ova stranica je preskočila trening'));
    }
}
