<?php

namespace Database\Seeders;

use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Location;
use App\Models\Trainer;
use App\Models\TrainingType;
use App\Services\Schedule\ClassScheduleService;
use Carbon\CarbonImmutable;
use Ramsey\Uuid\Uuid;

/**
 * Demo class sessions for the current local week and the following weeks.
 * Every seeded session is is_demo. Idempotent: keyed by location, type and
 * start time; series ids are deterministic (UUIDv5).
 */
class ScheduleSeeder extends ContentSeeder
{
    public function __construct(private readonly ClassScheduleService $schedule) {}

    public function run(): void
    {
        $data = $this->content('ScheduleContent');
        $timezone = config('fitsport.timezone');
        $monday = CarbonImmutable::now($timezone)->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();

        $types = TrainingType::query()->pluck('id', 'slug');
        $trainers = Trainer::query()->pluck('id', 'slug');

        foreach ($data['patterns'] as $locationSlug => $rows) {
            $location = Location::query()->where('slug', $locationSlug)->firstOrFail();

            foreach ($rows as [$weekday, $time, $typeSlug, $trainerSlug, $capacity]) {
                $typeId = $types[$typeSlug] ?? throw new \RuntimeException("Unknown training type {$typeSlug}");
                $duration = (int) TrainingType::query()->whereKey($typeId)->value('duration_minutes');
                $seriesUuid = Uuid::uuid5(Uuid::NAMESPACE_URL, "fitsport-seed:{$locationSlug}:{$typeSlug}:{$weekday}:{$time}")->toString();

                for ($week = 0; $week < $data['weeks']; $week++) {
                    $date = $monday->addWeeks($week)->addDays($weekday - 1)->format('Y-m-d');
                    $startsAt = $this->schedule->localToUtc($date, $time);

                    ClassSession::query()->updateOrCreate(
                        [
                            'location_id' => $location->id,
                            'training_type_id' => $typeId,
                            'starts_at' => $startsAt,
                        ],
                        [
                            'trainer_id' => $trainerSlug ? ($trainers[$trainerSlug] ?? null) : null,
                            'series_uuid' => $seriesUuid,
                            'ends_at' => $startsAt->addMinutes($duration),
                            'capacity' => $capacity,
                            'is_full' => false,
                            'status' => SessionStatus::Scheduled,
                            'is_demo' => true,
                        ],
                    );
                }
            }
        }
    }
}
