<?php

use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled tasks (run `php artisan schedule:run` every minute via cron)
|--------------------------------------------------------------------------
*/

// Newsletter: a post that just went live (or a scheduled one whose time has come) is
// mailed to the subscribers once. Runs before the queue worker so the mail goes out in the same minute.
Schedule::command('fitsport:newsletter')->everyMinute()->withoutOverlapping(5);

// Queued mail (form notifications and the newsletter). Shared hosting has no long-running worker, so the
// one-minute cron empties the queue and exits; a VPS can run queue:work under Supervisor instead.
Schedule::command('queue:work', ['--stop-when-empty', '--tries=3', '--max-time=50'])
    ->everyMinute()
    ->withoutOverlapping(5);

// Data retention: contact messages, resolved complaints, activity logs and unconfirmed or
// unsubscribed newsletter addresses past their retention window.
Schedule::command('model:prune', [
    '--model' => [ContactMessage::class, Complaint::class, ActivityLog::class, NewsletterSubscriber::class],
])->dailyAt('03:15')->timezone('Europe/Belgrade')->withoutOverlapping();

// Keep the database queue table tidy.
Schedule::command('queue:prune-failed', ['--hours' => 24 * 30])->weekly();
