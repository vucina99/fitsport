<?php

namespace Tests\Feature\Public;

use App\Support\LocalizedRoutes;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * Shared hosting has no long-running queue worker: the one-minute cron
 * (`schedule:run`) empties the database queue, which is what sends the
 * form notifications.
 */
class QueuedMailDeliveryTest extends PublicTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->createPages();
    }

    private function queueWorkEvent(): ?Event
    {
        return collect(app(Schedule::class)->events())
            ->first(fn (Event $event) => str_contains((string) $event->command, 'queue:work'));
    }

    public function test_the_scheduler_empties_the_queue_every_minute_and_exits(): void
    {
        $event = $this->queueWorkEvent();

        $this->assertNotNull($event, 'queue:work must be scheduled');
        $this->assertSame('* * * * *', $event->expression);
        $this->assertStringContainsString('--stop-when-empty', (string) $event->command);
        $this->assertStringContainsString('--tries=3', (string) $event->command);
        // A worker that is still sending must not get a second copy started next to it.
        $this->assertTrue($event->withoutOverlapping);
    }

    public function test_a_contact_message_waits_in_the_queue_until_the_worker_sends_it(): void
    {
        config([
            'queue.default' => 'database',
            'mail.default' => 'array',
            'fitsport.notifications.contact_email' => 'kontakt@example.test',
        ]);

        $this->post(LocalizedRoutes::url('contact', 'sr'), [
            'name' => 'Marko Marković',
            'email' => 'marko@example.test',
            'message' => 'Zanima me cena mesečne članarine za studente.',
            'consent' => '1',
            'website' => '',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1, DB::table('jobs')->count());
        $this->assertCount(0, app('mailer')->getSymfonyTransport()->messages());

        Artisan::call('queue:work', ['--stop-when-empty' => true, '--tries' => 3]);

        $this->assertSame(0, DB::table('jobs')->count());
        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertSame('kontakt@example.test', $sent[0]->getEnvelope()->getRecipients()[0]->getAddress());
    }
}
