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
 * Class sessions for the current local week and the following weeks:
 * - patterns: demo sessions (is_demo) with a demo trainer, length from the program,
 * - timetables: real sourced sessions (not demo) with explicit start and end,
 *   an optional note, no trainer and no capacity.
 * Idempotent: keyed by location, type and start time; series ids are
 * deterministic (UUIDv5).
 */
class ScheduleSeeder extends ContentSeeder
{
    /** @var array<string, int> */
    private array $types = [];

    public function __construct(private readonly ClassScheduleService $schedule) {}

    public function run(): void
    {
        $data = $this->content('ScheduleContent');
        $monday = CarbonImmutable::now(config('fitsport.timezone'))->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();

        $this->types = TrainingType::query()->pluck('id', 'slug')->all();
        $durations = TrainingType::query()->pluck('duration_minutes', 'slug')->all();
        $trainers = Trainer::query()->pluck('id', 'slug');

        foreach ($data['patterns'] as $locationSlug => $rows) {
            $locationId = $this->locationId($locationSlug);

            foreach ($rows as [$weekday, $time, $typeSlug, $trainerSlug, $capacity]) {
                $this->seedWeekly($monday, (int) $data['weeks'], $locationId, $locationSlug, $weekday, $time, $typeSlug, fn (string $date, CarbonImmutable $startsAt) => [
                    'trainer_id' => $trainerSlug ? ($trainers[$trainerSlug] ?? null) : null,
                    'ends_at' => $startsAt->addMinutes((int) $durations[$typeSlug]),
                    'capacity' => $capacity,
                    'note' => null,
                    'is_demo' => true,
                ]);
            }
        }

        foreach ($data['timetables'] ?? [] as $locationSlug => $rows) {
            $locationId = $this->locationId($locationSlug);

            foreach ($rows as [$weekday, $start, $end, $typeSlug, $note]) {
                $this->seedWeekly($monday, (int) $data['timetable_weeks'], $locationId, $locationSlug, $weekday, $start, $typeSlug, fn (string $date) => [
                    'trainer_id' => null,
                    'ends_at' => $this->schedule->localToUtc($date, $end),
                    'capacity' => null,
                    'note' => $note,
                    'is_demo' => false,
                ]);
            }
        }
    }

    /**
     * @param  callable(string, CarbonImmutable): array<string, mixed>  $attributes  per-occurrence values
     */
    private function seedWeekly(CarbonImmutable $monday, int $weeks, int $locationId, string $locationSlug, int $weekday, string $time, string $typeSlug, callable $attributes): void
    {
        $typeId = $this->types[$typeSlug] ?? throw new \RuntimeException("Unknown training type {$typeSlug}");
        $seriesUuid = Uuid::uuid5(Uuid::NAMESPACE_URL, "fitsport-seed:{$locationSlug}:{$typeSlug}:{$weekday}:{$time}")->toString();

        for ($week = 0; $week < $weeks; $week++) {
            $date = $monday->addWeeks($week)->addDays($weekday - 1)->format('Y-m-d');
            $startsAt = $this->schedule->localToUtc($date, $time);

            ClassSession::query()->updateOrCreate(
                [
                    'location_id' => $locationId,
                    'training_type_id' => $typeId,
                    'starts_at' => $startsAt,
                ],
                $attributes($date, $startsAt) + [
                    'series_uuid' => $seriesUuid,
                    'is_full' => false,
                    'status' => SessionStatus::Scheduled,
                ],
            );
        }
    }

    private function locationId(string $slug): int
    {
        return (int) Location::query()->where('slug', $slug)->firstOrFail()->getKey();
    }
}
