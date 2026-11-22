<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ActivityLogAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_guests_and_inactive_admins_are_rejected(): void
    {
        $this->get('/admin/activity')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->inactive()->create())->get('/admin/activity')->assertRedirect('/admin/login');
    }

    public function test_log_is_listed_newest_first_and_filterable(): void
    {
        $alice = User::factory()->admin()->create(['name' => 'Alisa']);
        $bob = User::factory()->admin()->create(['name' => 'Bojan']);
        ActivityLog::query()->create(['user_id' => $alice->id, 'action' => 'content.updated', 'description' => 'Faq #1']);
        ActivityLog::query()->create(['user_id' => $bob->id, 'action' => 'location.verified', 'description' => 'Lokacija verifikovana']);
        ActivityLog::query()->create(['user_id' => $bob->id, 'action' => 'content.updated', 'description' => 'Page #2']);

        $this->actingAs($alice)
            ->get('/admin/activity')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/activity/Index')
                ->has('logs.data', 3)
                ->where('logs.data.0.description', 'Page #2')
                ->where('actions', ['content.updated', 'location.verified']));

        $this->actingAs($alice)
            ->get("/admin/activity?action=content.updated&user={$bob->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->has('logs.data', 1)
                ->where('logs.data.0.user', 'Bojan')
                ->where('logs.data.0.description', 'Page #2'));
    }

    public function test_log_never_shows_message_or_complaint_bodies(): void
    {
        $complaint = Complaint::factory()->create();
        $message = ContactMessage::factory()->create();

        // Written directly (bypassing ActivityLogger's write-time filter) to prove the read-side filter.
        ActivityLog::query()->create([
            'action' => 'complaint.status_changed',
            'subject_type' => Complaint::class,
            'subject_id' => $complaint->id,
            'description' => 'Status promenjen',
            'properties' => ['message' => 'TAJNA ZALBA TEKST', 'body' => 'TAJNA BELESKA', 'subject_line' => 'TAJNI PREDMET', 'status_to' => 'resolved'],
        ]);
        ActivityLog::query()->create([
            'action' => 'contact.read',
            'subject_type' => ContactMessage::class,
            'subject_id' => $message->id,
            'properties' => ['email' => 'osoba@example.com', 'phone' => '+38160000', 'ip_hash' => 'abc', 'preview' => 'TAJNA PORUKA'],
        ]);
        ActivityLog::query()->create([
            'action' => 'content.updated',
            'properties' => ['note' => 'interno', 'translation' => 'approved'],
        ]);

        $response = $this->actingAs($this->admin())->get('/admin/activity')->assertOk();

        foreach (['TAJNA ZALBA TEKST', 'TAJNA BELESKA', 'TAJNI PREDMET', 'osoba@example.com', '+38160000', 'TAJNA PORUKA', 'interno'] as $secret) {
            $response->assertDontSee($secret, false);
        }

        $response->assertInertia(fn (Assert $page) => $page
            ->where('logs.data.2.properties', ['status_to' => 'resolved'])
            ->where('logs.data.1.properties', [])
            ->where('logs.data.0.properties', ['translation' => 'approved']));
    }

    public function test_log_is_read_only(): void
    {
        $log = ActivityLog::query()->create(['action' => 'content.updated']);

        $this->actingAs($this->admin())->delete('/admin/activity')->assertStatus(405);
        $this->actingAs($this->admin())->post('/admin/activity')->assertStatus(405);
        $this->assertModelExists($log);
    }

    public function test_invalid_user_filter_is_rejected(): void
    {
        $this->actingAs($this->admin())->get('/admin/activity?user=abc')->assertSessionHasErrors('user');
    }
}
