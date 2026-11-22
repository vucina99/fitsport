<?php

namespace Tests\Feature\Domain;

use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Location;
use App\Models\Trainer;
use App\Models\TrainingType;
use App\Services\Schedule\ClassScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ClassScheduleServiceTest extends TestCase
{
    use RefreshDatabase;

    private ClassScheduleService $service;

    private Location $location;

    private TrainingType $type;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ClassScheduleService::class);
        $this->location = Location::factory()->verified()->create();
        $this->type = TrainingType::factory()->published()->create(['duration_minutes' => 60]);
    }

    private function base(array $overrides = []): array
    {
        return $overrides + [
            'location_id' => $this->location->id,
            'training_type_id' => $this->type->id,
            'start_time' => '18:00',
            'end_time' => '19:00',
            'capacity' => 20,
        ];
    }

    public function test_autumn_dst_change_keeps_local_time_and_shifts_utc(): void
    {
        // DST ends Sunday 25 October 2026 in Europe/Belgrade.
        $sessions = $this->service->createSeries($this->base(['date' => '2026-10-22']), CarbonImmutable::parse('2026-11-05'));

        $this->assertCount(3, $sessions);
        $this->assertSame(['2026-10-22 16:00', '2026-10-29 17:00', '2026-11-05 17:00'], $sessions->map(fn ($s) => $s->starts_at->utc()->format('Y-m-d H:i'))->all());
        foreach ($sessions as $session) {
            $fresh = $session->fresh();
            $this->assertSame('18:00', $fresh->localStartsAt()->format('H:i'));
            $this->assertSame('19:00', $fresh->localEndsAt()->format('H:i'));
        }
        $this->assertCount(1, $sessions->pluck('series_uuid')->unique());
        $this->assertNotNull($sessions->first()->series_uuid);
    }

    public function test_spring_dst_change_keeps_local_time_and_shifts_utc(): void
    {
        // DST starts Sunday 28 March 2027 in Europe/Belgrade.
        $sessions = $this->service->createSeries($this->base(['date' => '2027-03-21']), CarbonImmutable::parse('2027-04-04'));

        // Sundays: 21 Mar (CET), 28 Mar (DST day, CEST), 4 Apr (CEST).
        $this->assertSame(['2027-03-21 17:00', '2027-03-28 16:00', '2027-04-04 16:00'], $sessions->map(fn ($s) => $s->starts_at->utc()->format('Y-m-d H:i'))->all());
        $this->assertSame(['18:00', '18:00', '18:00'], $sessions->map(fn ($s) => $s->fresh()->localStartsAt()->format('H:i'))->all());
    }

    public function test_class_on_the_autumn_dst_sunday_itself(): void
    {
        $sessions = $this->service->createSeries($this->base(['date' => '2026-10-18']), CarbonImmutable::parse('2026-10-25'));

        $this->assertSame(['2026-10-18 16:00', '2026-10-25 17:00'], $sessions->map(fn ($s) => $s->starts_at->utc()->format('Y-m-d H:i'))->all());
    }

    public function test_single_occurrence_has_no_series_and_duration_from_type(): void
    {
        $sessions = $this->service->createSeries(['location_id' => $this->location->id, 'training_type_id' => $this->type->id, 'date' => '2026-12-01', 'start_time' => '09:30']);

        $this->assertCount(1, $sessions);
        $this->assertNull($sessions->first()->series_uuid);
        $this->assertSame(60, (int) $sessions->first()->starts_at->diffInMinutes($sessions->first()->ends_at));
        $this->assertSame(SessionStatus::Scheduled, $sessions->first()->status);
    }

    public function test_class_ending_after_midnight(): void
    {
        $session = $this->service->createSeries($this->base(['date' => '2026-12-01', 'start_time' => '23:30', 'end_time' => '00:30']))->first();

        $this->assertSame(60, (int) $session->starts_at->diffInMinutes($session->ends_at));
        $this->assertSame('2026-12-02', $session->localEndsAt()->format('Y-m-d'));
    }

    public function test_validation_errors(): void
    {
        $this->assertThrows(fn () => $this->service->createSeries($this->base(['date' => '2026-12-10']), CarbonImmutable::parse('2026-12-01')), InvalidArgumentException::class);
        $this->assertThrows(fn () => $this->service->createSeries($this->base(['date' => '01.12.2026'])), InvalidArgumentException::class);
        $this->assertThrows(fn () => $this->service->createSeries($this->base(['date' => '2026-12-01', 'start_time' => '25h'])), InvalidArgumentException::class);
        $this->assertThrows(fn () => $this->service->createSeries($this->base(['date' => '2026-12-01', 'location_id' => 9999])), InvalidArgumentException::class);
        $this->assertThrows(fn () => $this->service->createSeries(['date' => '2026-12-01']), InvalidArgumentException::class);
        $this->assertThrows(fn () => $this->service->createSeries($this->base(['date' => '2026-01-01']), CarbonImmutable::parse('2028-01-01')), InvalidArgumentException::class);
        $this->assertSame(0, ClassSession::count(), 'Nothing is written when validation fails');
    }

    public function test_update_occurrence_changes_only_that_session(): void
    {
        $sessions = $this->service->createSeries($this->base(['date' => '2026-12-01']), CarbonImmutable::parse('2026-12-15'));
        $trainer = Trainer::factory()->create();

        $this->service->updateOccurrence($sessions[1], ['start_time' => '19:15', 'end_time' => '20:00', 'trainer_id' => $trainer->id]);

        $updated = $sessions[1]->fresh();
        $this->assertSame('19:15', $updated->localStartsAt()->format('H:i'));
        $this->assertSame('20:00', $updated->localEndsAt()->format('H:i'));
        $this->assertSame('2026-12-08', $updated->localStartsAt()->format('Y-m-d'));
        $this->assertSame($trainer->id, $updated->trainer_id);
        $this->assertSame('18:00', $sessions[0]->fresh()->localStartsAt()->format('H:i'));
        $this->assertNull($sessions[2]->fresh()->trainer_id);
    }

    public function test_update_occurrence_can_move_date_and_keep_duration(): void
    {
        $session = $this->service->createSeries($this->base(['date' => '2026-12-01']))->first();

        $this->service->updateOccurrence($session, ['date' => '2026-12-03']);

        $this->assertSame('2026-12-03 18:00', $session->fresh()->localStartsAt()->format('Y-m-d H:i'));
        $this->assertSame('19:00', $session->fresh()->localEndsAt()->format('H:i'));
    }

    public function test_update_future_in_series_across_dst(): void
    {
        $sessions = $this->service->createSeries($this->base(['date' => '2026-10-15']), CarbonImmutable::parse('2026-11-05'));

        $count = $this->service->updateFutureInSeries($sessions[1], ['start_time' => '17:30', 'end_time' => '18:30', 'capacity' => 12, 'date' => '2030-01-01']);

        $this->assertSame(3, $count);
        $this->assertSame('18:00', $sessions[0]->fresh()->localStartsAt()->format('H:i'));
        $this->assertSame(20, $sessions[0]->fresh()->capacity);
        foreach ([1, 2, 3] as $i) {
            $fresh = $sessions[$i]->fresh();
            $this->assertSame('17:30', $fresh->localStartsAt()->format('H:i'));
            $this->assertSame(12, $fresh->capacity);
            $this->assertSame($sessions[$i]->localStartsAt()->format('Y-m-d'), $fresh->localStartsAt()->format('Y-m-d'), 'Weekday is kept');
        }
        // 22 Oct is CEST, 29 Oct is CET: same local time, different UTC.
        $this->assertSame('15:30', $sessions[1]->fresh()->starts_at->utc()->format('H:i'));
        $this->assertSame('16:30', $sessions[2]->fresh()->starts_at->utc()->format('H:i'));
    }

    public function test_update_future_without_series_updates_single(): void
    {
        $session = $this->service->createSeries($this->base(['date' => '2026-12-01']))->first();

        $this->assertSame(1, $this->service->updateFutureInSeries($session, ['capacity' => 5]));
        $this->assertSame(5, $session->fresh()->capacity);
    }

    public function test_cancel_and_reinstate(): void
    {
        $session = $this->service->createSeries($this->base(['date' => '2026-12-01']))->first();

        $this->service->cancel($session, 'Trener je bolestan', 'The coach is ill');
        $session->refresh();
        $this->assertTrue($session->isCancelled());
        $this->assertSame('Trener je bolestan', $session->getTranslation('cancellation_reason', 'sr'));
        $this->assertSame('The coach is ill', $session->getTranslation('cancellation_reason', 'en'));

        $this->service->reinstate($session);
        $this->assertSame(SessionStatus::Scheduled, $session->fresh()->status);
        $this->assertNull($session->fresh()->getRawOriginal('cancellation_reason'));
        $this->assertSame([], $session->fresh()->getTranslations('cancellation_reason'));
    }

    public function test_week_for_uses_local_week_boundaries_and_order(): void
    {
        // Monday 26 Oct 2026 00:00 local = 25 Oct 23:00 UTC (just after the DST change).
        $sunday = $this->service->createSeries($this->base(['date' => '2026-10-25', 'start_time' => '23:30', 'end_time' => '23:59']))->first();
        $mondayEarly = $this->service->createSeries($this->base(['date' => '2026-10-26', 'start_time' => '00:15', 'end_time' => '01:00']))->first();
        $later = $this->service->createSeries($this->base(['date' => '2026-10-28', 'start_time' => '07:00', 'end_time' => '08:00']))->first();
        $sundayEnd = $this->service->createSeries($this->base(['date' => '2026-11-01', 'start_time' => '22:00', 'end_time' => '23:00']))->first();
        $nextMonday = $this->service->createSeries($this->base(['date' => '2026-11-02', 'start_time' => '00:00', 'end_time' => '01:00']))->first();

        $week = $this->service->weekFor(CarbonImmutable::parse('2026-10-28 12:00', 'Europe/Belgrade'));

        $this->assertSame([$mondayEarly->id, $later->id, $sundayEnd->id], $week->pluck('id')->all());
        $this->assertNotContains($sunday->id, $week->pluck('id'));
        $this->assertNotContains($nextMonday->id, $week->pluck('id'));
        $this->assertTrue($week->first()->relationLoaded('location'));
        $this->assertTrue($week->first()->relationLoaded('trainingType'));
        $this->assertTrue($week->first()->relationLoaded('trainer'));
    }

    public function test_week_for_filters(): void
    {
        $otherLocation = Location::factory()->verified()->create();
        $otherType = TrainingType::factory()->published()->create();
        $trainer = Trainer::factory()->published()->create();

        $a = $this->service->createSeries($this->base(['date' => '2026-12-01', 'trainer_id' => $trainer->id]))->first();
        $b = $this->service->createSeries($this->base(['date' => '2026-12-02', 'location_id' => $otherLocation->id]))->first();
        $c = $this->service->createSeries($this->base(['date' => '2026-12-03', 'training_type_id' => $otherType->id]))->first();
        $monday = CarbonImmutable::parse('2026-11-30', 'Europe/Belgrade');

        $this->assertSame([$a->id, $c->id], $this->service->weekFor($monday, ['location_ids' => [$this->location->id]])->pluck('id')->all());
        $this->assertSame([$c->id], $this->service->weekFor($monday, ['training_type_id' => $otherType->id])->pluck('id')->all());
        $this->assertSame([$a->id], $this->service->weekFor($monday, ['trainer_id' => $trainer->id])->pluck('id')->all());
        $this->assertSame([$a->id, $b->id, $c->id], $this->service->weekFor($monday, ['location_ids' => null, 'training_type_id' => null, 'trainer_id' => null])->pluck('id')->all());
    }

    public function test_week_for_public_visibility_rules(): void
    {
        $demoLocation = Location::factory()->demo()->create();
        $draftLocation = Location::factory()->draft()->create();
        $draftType = TrainingType::factory()->draft()->create();

        $visible = $this->service->createSeries($this->base(['date' => '2026-12-01']))->first();
        $demoSession = $this->service->createSeries($this->base(['date' => '2026-12-01', 'is_demo' => true]))->first();
        $atDemoLocation = $this->service->createSeries($this->base(['date' => '2026-12-02', 'location_id' => $demoLocation->id, 'is_demo' => true]))->first();
        $this->service->createSeries($this->base(['date' => '2026-12-02', 'location_id' => $draftLocation->id]));
        $this->service->createSeries($this->base(['date' => '2026-12-03', 'training_type_id' => $draftType->id]));
        $cancelled = $this->service->cancel($this->service->createSeries($this->base(['date' => '2026-12-04']))->first(), 'Otkazano');
        $monday = CarbonImmutable::parse('2026-11-30', 'Europe/Belgrade');

        config(['fitsport.show_demo_content' => false]);
        $this->assertSame([$visible->id, $cancelled->id], $this->service->weekFor($monday)->pluck('id')->all(), 'Public by default; cancelled stays visible');

        config(['fitsport.show_demo_content' => true]);
        $this->assertEqualsCanonicalizing([$visible->id, $demoSession->id, $atDemoLocation->id, $cancelled->id], $this->service->weekFor($monday)->pluck('id')->all());

        $this->assertCount(6, $this->service->weekFor($monday, ['public' => false]), 'Admin sees everything');
    }

    public function test_upcoming_returns_next_public_scheduled_sessions(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-21 12:00', 'UTC'));
        config(['fitsport.show_demo_content' => false]);
        $other = Location::factory()->verified()->create();

        $this->service->createSeries($this->base(['date' => '2026-11-20'])); // past
        $first = $this->service->createSeries($this->base(['date' => '2026-11-22']))->first();
        $second = $this->service->createSeries($this->base(['date' => '2026-11-23', 'location_id' => $other->id]))->first();
        $this->service->cancel($this->service->createSeries($this->base(['date' => '2026-11-22', 'start_time' => '10:00']))->first(), 'Otkazano');
        $this->service->createSeries($this->base(['date' => '2026-11-22', 'start_time' => '11:00', 'is_demo' => true]));
        $third = $this->service->createSeries($this->base(['date' => '2026-11-24']))->first();

        $this->assertSame([$first->id, $second->id, $third->id], $this->service->upcoming(5)->pluck('id')->all());
        $this->assertSame([$first->id, $second->id], $this->service->upcoming(2)->pluck('id')->all());
        $this->assertSame([$second->id], $this->service->upcoming(5, $other->id)->pluck('id')->all());
    }

    public function test_local_to_utc(): void
    {
        $this->assertSame('2026-07-01 16:00', $this->service->localToUtc('2026-07-01', '18:00')->format('Y-m-d H:i'));
        $this->assertSame('2026-01-15 17:00', $this->service->localToUtc('2026-01-15', '18:00')->format('Y-m-d H:i'));
    }
}
