<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'correct-horse-battery-staple-42';

    private const GENERIC_ERROR = 'Mejl adresa ili lozinka nisu ispravni.';

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.ssr.enabled' => false]);
    }

    private function admin(array $attributes = []): User
    {
        return User::factory()->admin()->create(['email' => 'admin@example.test', 'password' => self::PASSWORD, ...$attributes]);
    }

    public function test_login_page_renders_and_is_never_indexed(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('Cache-Control')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertInertia(fn ($page) => $page->component('admin/Login'));
        $response->assertSee('<meta name="robots" content="noindex, nofollow"', false);
    }

    public function test_there_is_no_registration_route(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->assertFalse(Route::has('admin.register'));
        $this->assertFalse(Route::has('password.request'));

        $this->get('/register')->assertNotFound();
        $this->get('/admin/register')->assertNotFound();
        $this->post('/register', ['email' => 'x@example.test', 'password' => 'whatever-123456'])->assertStatus(404);
        $this->assertDatabaseCount('users', 0);

        $registration = collect(Route::getRoutes()->getRoutes())->filter(fn ($r) => str_contains($r->uri(), 'register'));
        $this->assertCount(0, $registration);
    }

    public function test_wrong_password_and_unknown_email_get_the_same_generic_error(): void
    {
        $this->admin();

        $wrongPassword = $this->from('/admin/login')->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'wrong-password']);
        $wrongPassword->assertRedirect('/admin/login');
        $wrongPassword->assertSessionHasErrors(['email' => self::GENERIC_ERROR]);
        $this->assertGuest();
        $wrongPasswordErrors = session('errors')->getBag('default')->toArray();

        $this->flushSession();

        $unknown = $this->from('/admin/login')->post('/admin/login', ['email' => 'nobody@example.test', 'password' => 'wrong-password']);
        $unknown->assertSessionHasErrors(['email' => self::GENERIC_ERROR]);
        $this->assertSame($wrongPasswordErrors, session('errors')->getBag('default')->toArray(), 'error must not reveal whether the email exists');
        $this->assertGuest();
    }

    public function test_login_validation_requires_email_and_password(): void
    {
        $this->from('/admin/login')->post('/admin/login', ['email' => 'not-an-email', 'password' => ''])
            ->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_log_in(): void
    {
        $this->admin(['is_active' => false]);

        $this->from('/admin/login')->post('/admin/login', ['email' => 'admin@example.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors(['email' => self::GENERIC_ERROR]);

        $this->assertGuest();
    }

    public function test_deactivated_admin_with_a_live_session_is_logged_out(): void
    {
        $user = $this->admin(['is_active' => false]);

        $this->actingAs($user)->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_non_admin_role_cannot_reach_the_dashboard_or_log_in(): void
    {
        $user = $this->admin();
        // Simulate a legacy role that UserRole does not know, stored in the DB.
        DB::table('users')->where('id', $user->id)->update(['role' => 'member']);

        $login = $this->from('/admin/login')->post('/admin/login', ['email' => 'admin@example.test', 'password' => self::PASSWORD]);
        $this->assertNotSame(500, $login->getStatusCode(), 'unknown role must not crash the login');
        $login->assertSessionHasErrors(['email' => self::GENERIC_ERROR]);
        $this->assertGuest();

        $this->actingAs(User::query()->findOrFail($user->id))->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_admin_can_log_in_and_see_the_dashboard(): void
    {
        $user = $this->admin();

        $response = $this->post('/admin/login', ['email' => 'ADMIN@example.test', 'password' => self::PASSWORD]);

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->refresh()->last_login_at);
        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'auth.login']);

        $dashboard = $this->get('/admin');
        $dashboard->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn ($page) => $page->component('admin/Dashboard')->has('stats')->has('recentComplaints'));
    }

    public function test_logged_in_admin_visiting_login_is_sent_to_the_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/admin/login')->assertRedirect(route('admin.dashboard'));
    }

    public function test_sixth_login_attempt_within_a_minute_is_throttled(): void
    {
        $this->admin();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'wrong-'.$i])
                ->assertSessionHasErrors('email');
        }

        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => self::PASSWORD])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_guest_hitting_admin_is_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/news')->assertRedirect('/admin/login');
        $this->get('/admin/messages')->assertRedirect('/admin/login');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
    }

    public function test_logout_ends_the_session(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_logout_via_get_is_not_allowed(): void
    {
        $this->actingAs($this->admin());

        $this->get('/admin/logout')->assertStatus(405);
        $this->assertAuthenticated();
    }

    public function test_admin_ui_never_appears_in_robots_or_sitemap(): void
    {
        config(['seo.allow_indexing' => true]);

        $this->assertStringContainsString('Disallow: /admin', $this->get('/robots.txt')->getContent());
        $this->assertStringNotContainsString('/admin', $this->get('/sitemap.xml')->getContent());
    }
}
