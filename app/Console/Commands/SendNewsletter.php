<?php

namespace App\Console\Commands;

use App\Services\Newsletter\NewsletterService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Queues the newsletter e-mail for every news post that went live and has not
 * been mailed yet (published now, or a scheduled post whose time has come).
 * Runs every minute from the scheduler; each post is mailed once.
 */
#[Signature('fitsport:newsletter')]
#[Description('Queue the newsletter e-mail for news posts that just went live')]
class SendNewsletter extends Command
{
    public function handle(NewsletterService $newsletter): int
    {
        $handled = $newsletter->sendDuePosts();

        if ($handled > 0) {
            $this->info("Newsletter handled for {$handled} post(s).");
        }

        return self::SUCCESS;
    }
}
