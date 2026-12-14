<?php

namespace App\Mail;

use App\Models\NewsletterSubscriber;
use App\Models\NewsPost;
use App\Support\LocalizedRoutes;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;

/**
 * "New story on the site" e-mail to one subscriber, in their language, with
 * a one-click unsubscribe (RFC 8058 List-Unsubscribe headers and a footer link).
 */
class NewsPostNewsletterMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** A subscriber who left (or a post deleted) before the queue ran simply gets nothing. */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public NewsPost $post, public NewsletterSubscriber $subscriber)
    {
        $this->locale($subscriber->locale);
        $this->afterCommit();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('newsletter.post.subject', ['title' => $this->title()]));
    }

    public function headers(): Headers
    {
        return new Headers(text: [
            'List-Unsubscribe' => '<'.$this->unsubscribeUrl().'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    public function content(): Content
    {
        $locale = $this->subscriber->locale;
        $this->post->loadMissing('cover');

        return new Content(
            view: 'mail.newsletter-post',
            with: [
                'locale' => $locale,
                'title' => $this->title(),
                'excerpt' => $this->post->getTranslation('excerpt', $locale) ?: null,
                'dateLabel' => $this->post->published_at?->setTimezone(config('fitsport.timezone'))
                    ->locale($locale === 'sr' ? 'sr_Latn' : 'en')->isoFormat('D. MMMM YYYY.'),
                'coverUrl' => $this->post->cover?->variantUrl('md'),
                'postUrl' => LocalizedRoutes::url('news.show', $locale, ['slug' => $this->post->getTranslation('slug', $locale)]),
                'unsubscribeUrl' => $this->unsubscribeUrl(),
            ],
        );
    }

    private function title(): string
    {
        return (string) $this->post->getTranslation('title', $this->subscriber->locale);
    }

    private function unsubscribeUrl(): string
    {
        return LocalizedRoutes::url('newsletter.unsubscribe', $this->subscriber->locale, ['token' => $this->subscriber->token]);
    }
}
