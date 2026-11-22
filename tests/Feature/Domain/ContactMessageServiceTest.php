<?php

namespace Tests\Feature\Domain;

use App\Enums\MessageStatus;
use App\Mail\ContactMessageReceivedMail;
use App\Models\ContactMessage;
use App\Models\User;
use App\Services\Contact\ContactMessageService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactMessageServiceTest extends TestCase
{
    use RefreshDatabase;

    private ContactMessageService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ContactMessageService::class);
    }

    private function data(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Ana Anić',
            'email' => 'ana@example.com',
            'phone' => '+381 60 000 0000',
            'subject' => 'Cene',
            'message' => 'Zanima me personalni trening.',
            'location_id' => null,
            'locale' => 'sr',
            'consent' => true,
        ];
    }

    private function request(): Request
    {
        return Request::create('/kontakt', 'POST', server: ['REMOTE_ADDR' => '198.51.100.4']);
    }

    public function test_submit_stores_message_and_queues_notification(): void
    {
        Mail::fake();
        config(['fitsport.notifications.contact_email' => 'kontakt@example.com']);

        $message = $this->service->submit($this->data(), $this->request());

        $this->assertSame(MessageStatus::New, $message->status);
        $this->assertNotNull($message->consent_at);
        $this->assertSame(hash_hmac('sha256', '198.51.100.4', config('app.key')), $message->ip_hash);
        $this->assertArrayNotHasKey('ip_hash', $message->toArray());
        Mail::assertQueued(ContactMessageReceivedMail::class, function (ContactMessageReceivedMail $mail) use ($message) {
            return $mail->hasTo('kontakt@example.com') && $mail->hasReplyTo('ana@example.com') && $mail->contactMessage->is($message);
        });
    }

    public function test_falls_back_to_complaint_address_and_skips_without_any(): void
    {
        Mail::fake();
        config(['fitsport.notifications.contact_email' => null, 'fitsport.notifications.complaint_email' => 'uprava@example.com']);
        $this->service->submit($this->data(), $this->request());
        Mail::assertQueued(ContactMessageReceivedMail::class, fn ($mail) => $mail->hasTo('uprava@example.com'));

        Mail::fake();
        Log::spy();
        config(['fitsport.notifications.complaint_email' => null]);
        $message = $this->service->submit($this->data(), $this->request());
        Mail::assertNothingQueued();
        Log::shouldHaveReceived('notice')->once()->withArgs(fn ($msg, $ctx) => $ctx === ['id' => $message->id]);
    }

    public function test_notification_mail_is_queued_and_renders(): void
    {
        $message = ContactMessage::factory()->create(['message' => 'Pitanje o ceni.']);
        $mail = new ContactMessageReceivedMail($message);

        $this->assertInstanceOf(ShouldQueue::class, $mail);
        $this->assertStringContainsString('Pitanje o ceni.', $mail->render());
    }

    public function test_consent_is_required(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->submit($this->data(['consent' => false]), $this->request());
    }

    public function test_mark_read_and_archive(): void
    {
        $user = User::factory()->create();
        $message = ContactMessage::factory()->create();

        $this->service->markRead($message, $user);
        $this->assertSame(MessageStatus::Read, $message->fresh()->status);
        $this->assertNotNull($message->fresh()->read_at);

        $this->service->archive($message->fresh(), $user);
        $this->assertSame(MessageStatus::Archived, $message->fresh()->status);
    }
}
