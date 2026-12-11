<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\User;
use App\Policies\UserPolicy;
use App\Services\Admin\UserAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'novi-nalog-lozinka-2026';

    protected function setUp(): void
    {
        parent::setUp();
        config(['inertia.ssr.enabled' => false]);
        // Password validation must never call an external breach service.
        Http::preventStrayRequests();
    }

    private function admin(array $attributes = []): User
    {
        return User::factory()->admin()->create($attributes);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Jelena Recepcija',
            'email' => 'Jelena.Recepcija@Example.test',
            'role' => 'reception',
            'is_active' => true,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
            ...$overrides,
        ];
    }

    private function assertNoPasswordInLogs(string ...$secrets): void
    {
        foreach (ActivityLog::query()->get() as $log) {
            $serialized = json_encode([$log->description, $log->properties], JSON_UNESCAPED_UNICODE) ?: '';
            foreach ($secrets as $secret) {
                $this->assertStringNotContainsString($secret, $serialized);
            }
            $this->assertArrayNotHasKey('password', (array) $log->properties);
            $this->assertArrayNotHasKey('password_confirmation', (array) $log->properties);
            $this->assertArrayNotHasKey('current_password', (array) $log->properties);
        }
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $user = $this->admin();

        $this->get('/admin/users')->assertRedirect('/admin/login');
        $this->get('/admin/users/create')->assertRedirect('/admin/login');
        $this->post('/admin/users', $this->payload())->assertRedirect('/admin/login');
        $this->put("/admin/users/{$user->id}", $this->payload())->assertRedirect('/admin/login');
        $this->post("/admin/users/{$user->id}/deactivate")->assertRedirect('/admin/login');
        $this->delete("/admin/users/{$user->id}")->assertRedirect('/admin/login');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_admin_sees_the_list_without_passwords_and_can_search(): void
    {
        $admin = $this->admin(['name' => 'Glavni Admin']);
        $editor = User::factory()->editor()->create(['name' => 'Marko Urednik', 'last_login_at' => now()]);

        $response = $this->actingAs($admin)->get('/admin/users?q=marko');

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/users/Index')
                ->has('users.data', 1)
                ->where('users.data.0.id', $editor->id)
                ->where('users.data.0.role', 'editor')
                ->where('users.data.0.role_label', 'Urednik')
                ->where('users.data.0.can.deactivate', true)
                ->where('users.data.0.can.delete', false)
                ->missing('users.data.0.password'));

        $html = $response->getContent();
        $this->assertStringNotContainsString($editor->getAuthPassword(), $html);
        $this->assertStringNotContainsString($admin->getAuthPassword(), $html);
        $this->assertStringNotContainsString('remember_token', $html);
    }

    public function test_list_shows_unknown_roles_without_crashing(): void
    {
        $admin = $this->admin();
        $legacy = User::factory()->create(['name' => 'Stari nalog']);
        DB::table('users')->where('id', $legacy->id)->update(['role' => 'member']);

        $this->actingAs($admin)->get('/admin/users?q=Stari')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.data.0.role', null)
                ->where('users.data.0.role_label', 'Nepoznata uloga'));
    }

    public function test_admin_creates_a_user_with_lowercase_email_and_hashed_password(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/admin/users', $this->payload())
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $user = User::query()->where('email', 'jelena.recepcija@example.test')->sole();
        $this->assertSame(UserRole::Reception, $user->currentRole());
        $this->assertTrue($user->is_active);
        $this->assertNull($user->last_login_at);
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->password));
        $this->assertNotSame(self::NEW_PASSWORD, $user->password);

        $log = ActivityLog::query()->where('action', 'user.created')->sole();
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($user->id, $log->subject_id);
        $this->assertSame('reception', $log->properties['role']);
        $this->assertNoPasswordInLogs(self::NEW_PASSWORD, $user->password);
    }

    public function test_store_validation_errors(): void
    {
        $admin = $this->admin();
        User::factory()->create(['email' => 'zauzet@example.test']);

        $this->actingAs($admin)->post('/admin/users', $this->payload(['email' => 'ZAUZET@example.test']))
            ->assertSessionHasErrors(['email' => 'Nalog sa ovom mejl adresom već postoji.']);

        $this->actingAs($admin)->post('/admin/users', $this->payload(['password' => 'kratka', 'password_confirmation' => 'kratka']))
            ->assertSessionHasErrors('password');

        $this->actingAs($admin)->post('/admin/users', $this->payload(['password_confirmation' => 'nesto-sasvim-drugo-123']))
            ->assertSessionHasErrors('password');

        $this->actingAs($admin)->post('/admin/users', $this->payload(['role' => 'superadmin']))
            ->assertSessionHasErrors('role');

        $this->actingAs($admin)->post('/admin/users', $this->payload(['password' => '', 'password_confirmation' => '']))
            ->assertSessionHasErrors('password');

        $this->actingAs($admin)->post('/admin/users', $this->payload(['name' => '', 'email' => 'nije-mejl']))
            ->assertSessionHasErrors(['name', 'email']);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_create_form_and_edit_form_never_contain_passwords(): void
    {
        $admin = $this->admin();
        $editor = User::factory()->editor()->create(['last_login_at' => now()]);

        $this->actingAs($admin)->get('/admin/users/create')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/users/Form')
                ->where('account', null)
                ->has('roles', 3)
                ->where('roles.1.value', 'editor')
                ->where('roles.1.label', 'Urednik')
                ->where('minPassword', 12));

        $response = $this->actingAs($admin)->get("/admin/users/{$editor->id}/edit");
        $response->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/users/Form')
                ->where('account.id', $editor->id)
                ->where('account.role', 'editor')
                ->where('account.is_self', false)
                ->where('account.role_locked', null)
                ->whereType('account.last_login', 'string')
                ->missing('account.password')
                ->missing('account.remember_token'));

        $this->assertStringNotContainsString($editor->getAuthPassword(), $response->getContent());
        $this->assertStringNotContainsString('"password"', $response->getContent());
    }

    public function test_admin_updates_a_user_and_password_is_optional(): void
    {
        $admin = $this->admin();
        $user = User::factory()->reception()->create(['email' => 'stari@example.test']);
        $oldHash = $user->password;

        $this->actingAs($admin)->put("/admin/users/{$user->id}", $this->payload([
            'name' => 'Novo Ime',
            'email' => 'Novi@Example.test',
            'role' => 'editor',
            'password' => '',
            'password_confirmation' => '',
        ]))->assertSessionHasNoErrors()->assertRedirect();

        $user->refresh();
        $this->assertSame('Novo Ime', $user->name);
        $this->assertSame('novi@example.test', $user->email);
        $this->assertSame(UserRole::Editor, $user->currentRole());
        $this->assertSame($oldHash, $user->password, 'empty password keeps the current one');

        $log = ActivityLog::query()->where('action', 'user.updated')->sole();
        $this->assertSame('reception', $log->properties['role_from']);
        $this->assertSame('editor', $log->properties['role_to']);
        $this->assertArrayNotHasKey('password_changed', $log->properties);

        $this->actingAs($admin)->put("/admin/users/{$user->id}", $this->payload([
            'name' => 'Novo Ime',
            'email' => 'novi@example.test',
            'role' => 'editor',
        ]))->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->refresh()->password));
        $this->assertTrue(ActivityLog::query()->where('action', 'user.updated')->latest('id')->firstOrFail()->properties['password_changed']);
        $this->assertNoPasswordInLogs(self::NEW_PASSWORD, $user->password, $oldHash);
    }

    public function test_update_keeps_own_email_unique_check_and_rejects_another_accounts_email(): void
    {
        $admin = $this->admin();
        $user = User::factory()->editor()->create(['email' => 'urednik@example.test']);
        User::factory()->create(['email' => 'drugi@example.test']);

        $this->actingAs($admin)->put("/admin/users/{$user->id}", $this->payload(['email' => 'urednik@example.test', 'role' => 'editor', 'password' => '', 'password_confirmation' => '']))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->put("/admin/users/{$user->id}", $this->payload(['email' => 'drugi@example.test', 'role' => 'editor', 'password' => '', 'password_confirmation' => '']))
            ->assertSessionHasErrors('email');
    }

    public function test_non_admins_cannot_manage_users(): void
    {
        $target = User::factory()->reception()->create();

        foreach ([User::factory()->editor()->create(), User::factory()->reception()->create()] as $user) {
            $this->actingAs($user)->get('/admin/users')->assertForbidden();
            $this->actingAs($user)->get("/admin/users/{$target->id}/edit")->assertForbidden();
            $this->actingAs($user)->post('/admin/users', $this->payload())->assertForbidden();
            $this->actingAs($user)->put("/admin/users/{$target->id}", $this->payload(['role' => 'admin']))->assertForbidden();
            $this->actingAs($user)->post("/admin/users/{$target->id}/deactivate")->assertForbidden();
            $this->actingAs($user)->delete("/admin/users/{$target->id}")->assertForbidden();
        }

        $this->assertSame(UserRole::Reception, $target->refresh()->currentRole());
        $this->assertTrue($target->is_active);
        $this->assertDatabaseMissing('users', ['email' => 'jelena.recepcija@example.test']);
    }

    public function test_admin_cannot_demote_deactivate_or_delete_themselves(): void
    {
        $admin = $this->admin();
        $this->admin(); // a second active admin, so only the self rule applies

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", $this->payload([
            'email' => $admin->email, 'role' => 'editor', 'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasErrors(['role' => UserPolicy::SELF_MESSAGE]);

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", $this->payload([
            'email' => $admin->email, 'role' => 'admin', 'is_active' => false, 'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasErrors(['is_active' => UserPolicy::SELF_MESSAGE]);

        $this->actingAs($admin)->post("/admin/users/{$admin->id}/deactivate")->assertForbidden();
        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertForbidden();

        $admin->refresh();
        $this->assertSame(UserRole::Admin, $admin->currentRole());
        $this->assertTrue($admin->is_active);

        // Editing their own name through the users module is still fine.
        $this->actingAs($admin)->put("/admin/users/{$admin->id}", $this->payload([
            'name' => 'Admin Novo Ime', 'email' => $admin->email, 'role' => 'admin', 'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasNoErrors();
        $this->assertSame('Admin Novo Ime', $admin->refresh()->name);
    }

    public function test_edit_form_explains_why_own_role_is_locked(): void
    {
        $admin = $this->admin();
        $this->admin();

        $this->actingAs($admin)->get("/admin/users/{$admin->id}/edit")->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('account.is_self', true)
                ->where('account.role_locked', UserPolicy::SELF_MESSAGE)
                ->where('account.active_locked', UserPolicy::SELF_MESSAGE));
    }

    public function test_the_last_active_admin_can_never_be_demoted_deactivated_or_deleted(): void
    {
        $admin = $this->admin();
        // Inactive admins and other roles do not count as a remaining administrator.
        User::factory()->admin()->inactive()->create();
        User::factory()->editor()->create();

        $this->actingAs($admin)->put("/admin/users/{$admin->id}", $this->payload([
            'email' => $admin->email, 'role' => 'reception', 'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasErrors(['role' => UserPolicy::LAST_ADMIN_MESSAGE]);

        $this->actingAs($admin)->post("/admin/users/{$admin->id}/deactivate")->assertForbidden();
        $this->actingAs($admin)->delete("/admin/users/{$admin->id}")->assertForbidden();

        $this->assertTrue(UserPolicy::isLastActiveAdmin($admin));
        // The last-admin rule is reported before the self rule, so the reason is explicit.
        $this->assertSame(UserPolicy::LAST_ADMIN_MESSAGE, Gate::forUser($admin)->inspect('deactivate', $admin)->message());
        $this->assertSame(UserPolicy::LAST_ADMIN_MESSAGE, Gate::forUser($admin)->inspect('changeRole', $admin)->message());

        $admin->refresh();
        $this->assertSame(UserRole::Admin, $admin->currentRole());
        $this->assertTrue($admin->is_active);
    }

    public function test_service_refuses_to_remove_the_last_admin_even_without_the_policy(): void
    {
        $admin = $this->admin();
        $service = $this->app->make(UserAccountService::class);

        foreach ([
            fn () => $service->setActive($admin, false, $admin),
            fn () => $service->update($admin, ['name' => 'X', 'email' => $admin->email, 'role' => 'editor', 'is_active' => true], $admin),
            fn () => $service->delete($admin, $admin),
        ] as $attempt) {
            try {
                $attempt();
                $this->fail('Removing the last active admin must throw.');
            } catch (ValidationException $e) {
                $this->assertContains(UserPolicy::LAST_ADMIN_MESSAGE, $e->validator->errors()->all());
            }
        }

        $admin->refresh();
        $this->assertSame(UserRole::Admin, $admin->currentRole());
        $this->assertTrue($admin->is_active);
        $this->assertModelExists($admin);
    }

    public function test_one_admin_can_demote_another_when_an_active_admin_remains(): void
    {
        $admin = $this->admin();
        $other = $this->admin();

        $this->actingAs($admin)->put("/admin/users/{$other->id}", $this->payload([
            'email' => $other->email, 'role' => 'editor', 'password' => '', 'password_confirmation' => '',
        ]))->assertSessionHasNoErrors();

        $this->assertSame(UserRole::Editor, $other->refresh()->currentRole());
    }

    public function test_deactivate_and_activate_are_logged_and_end_access(): void
    {
        $admin = $this->admin();
        $editor = User::factory()->editor()->create(['last_login_at' => now()]);

        $this->actingAs($admin)->post("/admin/users/{$editor->id}/deactivate")
            ->assertRedirect()->assertSessionHas('success');
        $this->assertFalse($editor->refresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.deactivated', 'subject_id' => $editor->id, 'user_id' => $admin->id]);

        $this->actingAs($admin)->post("/admin/users/{$editor->id}/activate")->assertRedirect();
        $this->assertTrue($editor->refresh()->is_active);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.activated', 'subject_id' => $editor->id]);
    }

    public function test_deactivated_user_cannot_log_in_and_is_logged_out_on_the_next_request(): void
    {
        $admin = $this->admin();
        $editor = User::factory()->editor()->create(['email' => 'urednik@example.test', 'password' => self::NEW_PASSWORD]);

        // The editor is signed in and working.
        $this->actingAs($editor)->get('/admin/news')->assertOk();

        // An admin deactivates the account meanwhile.
        $this->actingAs($admin)->post("/admin/users/{$editor->id}/deactivate")->assertRedirect();

        // The editor's next request ends the session.
        $this->actingAs($editor->refresh())->get('/admin/news')->assertRedirect('/admin/login');
        $this->assertGuest();

        // And signing in again fails with the generic message.
        $this->from('/admin/login')->post('/admin/login', ['email' => 'urednik@example.test', 'password' => self::NEW_PASSWORD])
            ->assertSessionHasErrors(['email' => 'Mejl adresa ili lozinka nisu ispravni.']);
        $this->assertGuest();
    }

    public function test_deactivation_removes_stored_database_sessions(): void
    {
        config(['session.driver' => 'database']);
        $admin = $this->admin();
        $editor = User::factory()->editor()->create();
        DB::table('sessions')->insert([
            ['id' => 'editor-session', 'user_id' => $editor->id, 'ip_address' => null, 'user_agent' => null, 'payload' => '', 'last_activity' => time()],
            ['id' => 'admin-session', 'user_id' => $admin->id, 'ip_address' => null, 'user_agent' => null, 'payload' => '', 'last_activity' => time()],
        ]);

        $this->app->make(UserAccountService::class)->setActive($editor, false, $admin);

        $this->assertDatabaseMissing('sessions', ['id' => 'editor-session']);
        $this->assertDatabaseHas('sessions', ['id' => 'admin-session']);
    }

    public function test_only_never_used_accounts_can_be_deleted(): void
    {
        $admin = $this->admin();
        $used = User::factory()->reception()->create(['last_login_at' => now()->subDay()]);
        $unused = User::factory()->reception()->create(['last_login_at' => null]);

        $this->actingAs($admin)->delete("/admin/users/{$used->id}")->assertForbidden();
        $this->assertModelExists($used);

        $this->actingAs($admin)->delete("/admin/users/{$unused->id}")->assertRedirect('/admin/users');
        $this->assertModelMissing($unused);
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.deleted', 'subject_id' => $unused->id, 'user_id' => $admin->id]);
    }

    public function test_role_and_active_flag_cannot_be_mass_assigned(): void
    {
        $user = new User(['name' => 'X', 'email' => 'x@example.test', 'password' => 'whatever-long-1', 'role' => 'admin', 'is_active' => false]);

        $this->assertArrayNotHasKey('role', $user->getAttributes());
        $this->assertArrayNotHasKey('is_active', $user->getAttributes());
    }

    public function test_account_page_is_available_to_every_role_without_passwords(): void
    {
        foreach (['admin', 'editor', 'reception'] as $role) {
            $user = User::factory()->{$role}()->create();

            $response = $this->actingAs($user)->get('/admin/account');
            $response->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('admin/account/Edit')
                    ->where('account.email', $user->email)
                    ->where('account.role_label', UserRole::from($role)->label())
                    ->missing('account.password'));

            $this->assertStringNotContainsString($user->getAuthPassword(), $response->getContent());
        }
    }

    public function test_account_name_can_change_without_a_password(): void
    {
        $user = User::factory()->reception()->create();
        $hash = $user->password;

        $this->actingAs($user)->put('/admin/account', ['name' => 'Novo Ime Recepcija'])
            ->assertSessionHasNoErrors()->assertRedirect();

        $user->refresh();
        $this->assertSame('Novo Ime Recepcija', $user->name);
        $this->assertSame($hash, $user->password);
    }

    public function test_account_password_changes_only_with_the_correct_current_password(): void
    {
        $user = User::factory()->editor()->create(['password' => 'stara-lozinka-2026']);
        $hash = $user->refresh()->password;

        $this->actingAs($user)->put('/admin/account', [
            'name' => $user->name,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertSessionHasErrors(['current_password' => 'Za promenu lozinke unesite trenutnu lozinku.']);

        $this->actingAs($user)->put('/admin/account', [
            'name' => $user->name,
            'current_password' => 'pogresna-lozinka-123',
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertSessionHasErrors(['current_password' => 'Trenutna lozinka nije ispravna.']);

        $this->actingAs($user)->put('/admin/account', [
            'name' => $user->name,
            'current_password' => 'stara-lozinka-2026',
            'password' => 'kratka',
            'password_confirmation' => 'kratka',
        ])->assertSessionHasErrors('password');

        $this->assertSame($hash, $user->refresh()->password);

        $this->actingAs($user)->put('/admin/account', [
            'name' => $user->name,
            'current_password' => 'stara-lozinka-2026',
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertSessionHasNoErrors()->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->password));
        $this->assertAuthenticatedAs($user);

        $log = ActivityLog::query()->where('action', 'account.updated')->sole();
        $this->assertSame($user->id, $log->user_id);
        $this->assertTrue($log->properties['password_changed']);
        $this->assertNoPasswordInLogs(self::NEW_PASSWORD, 'stara-lozinka-2026', $user->password, $hash);
    }

    public function test_account_page_cannot_change_role_or_email(): void
    {
        $user = User::factory()->reception()->create(['email' => 'recepcija@example.test']);

        $this->actingAs($user)->put('/admin/account', [
            'name' => 'Recepcija',
            'email' => 'drugi@example.test',
            'role' => 'admin',
            'is_active' => true,
        ])->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame('recepcija@example.test', $user->email);
        $this->assertSame(UserRole::Reception, $user->currentRole());
    }
}
