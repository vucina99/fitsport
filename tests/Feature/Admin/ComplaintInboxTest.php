<?php

namespace Tests\Feature\Admin;

use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Enums\ComplaintType;
use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\ComplaintNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ComplaintInboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_guests_and_inactive_admins_are_rejected_everywhere(): void
    {
        $complaint = Complaint::factory()->create();
        $inactive = User::factory()->inactive()->create();

        $this->get('/admin/complaints')->assertRedirect('/admin/login');
        $this->get("/admin/complaints/{$complaint->id}")->assertRedirect('/admin/login');
        $this->post("/admin/complaints/{$complaint->id}/status", ['status' => 'resolved'])->assertRedirect('/admin/login');
        $this->post("/admin/complaints/{$complaint->id}/note", ['body' => 'x'])->assertRedirect('/admin/login');
        $this->actingAs($inactive)->get("/admin/complaints/{$complaint->id}")->assertRedirect('/admin/login');

        $this->assertSame(ComplaintStatus::New, $complaint->refresh()->status);
        $this->assertDatabaseCount('complaint_notes', 0);
    }

    public function test_complaints_have_no_public_route_and_are_not_in_the_sitemap(): void
    {
        $complaint = Complaint::factory()->create(['reference' => 'FS-2611-ABCD', 'subject' => 'Tajna tema']);

        $this->get('/zalbe-i-sugestije/'.$complaint->reference)->assertNotFound();
        $this->get('/complaints/'.$complaint->id)->assertNotFound();

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $this->assertStringNotContainsString('FS-2611-ABCD', $sitemap->getContent());
        $this->assertStringNotContainsString('/admin', $sitemap->getContent());
    }

    public function test_index_searches_reference_email_subject_and_message(): void
    {
        Complaint::factory()->create(['reference' => 'FS-2611-AAAA', 'email' => 'mila@example.test', 'subject' => 'Klima ne radi', 'message' => 'U sali je vruće']);
        Complaint::factory()->create(['reference' => 'FS-2611-BBBB', 'email' => 'other@example.test', 'subject' => 'Pohvala', 'message' => 'Odlični treneri']);

        $admin = $this->admin();

        foreach (['AAAA', 'mila@', 'Klima', 'vruće'] as $term) {
            $this->actingAs($admin)->get('/admin/complaints?q='.urlencode($term))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('admin/complaints/Index')
                    ->has('complaints.data', 1)
                    ->where('complaints.data.0.reference', 'FS-2611-AAAA')
                    ->missing('complaints.data.0.message'));
        }
    }

    public function test_index_filters_and_counts_per_status(): void
    {
        // Club ids come from resources/content/clubs.php (1 = Big Fashion).
        Complaint::factory()->create(['type' => ComplaintType::Suggestion, 'priority' => ComplaintPriority::High, 'location_id' => 1]);
        Complaint::factory()->create(['status' => ComplaintStatus::InReview]);
        Complaint::factory()->resolved()->create();
        Complaint::factory()->resolved()->create();

        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/complaints')
            ->assertInertia(fn (Assert $page) => $page
                ->where('counts', ['new' => 1, 'in_review' => 1, 'resolved' => 2, 'closed' => 0])
                ->has('complaints.data', 4)
                ->where('locations', [
                    ['id' => 1, 'name' => 'Big Fashion'],
                    ['id' => 3, 'name' => 'Centar'],
                    ['id' => 2, 'name' => 'Misa'],
                ]));

        $this->actingAs($admin)->get('/admin/complaints?status=resolved')->assertInertia(fn (Assert $page) => $page->has('complaints.data', 2));
        $this->actingAs($admin)->get('/admin/complaints?type=suggestion')->assertInertia(fn (Assert $page) => $page->has('complaints.data', 1));
        $this->actingAs($admin)->get('/admin/complaints?priority=high')->assertInertia(fn (Assert $page) => $page->has('complaints.data', 1));
        $this->actingAs($admin)->get('/admin/complaints?location=1')->assertInertia(fn (Assert $page) => $page
            ->has('complaints.data', 1)
            ->where('complaints.data.0.location', 'Big Fashion'));
        $this->actingAs($admin)->get('/admin/complaints?location=3')->assertInertia(fn (Assert $page) => $page->has('complaints.data', 0));
    }

    public function test_show_has_full_details_timeline_and_is_never_cached(): void
    {
        $complaint = Complaint::factory()->create(['message' => 'Ceo tekst žalbe', 'phone' => '060 000 000']);
        $complaint->notes()->create(['user_id' => null, 'kind' => ComplaintNote::KIND_NOTE, 'body' => 'Pozvati sutra']);

        $response = $this->actingAs($this->admin())->get("/admin/complaints/{$complaint->id}");

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/complaints/Show')
                ->where('complaint.body', 'Ceo tekst žalbe')
                ->where('complaint.phone', '060 000 000')
                ->has('timeline', 1)
                ->where('timeline.0.body', 'Pozvati sutra')
                ->has('admins', 1));

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_status_flow_writes_status_change_notes_and_resolved_at(): void
    {
        $admin = $this->admin();
        $complaint = Complaint::factory()->create();

        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/status", ['status' => 'in_review'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame(ComplaintStatus::InReview, $complaint->refresh()->status);
        $this->assertNull($complaint->resolved_at);

        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/status", ['status' => 'resolved', 'note' => 'Klima popravljena, član obavešten telefonom.']);
        $complaint->refresh();
        $this->assertSame(ComplaintStatus::Resolved, $complaint->status);
        $this->assertNotNull($complaint->resolved_at);

        $changes = $complaint->notes()->where('kind', ComplaintNote::KIND_STATUS_CHANGE)->get();
        $this->assertCount(2, $changes);
        $this->assertSame(['from' => 'new', 'to' => 'in_review'], $changes[0]->meta);
        $this->assertSame(['from' => 'in_review', 'to' => 'resolved'], $changes[1]->meta);
        $this->assertSame('Klima popravljena, član obavešten telefonom.', $changes[1]->body);
        $this->assertSame($admin->id, $changes[1]->user_id);

        // Reopening clears resolved_at.
        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/status", ['status' => 'in_review']);
        $this->assertNull($complaint->refresh()->resolved_at);

        // Internal notes never go to the complainant.
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    public function test_status_is_validated(): void
    {
        $complaint = Complaint::factory()->create();

        $this->actingAs($this->admin())->post("/admin/complaints/{$complaint->id}/status", ['status' => 'deleted'])
            ->assertSessionHasErrors(['status']);
        $this->assertSame(ComplaintStatus::New, $complaint->refresh()->status);
    }

    public function test_private_notes_are_stored_but_never_logged_or_mailed(): void
    {
        $complaint = Complaint::factory()->create(['message' => 'Osetljiv sadržaj žalbe']);
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/note", ['body' => ''])
            ->assertSessionHasErrors(['body']);

        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/note", ['body' => 'Interna napomena: član je ranije prijavio isto.'])
            ->assertSessionHas('success');

        $note = $complaint->notes()->sole();
        $this->assertSame(ComplaintNote::KIND_NOTE, $note->kind);
        $this->assertSame($admin->id, $note->user_id);

        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/status", ['status' => 'closed', 'note' => 'Zatvaram, tajni razlog']);

        $logs = json_encode(ActivityLog::query()->get()->toArray(), JSON_UNESCAPED_UNICODE);
        foreach (['Interna napomena', 'tajni razlog', 'Osetljiv sadržaj', $complaint->email] as $secret) {
            $this->assertStringNotContainsString($secret, $logs);
        }

        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    public function test_priority_change(): void
    {
        $complaint = Complaint::factory()->create();
        $admin = $this->admin();

        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/priority", ['priority' => 'urgent'])
            ->assertSessionHasErrors(['priority']);

        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/priority", ['priority' => 'high'])
            ->assertSessionHas('success');

        $this->assertSame(ComplaintPriority::High, $complaint->refresh()->priority);
        $log = ActivityLog::query()->where('action', 'complaint.priority_changed')->sole();
        $this->assertSame(['from' => 'normal', 'to' => 'high'], $log->properties);
    }

    public function test_assign_only_to_active_admins(): void
    {
        $complaint = Complaint::factory()->create();
        $admin = $this->admin();
        $colleague = User::factory()->admin()->create();
        $inactive = User::factory()->inactive()->create();

        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/assign", ['user_id' => $inactive->id])
            ->assertSessionHasErrors(['user_id']);
        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/assign", ['user_id' => 99999])
            ->assertSessionHasErrors(['user_id']);

        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/assign", ['user_id' => $colleague->id])
            ->assertSessionHas('success');
        $this->assertSame($colleague->id, $complaint->refresh()->assigned_to);

        $this->actingAs($admin)->post("/admin/complaints/{$complaint->id}/assign", ['user_id' => null]);
        $this->assertNull($complaint->refresh()->assigned_to);
    }

    public function test_erasure_deletes_complaint_and_notes_and_logs_reference_only(): void
    {
        $complaint = Complaint::factory()->create(['reference' => 'FS-2611-ZZZZ', 'message' => 'Brisati me']);
        $complaint->notes()->create(['kind' => ComplaintNote::KIND_NOTE, 'body' => 'n']);

        $this->actingAs($this->admin())->delete("/admin/complaints/{$complaint->id}")
            ->assertRedirect('/admin/complaints');

        $this->assertModelMissing($complaint);
        $this->assertDatabaseCount('complaint_notes', 0);
        $log = ActivityLog::query()->where('action', 'complaint.deleted')->sole();
        $this->assertStringContainsString('FS-2611-ZZZZ', $log->description);
        $this->assertStringNotContainsString('Brisati me', json_encode($log->toArray(), JSON_UNESCAPED_UNICODE));
    }
}
