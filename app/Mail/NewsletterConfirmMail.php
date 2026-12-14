<?php

namespace App\Mail;

use App\Models\NewsletterSubscriber;
use App\Support\LocalizedRoutes;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Double opt-in: the link that turns a newsletter sign-up into a subscription.
 * Written in the language the visitor used on the site.
 */
class NewsletterConfirmMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** An address deleted before the queue ran simply gets nothing. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public NewsletterSubscriber $subscriber)
    {
        $this->locale($subscriber->locale);
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('newsletter.confirm.subject'));
    }

    public function content(): Content
    {
        $locale = $this->subscriber->locale;

        return new Content(
            view: 'mail.newsletter-confirm',
            with: [
                'locale' => $locale,
                'confirmUrl' => LocalizedRoutes::url('newsletter.confirm', $locale, ['token' => $this->subscriber->token]),
                'days' => NewsletterSubscriber::CONFIRM_DAYS,
            ],
        );
    }
}
