<?php

namespace App\Services\Contact;

use App\Enums\MessageStatus;
use App\Mail\ContactMessageReceivedMail;
use App\Models\ContactMessage;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Privacy\IpHasher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Contact form submissions: stored with consent time and hashed IP, staff
 * notified by a queued e-mail. Nothing personal is written to logs.
 */
class ContactMessageService
{
    public function __construct(
        private readonly IpHasher $ipHasher,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @param  array{name: string, email: string, phone?: string|null, subject?: string|null, message: string, location_id?: int|null, locale?: string|null, consent: bool}  $data
     */
    public function submit(array $data, Request $request): ContactMessage
    {
        if (empty($data['consent'])) {
            throw new \InvalidArgumentException('Consent is required to send a message.');
        }

        $message = new ContactMessage([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'subject' => $data['subject'] ?? null,
            'message' => $data['message'],
            'location_id' => $data['location_id'] ?? null,
            'locale' => in_array($data['locale'] ?? null, config('fitsport.locales', ['sr', 'en']), true) ? $data['locale'] : 'sr',
            'consent_at' => now(),
            'status' => MessageStatus::New,
        ]);
        $message->ip_hash = $this->ipHasher->hash($request->ip());
        $message->save();

        $recipient = config('fitsport.notifications.contact_email') ?: config('fitsport.notifications.complaint_email');

        if (is_string($recipient) && $recipient !== '') {
            Mail::to($recipient)->queue(new ContactMessageReceivedMail($message));
        } else {
            Log::notice('Contact message received but no notification address is configured.', ['id' => $message->getKey()]);
        }

        return $message;
    }

    public function markRead(ContactMessage $message, User $user): ContactMessage
    {
        if ($message->status === MessageStatus::New) {
            $message->forceFill(['status' => MessageStatus::Read, 'read_at' => now()])->save();
            $this->activity->log('contact.read', $message, null, [], $user);
        }

        return $message;
    }

    public function archive(ContactMessage $message, User $user): ContactMessage
    {
        $message->forceFill(['status' => MessageStatus::Archived, 'read_at' => $message->read_at ?? now()])->save();
        $this->activity->log('contact.archived', $message, null, [], $user);

        return $message;
    }
}
