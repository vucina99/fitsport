<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Route;

/**
 * Staff notification for a contact form message. Includes the message so
 * staff can reply directly (Reply-To is the sender). The queued payload only
 * holds the model id (SerializesModels).
 */
class ContactMessageReceivedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public ContactMessage $contactMessage)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->contactMessage->email, $this->contactMessage->name)],
            subject: 'Nova poruka sa sajta',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.contact-message-received',
            with: [
                'senderName' => $this->contactMessage->name,
                'senderEmail' => $this->contactMessage->email,
                'senderPhone' => $this->contactMessage->phone,
                'subjectLine' => $this->contactMessage->subject,
                'body' => $this->contactMessage->message,
                'locationName' => $this->contactMessage->location?->getTranslation('name', 'sr'),
                'adminUrl' => Route::has('admin.messages.show') ? route('admin.messages.show', $this->contactMessage) : url('/admin'),
            ],
        );
    }
}
