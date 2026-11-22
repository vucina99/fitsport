<?php

namespace Tests\Feature\Admin;

use App\Enums\SessionStatus;
use App\Models\ActivityLog;
use App\Models\ClassSession;
use App\Models\Location;
use App\Models\Page;
use App\Models\Trainer;
use App\Models\TrainingType;
use App\Models\User;
use App\Services\Schedule\ClassScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClassSessionAdminTest extends TestCase
{
    use RefreshDatabase;

    private const TZ = 'Europe/Belgrade';

    private Location $location;

    private TrainingType $type;

    protected function setUp(): void
    {
        parent::setUp();

        // Saturday 2026-11-21 10:00 local, ISO week 2026-W47.
        $this->travelTo(CarbonImmutable::parse('2026-11-21 10:00', self::TZ));

        $this->location = Location::factory()->verified()->create(['name' => ['sr' => 'Big Fashion', 'en' => 'Big Fashion']]);
        $this->type = TrainingType::factory()->published()->approved()->create(['name' => ['sr' => 'Pilates', 'en' => 'Pilates'], 'duration_minutes' => 50]);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'location_id' => $this->location->id,
            'training_type_id' => $this->type->id,
            'trainer_id' => null,
            'date' => '2026-11-27',
            'start_time' => '18:00',
            'duration_minutes' => 60,
            'capacity' => 16,
            'is_demo' => false,
            'note' => ['sr' => null, 'en' => null],
            'repeat_until' => null,
        ], $overrides);
    }

    /**
     * @return Collection<int, ClassSession>
     */
    private function series(string $firstDate, string $until, string $time = '18:00'): Collection
    {
        return app(ClassScheduleService::class)->createSeries([
            'location_id' => $this->location->id,
            'training_type_id' => $this->type->id,
            'date' => $firstDate,
            'start_time' => $time,
            'duration_minutes' => 60,
        ], CarbonImmutable::parse($until, self::TZ));
    }

    private function localTime(ClassSession $session): string
    {
        return $session->fresh()->localStartsAt()->format('Y-m-d H:i');
    }

    public function test_guests_are_redirected(): void
    {
        $session = ClassSession::factory()->create();

        $this->get('/admin/sessions')->assertRedirect('/admin/login');
        $this->post('/admin/sessions', $this->payload())->assertRedirect('/admin/login');
        $this->post("/admin/sessions/{$session->id}/cancel", ['reason_sr' => 'x'])->assertRedirect('/admin/login');
        $this->delete("/admin/sessions/{$session->id}")->assertRedirect('/admin/login');

        $this->assertDatabaseCount('class_sessions', 1);
        $this->assertSame(SessionStatus::Scheduled, $session->fresh()->status);
    }

    public function test_inactive_accounts_are_rejected(): void
    {
        $this->actingAs(User::factory()->inactive()->create())
            ->get('/admin/sessions')
            ->assertRedirect('/admin/login');
    }

    public function test_store_converts_local_time_to_utc(): void
    {
        $trainer = Trainer::factory()->create();

        $this->actingAs($this->admin())
            ->post('/admin/sessions', $this->payload([
                'trainer_id' => $trainer->id,
                'note' => ['sr' => 'Ponesite prostirku.', 'en' => 'Bring a mat.'],
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect("/admin/sessions?week=2026-W48&location={$this->location->id}");

        $session = ClassSession::query()->sole();
        // 27 Nov is CET (UTC+1).
        $this->assertSame('2026-11-27 17:00:00', $session->starts_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-27 18:00:00', $session->ends_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('18:00', $session->localStartsAt()->format('H:i'));
        $this->assertSame($trainer->id, $session->trainer_id);
        $this->assertSame(16, $session->capacity);
        $this->assertNull($session->series_uuid);
        $this->assertSame('Bring a mat.', $session->getTranslation('note', 'en'));
        $this->assertTrue(ActivityLog::query()->where('action', 'schedule.created')->exists());
    }

    public function test_weekly_series_across_the_october_dst_change_keeps_18_00_local(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-10-01 09:00', self::TZ));

        $this->actingAs($this->admin())
            ->post('/admin/sessions', $this->payload(['date' => '2026-10-16', 'repeat_until' => '2026-11-06']))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Napravljena je serija od 4 termina.');

        $sessions = ClassSession::query()->orderBy('starts_at')->get();
        $this->assertCount(4, $sessions);
        $this->assertCount(1, $sessions->pluck('series_uuid')->unique());
        $this->assertNotNull($sessions->first()->series_uuid);

        foreach ($sessions as $session) {
            $this->assertSame('18:00', $session->localStartsAt()->format('H:i'));
            $this->assertSame('19:00', $session->localEndsAt()->format('H:i'));
        }

        // Summer time (UTC+2) before 25 Oct 2026, winter time (UTC+1) after.
        $this->assertSame(
            ['2026-10-16 16:00', '2026-10-23 16:00', '2026-10-30 17:00', '2026-11-06 17:00'],
            $sessions->map(fn (ClassSession $s) => $s->starts_at->utc()->format('Y-m-d H:i'))->all(),
        );
    }

    /**
     * @return iterable<string, array{array<string, mixed>, list<string>}>
     */
    public static function invalidPayloads(): iterable
    {
        yield 'date in the past' => [['date' => '2026-11-20'], ['date']];
        yield 'earlier today' => [['date' => '2026-11-21', 'start_time' => '09:00'], ['date']];
        yield 'duration too short' => [['duration_minutes' => 14], ['duration_minutes']];
        yield 'duration too long' => [['duration_minutes' => 241], ['duration_minutes']];
        yield 'ends after midnight' => [['start_time' => '23:30', 'duration_minutes' => 60], ['duration_minutes']];
        yield 'bad time format' => [['start_time' => '6pm'], ['start_time']];
        yield 'bad date format' => [['date' => '27.11.2026'], ['date']];
        yield 'unknown location' => [['location_id' => 99999], ['location_id']];
        yield 'unknown training type' => [['training_type_id' => 99999], ['training_type_id']];
        yield 'unknown trainer' => [['trainer_id' => 99999], ['trainer_id']];
        yield 'repeat end before first class' => [['repeat_until' => '2026-11-20'], ['repeat_until']];
        yield 'serbian note without english' => [['note' => ['sr' => 'Napomena']], ['note.en']];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  list<string>  $errors
     */
    #[DataProvider('invalidPayloads')]
    public function test_store_validation(array $overrides, array $errors): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/sessions', $this->payload($overrides))
            ->assertSessionHasErrors($errors);

        $this->assertDatabaseCount('class_sessions', 0);
    }

    public function test_demo_sessions_may_be_in_the_past(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/sessions', $this->payload(['date' => '2026-11-16', 'is_demo' => true]))
            ->assertSessionHasNoErrors();

        $this->assertTrue(ClassSession::query()->sole()->is_demo);
    }

    public function test_session_may_end_exactly_at_midnight(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/sessions', $this->payload(['start_time' => '23:00', 'duration_minutes' => 60]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('class_sessions', 1);
    }

    public function test_series_longer_than_the_configured_maximum_is_rejected(): void
    {
        config(['fitsport.schedule.max_series_weeks' => 4]);

        $this->actingAs($this->admin())
            ->post('/admin/sessions', $this->payload(['date' => '2026-11-27', 'repeat_until' => '2026-12-25']))
            ->assertSessionHasErrors('repeat_until');

        $this->actingAs($this->admin())
            ->post('/admin/sessions', $this->payload(['date' => '2026-11-27', 'repeat_until' => '2026-12-18']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('class_sessions', 4);
    }

    public function test_a_wall_clock_time_skipped_by_spring_dst_is_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/sessions', $this->payload(['date' => '2027-03-28', 'start_time' => '02:30']))
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseCount('class_sessions', 0);
    }

    public function test_non_demo_sessions_are_rejected_on_an_unverified_demo_location(): void
    {
        $demo = Location::factory()->demo()->create();

        $this->actingAs($this->admin())
            ->post('/admin/sessions', $this->payload(['location_id' => $demo->id]))
            ->assertSessionHasErrors('location_id');

        $this->actingAs($this->admin())
            ->post('/admin/sessions', $this->payload(['location_id' => $demo->id, 'is_demo' => true]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('class_sessions', 1);
    }

    public function test_create_and_edit_screens_render(): void
    {
        [$first] = $this->series('2026-11-23', '2026-12-14')->all();

        $this->actingAs($this->admin())->get('/admin/sessions/create?date=2026-11-25')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/sessions/Form')
                ->where('session', null)
                ->where('defaults.date', '2026-11-25')
                ->where('timezone', self::TZ));

        $this->actingAs($this->admin())->get("/admin/sessions/{$first->id}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/sessions/Form')
                ->where('session.date', '2026-11-23')
                ->where('session.start_time', '18:00')
                ->where('session.duration_minutes', 60)
                ->where('session.series', true)
                ->where('session.future_in_series', 4));
    }

    public function test_update_single_occurrence_only_changes_that_one(): void
    {
        $sessions = $this->series('2026-11-23', '2026-12-14');
        $second = $sessions[1];

        $this->actingAs($this->admin())
            ->put("/admin/sessions/{$second->id}", $this->payload([
                'date' => '2026-12-01',
                'start_time' => '19:15',
                'duration_minutes' => 45,
                'scope' => 'single',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect("/admin/sessions/{$second->id}/edit");

        $this->assertSame('2026-12-01 19:15', $this->localTime($second));
        $this->assertSame(45, (int) $second->fresh()->starts_at->diffInMinutes($second->fresh()->ends_at));
        $this->assertSame('2026-11-23 18:00', $this->localTime($sessions[0]));
        $this->assertSame('2026-12-07 18:00', $this->localTime($sessions[2]));
        $this->assertSame('2026-12-14 18:00', $this->localTime($sessions[3]));
    }

    public function test_update_future_changes_this_and_later_occurrences_keeping_their_dates(): void
    {
        $sessions = $this->series('2026-11-23', '2026-12-14');
        $trainer = Trainer::factory()->create();

        $this->actingAs($this->admin())
            ->put("/admin/sessions/{$sessions[1]->id}", $this->payload([
                'date' => '2026-12-31', // ignored for a series
                'start_time' => '20:00',
                'trainer_id' => $trainer->id,
                'scope' => 'future',
            ]))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Izmenjeno je 3 termina u seriji.');

        $this->assertSame('2026-11-23 18:00', $this->localTime($sessions[0]));
        $this->assertNull($sessions[0]->fresh()->trainer_id);
        $this->assertSame('2026-11-30 20:00', $this->localTime($sessions[1]));
        $this->assertSame('2026-12-07 20:00', $this->localTime($sessions[2]));
        $this->assertSame('2026-12-14 20:00', $this->localTime($sessions[3]));
        $this->assertSame($trainer->id, $sessions[3]->fresh()->trainer_id);
    }

    public function test_update_requires_a_valid_scope_and_rejects_moving_into_the_past(): void
    {
        $session = $this->series('2026-11-23', '2026-11-30')[0];

        $this->actingAs($this->admin())
            ->put("/admin/sessions/{$session->id}", $this->payload(['date' => '2026-11-23', 'scope' => 'all']))
            ->assertSessionHasErrors('scope');

        $this->actingAs($this->admin())
            ->put("/admin/sessions/{$session->id}", $this->payload(['date' => '2026-11-19', 'scope' => 'single']))
            ->assertSessionHasErrors('date');

        $this->assertSame('2026-11-23 18:00', $this->localTime($session));
    }

    public function test_a_past_session_can_still_be_edited_without_moving_it(): void
    {
        $past = ClassSession::factory()->create([
            'location_id' => $this->location->id,
            'training_type_id' => $this->type->id,
            'starts_at' => CarbonImmutable::parse('2026-11-18 18:00', self::TZ)->utc(),
            'ends_at' => CarbonImmutable::parse('2026-11-18 19:00', self::TZ)->utc(),
        ]);

        $this->actingAs($this->admin())
            ->put("/admin/sessions/{$past->id}", $this->payload([
                'date' => '2026-11-18',
                'start_time' => '18:00',
                'capacity' => 10,
                'scope' => 'single',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(10, $past->fresh()->capacity);
    }

    public function test_cancel_requires_a_serbian_reason_and_reinstate_clears_it(): void
    {
        $session = $this->series('2026-11-23', '2026-11-23')[0];

        $this->actingAs($this->admin())
            ->post("/admin/sessions/{$session->id}/cancel", ['reason_sr' => '', 'reason_en' => 'Coach is ill'])
            ->assertSessionHasErrors('reason_sr');
        $this->assertSame(SessionStatus::Scheduled, $session->fresh()->status);

        $this->actingAs($this->admin())
            ->post("/admin/sessions/{$session->id}/cancel", ['reason_sr' => 'Trener je bolestan', 'reason_en' => 'The coach is ill'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $session->refresh();
        $this->assertTrue($session->isCancelled());
        $this->assertSame('Trener je bolestan', $session->getTranslation('cancellation_reason', 'sr'));
        $this->assertSame('The coach is ill', $session->getTranslation('cancellation_reason', 'en'));
        $this->assertTrue(ActivityLog::query()->where('action', 'schedule.cancelled')->where('subject_id', $session->id)->exists());

        $this->actingAs($this->admin())
            ->post("/admin/sessions/{$session->id}/reinstate")
            ->assertSessionHas('success');

        $session->refresh();
        $this->assertSame(SessionStatus::Scheduled, $session->status);
        $this->assertSame([], $session->getTranslations('cancellation_reason'));
    }

    public function test_cancel_with_only_a_serbian_reason(): void
    {
        $session = $this->series('2026-11-23', '2026-11-23')[0];

        $this->actingAs($this->admin())
            ->post("/admin/sessions/{$session->id}/cancel", ['reason_sr' => 'Sala je zatvorena'])
            ->assertSessionHas('success', fn (string $m) => str_contains($m, 'Engleski razlog nije unet'));

        $this->assertSame(['sr' => 'Sala je zatvorena'], $session->fresh()->getTranslations('cancellation_reason'));
    }

    public function test_toggle_full(): void
    {
        $session = ClassSession::factory()->create();

        $this->actingAs($this->admin())->patch("/admin/sessions/{$session->id}/full")->assertSessionHas('success');
        $this->assertTrue($session->fresh()->is_full);

        $this->actingAs($this->admin())->patch("/admin/sessions/{$session->id}/full");
        $this->assertFalse($session->fresh()->is_full);
    }

    public function test_destroy_single_or_future_occurrences(): void
    {
        $sessions = $this->series('2026-11-23', '2026-12-21');

        $this->actingAs($this->admin())
            ->delete("/admin/sessions/{$sessions[1]->id}", ['scope' => 'single'])
            ->assertRedirect('/admin/sessions?week=2026-W49');

        $this->assertModelMissing($sessions[1]);
        $this->assertDatabaseCount('class_sessions', 4);

        $this->actingAs($this->admin())
            ->delete("/admin/sessions/{$sessions[2]->id}", ['scope' => 'future'])
            ->assertSessionHas('success', 'Obrisano je 3 termina iz serije.');

        $this->assertSame([$sessions[0]->id], ClassSession::query()->pluck('id')->all());
    }

    public function test_admin_week_view_shows_demo_cancelled_and_draft_program_sessions(): void
    {
        config(['fitsport.show_demo_content' => false]);
        $draftType = TrainingType::factory()->create(['name' => ['sr' => 'Novi program', 'en' => 'New program']]);
        $demoLocation = Location::factory()->demo()->create();
        $at = fn (string $local) => ['starts_at' => CarbonImmutable::parse($local, self::TZ)->utc(), 'ends_at' => CarbonImmutable::parse($local, self::TZ)->addHour()->utc()];

        $normal = ClassSession::factory()->create(['location_id' => $this->location->id, 'training_type_id' => $this->type->id, ...$at('2026-11-24 18:00')]);
        $cancelled = ClassSession::factory()->cancelled()->create(['location_id' => $this->location->id, 'training_type_id' => $this->type->id, ...$at('2026-11-25 18:00')]);
        $demo = ClassSession::factory()->demo()->create(['location_id' => $demoLocation->id, 'training_type_id' => $this->type->id, ...$at('2026-11-26 18:00')]);
        $draft = ClassSession::factory()->create(['location_id' => $this->location->id, 'training_type_id' => $draftType->id, ...$at('2026-11-27 18:00')]);
        ClassSession::factory()->create(['location_id' => $this->location->id, 'training_type_id' => $this->type->id, ...$at('2026-12-01 18:00')]);

        $this->actingAs($this->admin())
            ->get('/admin/sessions?week=2026-W48')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/sessions/Index')
                ->where('week.iso', '2026-W48')
                ->where('week.prev', '2026-W47')
                ->where('week.next', '2026-W49')
                ->where('days.0.date', '2026-11-23')
                ->has('sessions', 4)
                ->where('sessions.0.id', $normal->id)
                ->where('sessions.0.start', '18:00')
                ->where('sessions.1.cancelled', true)
                ->where('sessions.1.reason', 'Otkazano')
                ->where('sessions.2.demo', true)
                ->where('sessions.3.id', $draft->id)
                ->where('sessions.3.type_published', false)
                ->where('counts', ['total' => 4, 'cancelled' => 1, 'demo' => 1]));

        $this->actingAs($this->admin())
            ->get("/admin/sessions?week=2026-W48&view=cancelled&location={$this->location->id}")
            ->assertInertia(fn (Assert $page) => $page->has('sessions', 1)->where('sessions.0.id', $cancelled->id));

        $this->actingAs($this->admin())
            ->get('/admin/sessions?week=2026-W48&view=demo')
            ->assertInertia(fn (Assert $page) => $page->has('sessions', 1)->where('sessions.0.id', $demo->id));

        // The public schedule hides demo and unpublished programs but keeps
        // cancelled classes visible with their label and reason.
        Page::factory()->published()->approved()->create(['key' => 'schedule']);

        $public = $this->get('/raspored?week=2026-W48')->assertOk();
        $props = $public->viewData('page')['props'];
        $ids = array_column($props['sessions'], 'id');

        $this->assertSame([$normal->id, $cancelled->id], $ids);
        $this->assertTrue($props['sessions'][1]['cancelled']);
        $this->assertSame('Otkazano', $props['sessions'][1]['cancellationReason']);
    }

    public function test_invalid_week_parameter_falls_back_to_the_current_week(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/sessions?week=2026-W99')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('week.iso', '2026-W47')->where('week.isCurrent', true));
    }
}
