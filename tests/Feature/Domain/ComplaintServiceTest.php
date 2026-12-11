<?php

namespace Tests\Feature\Domain;

use App\Enums\ComplaintPriority;
use App\Enums\ComplaintStatus;
use App\Enums\ComplaintType;
use App\Mail\ComplaintReceivedMail;
use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\ComplaintNote;
use App\Models\User;
use App\Services\Complaints\ComplaintService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ComplaintServiceTest extends TestCase
{
    use RefreshDatabase;

    private ComplaintService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ComplaintService::class);
    }

    private function request(string $ip = '203.0.113.7'): Request
    {
        return Request::create('/zalbe-i-sugestije', 'POST', server: ['REMOTE_ADDR' => $ip]);
    }

    private function data(array $overrides = []): array
    {
        return $overrides + [
            'type' => 'complaint',
            'name' => 'Marko Marković',
            'email' => 'marko@example.com',
            'phone' => null,
            'subject' => 'Klima u sali',
            'message' => 'TAJNA PORUKA: klima ne radi.',
            'location_id' => null,
            'locale' => 'sr',
            'consent' => true,
        ];
    }

    public function test_submit_stores_complaint_with_reference_hash_and_consent(): void
    {
        Mail::fake();
        config(['fitsport.notifications.complaint_email' => 'uprava@example.com']);
        $this->travelTo(now()->setDate(2026, 11, 21));
        // Club 2 in resources/content/clubs.php is Misa.
        $complaint = $this->service->submit($this->data(['location_id' => 2, 'type' => 'suggestion', 'locale' => 'en']), $this->request());

        $this->assertMatchesRegularExpression('/^FS-2611-[2-9A-HJ-KM-NP-Z]{4}$/', $complaint->reference);
        $this->assertSame(ComplaintType::Suggestion, $complaint->type);
        $this->assertSame(ComplaintStatus::New, $complaint->status);
        $this->assertSame(ComplaintPriority::Normal, $complaint->priority);
        $this->assertSame('en', $complaint->locale);
        $this->assertSame(2, $complaint->fresh()->location_id);
        $this->assertSame('Misa', $complaint->club()?->name('sr'));
        $this->assertNotNull($complaint->consent_at);
        $this->assertSame(hash_hmac('sha256', '203.0.113.7', config('app.key')), $complaint->ip_hash);
        $this->assertStringNotContainsString('203.0.113.7', json_encode($complaint->getAttributes()));
        $this->assertArrayNotHasKey('ip_hash', $complaint->toArray());

        Mail::assertQueued(ComplaintReceivedMail::class, fn (ComplaintReceivedMail $mail) => $mail->hasTo('uprava@example.com') && $mail->complaint->is($complaint));
    }

    public function test_notification_mail_and_logs_never_contain_the_message_body(): void
    {
        Log::spy();
        config(['fitsport.notifications.complaint_email' => 'uprava@example.com']);
        Mail::fake();

        $complaint = $this->service->submit($this->data(), $this->request());

        $rendered = (new ComplaintReceivedMail($complaint))->render();
        $this->assertStringContainsString($complaint->reference, $rendered);
        $this->assertStringNotContainsString('TAJNA PORUKA', $rendered);
        $this->assertStringNotContainsString('marko@example.com', $rendered);

        $log = ActivityLog::query()->where('action', 'complaint.submitted')->sole();
        $this->assertStringNotContainsString('TAJNA PORUKA', json_encode($log->toArray()));

        Log::shouldNotHaveReceived('info', [\Mockery::on(fn ($m) => str_contains((string) $m, 'TAJNA'))]);
    }

    public function test_missing_notification_address_logs_reference_only(): void
    {
        Mail::fake();
        Log::spy();
        config(['fitsport.notifications.complaint_email' => null]);

        $complaint = $this->service->submit($this->data(), $this->request());

        Mail::assertNothingQueued();
        Log::shouldHaveReceived('notice')->once()->withArgs(fn (string $msg, array $ctx) => $ctx === ['reference' => $complaint->reference]);
    }

    public function test_consent_is_required(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->submit($this->data(['consent' => false]), $this->request());
    }

    public function test_invalid_type_is_rejected(): void
    {
        $this->expectException(\ValueError::class);

        $this->service->submit($this->data(['type' => 'spam']), $this->request());
    }

    public function test_complaint_without_a_club_or_with_an_unknown_club_id_has_no_club(): void
    {
        Mail::fake();

        $this->assertNull($this->service->submit($this->data(), $this->request())->club());
        $this->assertNull(Complaint::factory()->create(['location_id' => 999])->club());
    }

    public function test_unknown_locale_falls_back_to_serbian(): void
    {
        Mail::fake();

        $this->assertSame('sr', $this->service->submit($this->data(['locale' => 'de']), $this->request())->locale);
    }

    public function test_references_are_unique(): void
    {
        Mail::fake();
        $refs = collect(range(1, 25))->map(fn () => $this->service->submit($this->data(), $this->request())->reference);

        $this->assertCount(25, $refs->unique());
    }

    public function test_change_status_writes_note_and_resolved_at(): void
    {
        $user = User::factory()->create();
        $complaint = Complaint::factory()->create();

        $this->service->changeStatus($complaint, ComplaintStatus::InReview, $user);
        $this->assertNull($complaint->fresh()->resolved_at);

        $this->service->changeStatus($complaint, ComplaintStatus::Resolved, $user, 'Popravljena klima.');
        $complaint->refresh();
        $this->assertSame(ComplaintStatus::Resolved, $complaint->status);
        $this->assertNotNull($complaint->resolved_at);

        $notes = $complaint->notes;
        $this->assertCount(2, $notes);
        $this->assertSame(ComplaintNote::KIND_STATUS_CHANGE, $notes[1]->kind);
        $this->assertSame(['from' => 'in_review', 'to' => 'resolved'], $notes[1]->meta);
        $this->assertSame('Popravljena klima.', $notes[1]->body);
        $this->assertSame($user->id, $notes[1]->user_id);

        $this->assertSame(2, ActivityLog::query()->where('action', 'complaint.status_changed')->count());
    }

    public function test_reopening_clears_resolved_at_and_closing_keeps_first_resolution_time(): void
    {
        $user = User::factory()->create();
        $complaint = Complaint::factory()->create();

        $this->service->changeStatus($complaint, ComplaintStatus::Resolved, $user);
        $resolvedAt = $complaint->fresh()->resolved_at;
        $this->travel(1)->days();
        $this->service->changeStatus($complaint->fresh(), ComplaintStatus::Closed, $user);
        $this->assertEquals($resolvedAt, $complaint->fresh()->resolved_at);

        $this->service->changeStatus($complaint->fresh(), ComplaintStatus::InReview, $user);
        $this->assertNull($complaint->fresh()->resolved_at);
    }

    public function test_same_status_with_note_only_adds_note(): void
    {
        $user = User::factory()->create();
        $complaint = Complaint::factory()->create();

        $this->service->changeStatus($complaint, ComplaintStatus::New, $user, 'Pozvati člana.');
        $this->service->changeStatus($complaint, ComplaintStatus::New, $user);

        $this->assertSame([ComplaintNote::KIND_NOTE], $complaint->notes()->pluck('kind')->all());
    }

    public function test_add_note(): void
    {
        $user = User::factory()->create();
        $complaint = Complaint::factory()->create();

        $note = $this->service->addNote($complaint, $user, 'Interna beleška');

        $this->assertSame(ComplaintNote::KIND_NOTE, $note->kind);
        $this->assertSame('Interna beleška', $note->body);
        $log = ActivityLog::query()->where('action', 'complaint.note_added')->sole();
        $this->assertStringNotContainsString('Interna beleška', json_encode($log->toArray()));
    }
}
