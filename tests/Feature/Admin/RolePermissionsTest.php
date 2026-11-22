<?php

namespace Tests\Feature\Admin;

use App\Enums\ComplaintStatus;
use App\Enums\UserRole;
use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Location;
use App\Models\Redirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RolePermissionsTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'role-test-password-2026';

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.ssr.enabled' => false]);
        Mail::fake();
    }

    /**
     * Routes that only administrators may use.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function adminOnlyRoutes(): array
    {
        return [
            'users index' => ['get', '/admin/users'],
            'users create' => ['get', '/admin/users/create'],
            'users store' => ['post', '/admin/users'],
            'settings edit' => ['get', '/admin/settings'],
            'settings update' => ['put', '/admin/settings'],
            'redirects index' => ['get', '/admin/redirects'],
            'redirects store' => ['post', '/admin/redirects'],
            'activity log' => ['get', '/admin/activity'],
        ];
    }

    /**
     * Content routes that reception may not use.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function contentRoutes(): array
    {
        return [
            'faqs index' => ['get', '/admin/faqs'],
            'faqs create' => ['get', '/admin/faqs/create'],
            'faqs store' => ['post', '/admin/faqs'],
            'locations index' => ['get', '/admin/locations'],
            'locations create' => ['get', '/admin/locations/create'],
            'pages index' => ['get', '/admin/pages'],
            'news index' => ['get', '/admin/news'],
            'partners index' => ['get', '/admin/partners'],
            'media index' => ['get', '/admin/media'],
            'media picker' => ['get', '/admin/media/picker'],
            'prices index' => ['get', '/admin/prices'],
            'price categories' => ['get', '/admin/price-categories'],
            'training types' => ['get', '/admin/training-types'],
            'trainers' => ['get', '/admin/trainers'],
            'sessions' => ['get', '/admin/sessions'],
            'translations queue' => ['get', '/admin/translations'],
        ];
    }

    public function test_roles_have_serbian_labels_and_descriptions(): void
    {
        $this->assertSame(['admin', 'editor', 'reception'], UserRole::values());
        $this->assertSame('Administrator', UserRole::Admin->label());
        $this->assertSame('Urednik', UserRole::Editor->label());
        $this->assertSame('Recepcija', UserRole::Reception->label());

        foreach (UserRole::cases() as $role) {
            $this->assertNotSame('', $role->description());
            $this->assertStringNotContainsString("\u{2014}", $role->description(), 'no em dashes in UI text');
        }
    }

    public function test_permission_helpers_follow_the_matrix(): void
    {
        $admin = User::factory()->admin()->make();
        $editor = User::factory()->editor()->make();
        $reception = User::factory()->reception()->make();
        $inactiveEditor = User::factory()->editor()->inactive()->make();

        $this->assertTrue($admin->canManageContent() && $admin->canManageUsers() && $admin->canUseInbox() && $admin->canManageSettings());
        $this->assertTrue($editor->canManageContent() && $editor->canUseInbox());
        $this->assertFalse($editor->canManageUsers() || $editor->canManageSettings());
        $this->assertTrue($reception->canUseInbox());
        $this->assertFalse($reception->canManageContent() || $reception->canManageUsers() || $reception->canManageSettings());

        $this->assertFalse($inactiveEditor->canAccessAdmin());
        $this->assertFalse($inactiveEditor->canManageContent());
        $this->assertFalse($inactiveEditor->canUseInbox());

        $this->assertTrue($editor->hasRole('editor', UserRole::Admin));
        $this->assertFalse($editor->hasRole(UserRole::Admin, 'unknown'));
    }

    public function test_unknown_stored_role_denies_everything_without_crashing(): void
    {
        $user = User::factory()->create();
        DB::table('users')->where('id', $user->id)->update(['role' => 'superuser']);
        $user = User::query()->findOrFail($user->id);

        $this->assertNull($user->currentRole());
        $this->assertFalse($user->canAccessAdmin());
        $this->assertFalse($user->canUseInbox());
        $this->assertFalse($user->hasRole('superuser'));

        $this->actingAs($user)->get('/admin/messages')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_from_the_new_modules(): void
    {
        $this->get('/admin/users')->assertRedirect('/admin/login');
        $this->get('/admin/account')->assertRedirect('/admin/login');
        $this->put('/admin/account', ['name' => 'X'])->assertRedirect('/admin/login');
        $this->get('/admin/settings')->assertRedirect('/admin/login');
    }

    #[DataProvider('adminOnlyRoutes')]
    public function test_editor_cannot_reach_admin_only_routes(string $method, string $uri): void
    {
        $this->actingAs(User::factory()->editor()->create())->{$method}($uri)->assertForbidden();
    }

    #[DataProvider('adminOnlyRoutes')]
    public function test_reception_cannot_reach_admin_only_routes(string $method, string $uri): void
    {
        $this->actingAs(User::factory()->reception()->create())->{$method}($uri)->assertForbidden();
    }

    #[DataProvider('contentRoutes')]
    public function test_reception_cannot_use_content_routes(string $method, string $uri): void
    {
        $this->actingAs(User::factory()->reception()->create())->{$method}($uri)->assertForbidden();
    }

    public function test_editor_can_open_every_content_screen_and_the_inbox(): void
    {
        $editor = User::factory()->editor()->create();

        $reads = array_filter(self::contentRoutes(), fn (array $route) => $route[0] === 'get');
        foreach ($reads as [, $uri]) {
            $this->actingAs($editor)->get($uri)->assertOk();
        }

        $this->actingAs($editor)->get('/admin/messages')->assertOk();
        $this->actingAs($editor)->get('/admin/complaints')->assertOk();
    }

    public function test_editor_can_create_content(): void
    {
        $this->actingAs(User::factory()->editor()->create())
            ->post('/admin/faqs', [
                'question' => ['sr' => 'Da li postoji parking?', 'en' => ''],
                'answer' => ['sr' => 'Da, ispred centra.', 'en' => ''],
                'status' => 'draft',
                'english_confirmed' => false,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('faqs', 1);
    }

    public function test_reception_cannot_edit_or_delete_existing_content(): void
    {
        $reception = User::factory()->reception()->create();
        $faq = Faq::factory()->create();
        $location = Location::factory()->create();

        $this->actingAs($reception)->get("/admin/faqs/{$faq->id}/edit")->assertForbidden();
        $this->actingAs($reception)->put("/admin/faqs/{$faq->id}", ['question' => ['sr' => 'Izmena']])->assertForbidden();
        $this->actingAs($reception)->delete("/admin/faqs/{$faq->id}")->assertForbidden();
        $this->actingAs($reception)->get("/admin/locations/{$location->slug}/edit")->assertForbidden();

        $this->assertModelExists($faq);
        $this->assertNotSame('Izmena', $faq->refresh()->getTranslation('question', 'sr'));
    }

    public function test_editor_cannot_change_or_delete_redirects(): void
    {
        $redirect = Redirect::factory()->create();
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)->put("/admin/redirects/{$redirect->id}", ['from_path' => '/x', 'to_path' => '/y', 'status_code' => 301])->assertForbidden();
        $this->actingAs($editor)->delete("/admin/redirects/{$redirect->id}")->assertForbidden();
        $this->assertModelExists($redirect);
    }

    public function test_reception_works_messages_and_complaints(): void
    {
        $reception = User::factory()->reception()->create();
        $message = ContactMessage::factory()->create();
        $complaint = Complaint::factory()->create();

        $this->actingAs($reception)->get('/admin/messages')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/messages/Index'));
        $this->actingAs($reception)->get("/admin/messages/{$message->id}")->assertOk();
        $this->actingAs($reception)->post("/admin/messages/{$message->id}/archive")->assertRedirect();
        $this->assertSame('archived', $message->refresh()->status->value);

        $this->actingAs($reception)->get('/admin/complaints')->assertOk();
        $this->actingAs($reception)->get("/admin/complaints/{$complaint->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/complaints/Show')
                ->where('admins', fn ($admins) => collect($admins)->pluck('id')->contains($reception->id)));
        $this->actingAs($reception)->post("/admin/complaints/{$complaint->id}/status", ['status' => 'in_review'])
            ->assertSessionHasNoErrors();
        $this->actingAs($reception)->post("/admin/complaints/{$complaint->id}/note", ['body' => 'Član je pozvan telefonom.'])
            ->assertSessionHasNoErrors();
        $this->actingAs($reception)->post("/admin/complaints/{$complaint->id}/assign", ['user_id' => $reception->id])
            ->assertSessionHasNoErrors();

        $complaint->refresh();
        $this->assertSame(ComplaintStatus::InReview, $complaint->status);
        $this->assertSame($reception->id, $complaint->assigned_to);
    }

    public function test_only_admins_can_permanently_delete_inbox_records(): void
    {
        $message = ContactMessage::factory()->create();
        $complaint = Complaint::factory()->create();

        foreach ([User::factory()->reception()->create(), User::factory()->editor()->create()] as $user) {
            $this->actingAs($user)->delete("/admin/messages/{$message->id}")->assertForbidden();
            $this->actingAs($user)->delete("/admin/complaints/{$complaint->id}")->assertForbidden();
        }
        $this->assertModelExists($message);
        $this->assertModelExists($complaint);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->delete("/admin/messages/{$message->id}")->assertRedirect();
        $this->actingAs($admin)->delete("/admin/complaints/{$complaint->id}")->assertRedirect();
        $this->assertModelMissing($message);
        $this->assertModelMissing($complaint);
    }

    public function test_complaints_cannot_be_assigned_to_inactive_or_unknown_role_accounts(): void
    {
        $complaint = Complaint::factory()->create();
        $inactiveReception = User::factory()->reception()->inactive()->create();
        $unknown = User::factory()->create();
        DB::table('users')->where('id', $unknown->id)->update(['role' => 'member']);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/assign", ['user_id' => $inactiveReception->id])
            ->assertSessionHasErrors('user_id');
        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/assign", ['user_id' => $unknown->id])
            ->assertSessionHasErrors('user_id');
        $this->assertNull($complaint->refresh()->assigned_to);
    }

    public function test_every_role_can_log_in_and_open_the_dashboard(): void
    {
        foreach (['admin', 'editor', 'reception'] as $role) {
            $user = User::factory()->{$role}()->create(['email' => "{$role}@example.test", 'password' => self::PASSWORD]);

            $this->post('/admin/login', ['email' => "{$role}@example.test", 'password' => self::PASSWORD])
                ->assertRedirect(route('admin.dashboard'));
            $this->assertAuthenticatedAs($user);
            $this->get('/admin')->assertOk();

            $this->post('/admin/logout');
        }
    }

    public function test_dashboard_for_reception_only_contains_inbox_widgets(): void
    {
        Location::factory()->create();
        Complaint::factory()->create();

        $this->actingAs(User::factory()->reception()->create())->get('/admin')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/Dashboard')
                ->has('stats.newMessages')
                ->has('stats.newComplaints')
                ->has('stats.openComplaints')
                ->missing('stats.draftNews')
                ->missing('stats.unconfirmedPrices')
                ->missing('stats.sessionsThisWeek')
                ->has('locations', 0)
                ->has('pendingTranslations', 0)
                ->has('upcoming', 0)
                ->has('recentComplaints', 1));
    }

    public function test_dashboard_for_editor_contains_content_and_inbox_widgets(): void
    {
        Location::factory()->create();

        $this->actingAs(User::factory()->editor()->create())->get('/admin')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/Dashboard')
                ->has('stats.newMessages')
                ->has('stats.draftNews')
                ->has('locations', 1)
                ->has('pendingTranslations', 6));
    }

    /**
     * @return array<string, array{0: string, 1: array<string, bool>}>
     */
    public static function sharedPermissions(): array
    {
        return [
            'admin' => ['admin', ['manageContent' => true, 'manageUsers' => true, 'useInbox' => true, 'manageSettings' => true]],
            'editor' => ['editor', ['manageContent' => true, 'manageUsers' => false, 'useInbox' => true, 'manageSettings' => false]],
            'reception' => ['reception', ['manageContent' => false, 'manageUsers' => false, 'useInbox' => true, 'manageSettings' => false]],
        ];
    }

    /**
     * @param  array<string, bool>  $expected
     */
    #[DataProvider('sharedPermissions')]
    public function test_shared_admin_props_expose_role_and_permissions(string $role, array $expected): void
    {
        $user = User::factory()->{$role}()->create();

        $this->actingAs($user)->get('/admin/account')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.id', $user->id)
                ->where('auth.user.role', $role)
                ->where('auth.user.roleLabel', UserRole::from($role)->label())
                ->missing('auth.user.password')
                ->missing('auth.user.remember_token')
                ->where('auth.permissions', $expected));
    }
}
