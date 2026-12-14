<?php

namespace App\Services\Newsletter;

use App\Mail\NewsletterConfirmMail;
use App\Mail\NewsPostNewsletterMail;
use App\Models\NewsletterSubscriber;
use App\Models\NewsPost;
use App\Services\Privacy\IpHasher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Newsletter subscriptions (double opt-in) and the e-mail sent when a news post
 * goes live. The visitor always gets the same answer, so the form never reveals
 * whether an address is already on the list. Addresses are never logged.
 */
class NewsletterService
{
    /** A post that has been live longer than this is marked as handled without mailing anyone. */
    public const FRESH_HOURS = 72;

    public function __construct(private readonly IpHasher $ipHasher) {}

    public function subscribe(string $email, string $locale, Request $request): NewsletterSubscriber
    {
        $email = mb_strtolower(trim($email));
        $locale = in_array($locale, config('fitsport.locales', ['sr', 'en']), true) ? $locale : 'sr';

        return DB::transaction(function () use ($email, $locale, $request) {
            $subscriber = NewsletterSubscriber::query()->where('email', $email)->lockForUpdate()->first()
                ?? new NewsletterSubscriber(['email' => $email]);

            // Already confirmed and subscribed: nothing to do, and nothing to tell.
            if ($subscriber->exists && $subscriber->isActive()) {
                return $subscriber;
            }

            $subscriber->fill(['locale' => $locale, 'consent_at' => now()]);
            $subscriber->forceFill([
                'token' => NewsletterSubscriber::newToken(),
                'confirmed_at' => null,
                'unsubscribed_at' => null,
                'ip_hash' => $this->ipHasher->hash($request->ip()),
            ])->save();

            Mail::to($subscriber->email)->queue(new NewsletterConfirmMail($subscriber));

            return $subscriber;
        });
    }

    public function findByToken(string $token): ?NewsletterSubscriber
    {
        if (strlen($token) !== 64) {
            return null;
        }

        return NewsletterSubscriber::query()->where('token', $token)->first();
    }

    /**
     * Confirms a pending subscription. Expired or unsubscribed links return false.
     */
    public function confirm(NewsletterSubscriber $subscriber): bool
    {
        if ($subscriber->unsubscribed_at !== null) {
            return false;
        }

        if ($subscriber->confirmed_at === null) {
            if ($subscriber->updated_at !== null && $subscriber->updated_at->lt(now()->subDays(NewsletterSubscriber::CONFIRM_DAYS))) {
                return false;
            }

            $subscriber->forceFill(['confirmed_at' => now()])->save();
        }

        return true;
    }

    public function unsubscribe(NewsletterSubscriber $subscriber): void
    {
        if ($subscriber->unsubscribed_at === null) {
            $subscriber->forceFill(['unsubscribed_at' => now()])->save();
        }
    }

    /**
     * Mails every live, real (non-demo) post that has not been sent yet, once.
     *
     * @return int number of posts handled
     */
    public function sendDuePosts(): int
    {
        $handled = 0;

        NewsPost::query()
            ->published()
            ->where('is_demo', false)
            ->whereNull('newsletter_sent_at')
            ->orderBy('published_at')
            ->get()
            ->each(function (NewsPost $post) use (&$handled) {
                if ($this->sendPost($post)) {
                    $handled++;
                }
            });

        return $handled;
    }

    /**
     * Queues one e-mail per active subscriber, in each subscriber's language.
     * The post is claimed under a row lock, so two runs never mail it twice.
     */
    public function sendPost(NewsPost $post): bool
    {
        $claimed = DB::transaction(function () use ($post) {
            $fresh = NewsPost::query()->whereKey($post->getKey())->lockForUpdate()->first();

            if ($fresh === null || $fresh->newsletter_sent_at !== null || $fresh->is_demo || ! $fresh->isLive()) {
                return null;
            }

            // Base query: updated_at stays as it is, it is the sitemap's lastmod.
            NewsPost::query()->whereKey($fresh->getKey())->toBase()->update(['newsletter_sent_at' => now()]);

            return $fresh;
        });

        if ($claimed === null) {
            return false;
        }

        // A post that went live long ago (e.g. switched from demo to real) is not news any more.
        $liveSince = $claimed->published_at ?? $claimed->created_at;
        if ($liveSince !== null && $liveSince->lt(now()->subHours(self::FRESH_HOURS))) {
            Log::info('Newsletter skipped for an older post.', ['post' => $claimed->getKey()]);

            return true;
        }

        $count = 0;
        NewsletterSubscriber::query()->active()->orderBy('id')->chunkById(200, function ($subscribers) use ($claimed, &$count) {
            foreach ($subscribers as $subscriber) {
                Mail::to($subscriber->email)->queue(new NewsPostNewsletterMail($claimed, $subscriber));
                $count++;
            }
        });

        Log::info('Newsletter queued for a news post.', ['post' => $claimed->getKey(), 'recipients' => $count]);

        return true;
    }
}
