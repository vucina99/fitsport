<?php

namespace App\Mail;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Route;

/**
 * Staff notification for new feedback. Deliberately contains no message body
 * or contact details (data minimisation; the log mailer would otherwise write
 * them to disk). Staff open the complaint in the admin panel.
 */
class ComplaintReceivedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Complaint $complaint)
    {
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nova povratna informacija '.$this->complaint->reference,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.complaint-received',
            with: [
                'reference' => $this->complaint->reference,
                'typeLabel' => $this->complaint->type->label(),
                'locationName' => $this->complaint->location?->getTranslation('name', 'sr'),
                'receivedAt' => $this->complaint->created_at?->setTimezone(config('fitsport.timezone'))->format('d.m.Y. H:i'),
                'adminUrl' => Route::has('admin.complaints.show') ? route('admin.complaints.show', $this->complaint) : url('/admin'),
            ],
        );
    }
}
