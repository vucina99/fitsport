<?php

namespace Tests\Feature\Admin;

use App\Enums\ComplaintStatus;
use App\Enums\UserRole;
use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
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
     * Routes that only administrators may use (user accounts).
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function adminOnlyRoutes(): array
    {
        return [
            'users index' => ['get', '/admin/users'],
            'users create' => ['get', '/admin/users/create'],
            'users store' => ['post', '/admin/users'],
        ];
    }

    /**
     * Content routes (news) that reception may not use.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function contentRoutes(): array
    {
        return [
            'news index' => ['get', '/admin/news'],
            'news create' => ['get', '/admin/news/create'],
            'news store' => ['post', '/admin/news'],
        ];
    }

    /**
     * Admin screens that were removed when site content moved to resources/content.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function removedRoutes(): array
    {
        return [
            'locations' => ['get', '/admin/locations'],
            'locations create' => ['get', '/admin/locations/create'],
            'faqs' => ['get', '/admin/faqs'],
            'faqs store' => ['post', '/admin/faqs'],
            'media' => ['get', '/admin/media'],
            'media picker' => ['get', '/admin/media/picker'],
            'prices' => ['get', '/admin/prices'],
            'price categories' => ['get', '/admin/price-categories'],
            'sessions' => ['get', '/admin/sessions'],
            'settings' => ['get', '/admin/settings'],
            'settings update' => ['put', '/admin/settings'],
            'redirects' => ['get', '/admin/redirects'],
            'redirects store' => ['post', '/admin/redirects'],
            'activity log' => ['get', '/admin/activity'],
            'translations' => ['get', '/admin/translations'],
            'pages' => ['get', '/admin/pages'],
            'partners' => ['get', '/admin/partners'],
            'trainers' => ['get', '/admin/trainers'],
            'training types' => ['get', '/admin/training-types'],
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

        $this->assertTrue($admin->canManageContent() && $admin->canManageUsers() && $admin->canUseInbox());
        $this->assertTrue($editor->canManageContent() && $editor->canUseInbox());
        $this->assertFalse($editor->canManageUsers());
        $this->assertTrue($reception->canUseInbox());
        $this->assertFalse($reception->canManageContent() || $reception->canManageUsers());

        $this->assertFalse($inactiveEditor->canAccessAdmin());
        $this->assertFalse($inactiveEditor->canManageContent());
        $this->assertFalse($inactiveEditor->canUseInbox());

        $this->assertTrue($editor->hasRole('editor', UserRole::Admin));
        $this->assertFalse($editor->hasRole(UserRole::Admin, 'unknown'));

        // Settings are no longer managed in the admin, so there is no gate for them.
        $this->assertFalse(Gate::has('manage-settings'));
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

    public function test_guests_are_redirected_to_login_from_every_module(): void
    {
        $post = NewsPost::factory()->create();

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/users')->assertRedirect('/admin/login');
        $this->post('/admin/users', ['name' => 'X'])->assertRedirect('/admin/login');
        $this->get('/admin/account')->assertRedirect('/admin/login');
        $this->put('/admin/account', ['name' => 'X'])->assertRedirect('/admin/login');
        $this->get('/admin/news')->assertRedirect('/admin/login');
        $this->get('/admin/news/create')->assertRedirect('/admin/login');
        $this->get("/admin/news/{$post->id}/edit")->assertRedirect('/admin/login');
        $this->delete("/admin/news/{$post->id}")->assertRedirect('/admin/login');
        $this->get('/admin/messages')->assertRedirect('/admin/login');
        $this->get('/admin/complaints')->assertRedirect('/admin/login');

        $this->assertModelExists($post);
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

    public function test_editor_and_reception_cannot_change_existing_accounts(): void
    {
        $target = User::factory()->editor()->create(['name' => 'Stari Naziv']);

        foreach ([User::factory()->editor()->create(), User::factory()->reception()->create()] as $user) {
            $this->actingAs($user)->get("/admin/users/{$target->id}/edit")->assertForbidden();
            $this->actingAs($user)->put("/admin/users/{$target->id}", ['name' => 'Izmena', 'email' => $target->email, 'role' => 'admin'])->assertForbidden();
            $this->actingAs($user)->post("/admin/users/{$target->id}/deactivate")->assertForbidden();
            $this->actingAs($user)->delete("/admin/users/{$target->id}")->assertForbidden();
        }

        $target->refresh();
        $this->assertSame('Stari Naziv', $target->name);
        $this->assertSame(UserRole::Editor, $target->role);
        $this->assertTrue($target->is_active);
    }

    #[DataProvider('contentRoutes')]
    public function test_reception_cannot_use_content_routes(string $method, string $uri): void
    {
        $this->actingAs(User::factory()->reception()->create())->{$method}($uri)->assertForbidden();
        $this->assertDatabaseCount('news_posts', 0);
    }

    public function test_reception_cannot_edit_or_delete_existing_news(): void
    {
        $reception = User::factory()->reception()->create();
        $post = NewsPost::factory()->create(['title' => ['sr' => 'Original', 'en' => 'Original']]);

        $this->actingAs($reception)->get("/admin/news/{$post->id}/edit")->assertForbidden();
        $this->actingAs($reception)->put("/admin/news/{$post->id}", ['title' => ['sr' => 'Izmena']])->assertForbidden();
        $this->actingAs($reception)->delete("/admin/news/{$post->id}")->assertForbidden();

        $this->assertModelExists($post);
        $this->assertSame('Original', $post->refresh()->getTranslation('title', 'sr'));
    }

    public function test_editor_can_open_news_and_the_inbox(): void
    {
        $editor = User::factory()->editor()->create();
        $post = NewsPost::factory()->create();

        $reads = array_filter(self::contentRoutes(), fn (array $route) => $route[0] === 'get');
        foreach ($reads as [, $uri]) {
            $this->actingAs($editor)->get($uri)->assertOk();
        }

        $this->actingAs($editor)->get("/admin/news/{$post->id}/edit")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/news/Form'));
        $this->actingAs($editor)->get('/admin/messages')->assertOk();
        $this->actingAs($editor)->get('/admin/complaints')->assertOk();
        $this->actingAs($editor)->get('/admin/account')->assertOk();
    }

    public function test_editor_can_create_news(): void
    {
        $editor = User::factory()->editor()->create();

        $this->actingAs($editor)
            ->post('/admin/news', [
                'title' => ['sr' => 'Nova grupa joge', 'en' => ''],
                'slug' => ['sr' => 'nova-grupa-joge', 'en' => ''],
                'status' => 'draft',
                'english_confirmed' => false,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $post = NewsPost::query()->sole();
        $this->assertSame($editor->id, $post->author_id);
        $this->assertSame('Nova grupa joge', $post->getTranslation('title', 'sr'));
    }

    #[DataProvider('removedRoutes')]
    public function test_removed_admin_screens_answer_404_for_a_signed_in_admin(string $method, string $uri): void
    {
        $this->actingAs(User::factory()->admin()->create())->{$method}($uri)->assertNotFound();
    }

    public function test_removed_admin_route_names_are_gone(): void
    {
        foreach (['locations', 'faqs', 'media', 'prices', 'price-categories', 'sessions', 'redirects', 'pages', 'partners', 'trainers', 'training-types'] as $module) {
            $this->assertFalse(Route::has("admin.{$module}.index"), "admin.{$module}.index should no longer exist");
        }
        foreach (['admin.settings.edit', 'admin.activity.index', 'admin.translations.index', 'admin.media.picker'] as $name) {
            $this->assertFalse(Route::has($name), "{$name} should no longer exist");
        }

        // What stays.
        foreach (['admin.dashboard', 'admin.news.index', 'admin.messages.index', 'admin.complaints.index', 'admin.users.index', 'admin.account.edit'] as $name) {
            $this->assertTrue(Route::has($name), "{$name} should exist");
        }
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

    /**
     * Two new messages, one new and one in-review complaint, one resolved
     * complaint, two draft posts and one published post.
     */
    private function seedDashboardData(): void
    {
        ContactMessage::factory()->count(2)->create();
        Complaint::factory()->create();
        Complaint::factory()->create(['status' => ComplaintStatus::InReview]);
        Complaint::factory()->resolved()->create();
        NewsPost::factory()->count(2)->create();
        NewsPost::factory()->published()->create();
    }

    public function test_dashboard_for_reception_only_contains_inbox_widgets(): void
    {
        $this->seedDashboardData();

        $this->actingAs(User::factory()->reception()->create())->get('/admin')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/Dashboard')
                ->where('stats', ['newMessages' => 2, 'newComplaints' => 1, 'openComplaints' => 2])
                ->missing('stats.draftNews')
                ->has('recentComplaints', 3)
                ->missing('locations')
                ->missing('pendingTranslations')
                ->missing('upcoming'));
    }

    public function test_dashboard_for_editor_contains_news_and_inbox_widgets(): void
    {
        $this->seedDashboardData();

        $this->actingAs(User::factory()->editor()->create())->get('/admin')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/Dashboard')
                ->where('stats', ['newMessages' => 2, 'newComplaints' => 1, 'openComplaints' => 2, 'draftNews' => 2])
                ->has('recentComplaints', 3)
                ->missing('locations')
                ->missing('pendingTranslations'));
    }

    public function test_dashboard_for_admin_has_every_widget(): void
    {
        $this->seedDashboardData();

        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/Dashboard')
                ->where('stats', ['newMessages' => 2, 'newComplaints' => 1, 'openComplaints' => 2, 'draftNews' => 2])
                ->has('recentComplaints', 3, fn (Assert $row) => $row
                    ->hasAll(['id', 'reference', 'type', 'subject', 'status', 'created'])
                    ->missing('message')
                    ->missing('email')));
    }

    /**
     * @return array<string, array{0: string, 1: array<string, bool>}>
     */
    public static function sharedPermissions(): array
    {
        return [
            'admin' => ['admin', ['manageContent' => true, 'manageUsers' => true, 'useInbox' => true]],
            'editor' => ['editor', ['manageContent' => true, 'manageUsers' => false, 'useInbox' => true]],
            'reception' => ['reception', ['manageContent' => false, 'manageUsers' => false, 'useInbox' => true]],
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
