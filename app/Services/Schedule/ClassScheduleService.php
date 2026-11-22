<?php

namespace App\Services\Schedule;

use App\Enums\SessionStatus;
use App\Models\ClassSession;
use App\Models\Location;
use App\Models\TrainingType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Class occurrences are stored in UTC but always defined by Europe/Belgrade
 * wall-clock time. Weekly series are expanded per local date, so a class at
 * 18:00 stays at 18:00 local across DST changes (its UTC time shifts).
 *
 * Input keys for create/update:
 *   location_id, training_type_id, trainer_id?, date (Y-m-d, local),
 *   start_time (H:i, local), end_time (H:i, local) or duration_minutes,
 *   capacity?, is_full?, is_demo?, note? (['sr' => ..., 'en' => ...])
 */
class ClassScheduleService
{
    /** Attributes copied as-is onto occurrences. */
    private const PLAIN_ATTRIBUTES = ['location_id', 'training_type_id', 'trainer_id', 'capacity', 'is_full', 'is_demo', 'note'];

    public function __construct(
        private readonly string $timezone = 'Europe/Belgrade',
        private readonly int $maxSeriesWeeks = 52,
    ) {}

    /**
     * Create one occurrence, or a weekly series until (and including) $repeatWeeklyUntil.
     *
     * @param  array<string, mixed>  $data
     * @return Collection<int, ClassSession>
     */
    public function createSeries(array $data, ?CarbonImmutable $repeatWeeklyUntil = null): Collection
    {
        $this->assertRequired($data, ['location_id', 'training_type_id', 'date', 'start_time']);

        $firstDate = $this->parseLocalDate($data['date']);
        $dates = [$firstDate];

        if ($repeatWeeklyUntil !== null) {
            $until = $this->parseLocalDate($repeatWeeklyUntil->format('Y-m-d'));

            if ($until->lessThan($firstDate)) {
                throw new InvalidArgumentException('The repeat end date is before the first class.');
            }

            $date = $firstDate->addWeek();
            while ($date->lessThanOrEqualTo($until)) {
                $dates[] = $date;
                $date = $date->addWeek();
            }

            if (count($dates) > $this->maxSeriesWeeks) {
                throw new InvalidArgumentException("A weekly series may contain at most {$this->maxSeriesWeeks} classes.");
            }
        }

        $seriesUuid = count($dates) > 1 ? (string) Str::uuid() : null;
        $durationMinutes = $this->durationMinutes($data);
        $attributes = Arr::only($data, self::PLAIN_ATTRIBUTES);

        return DB::transaction(function () use ($dates, $data, $durationMinutes, $attributes, $seriesUuid) {
            $sessions = new Collection;

            foreach ($dates as $date) {
                [$startsAt, $endsAt] = $this->window($date->format('Y-m-d'), $data['start_time'], $durationMinutes);

                $sessions->push(ClassSession::query()->create($attributes + [
                    'series_uuid' => $seriesUuid,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'status' => SessionStatus::Scheduled,
                ]));
            }

            return $sessions;
        });
    }

    /**
     * Update a single occurrence. Time changes use the given (or current) local date.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateOccurrence(ClassSession $session, array $data): ClassSession
    {
        return DB::transaction(function () use ($session, $data) {
            $session->fill(Arr::only($data, self::PLAIN_ATTRIBUTES));

            if ($this->touchesTime($data)) {
                $localStart = $session->localStartsAt();
                $date = $data['date'] ?? $localStart->format('Y-m-d');
                $start = $data['start_time'] ?? $localStart->format('H:i');
                $duration = $this->durationMinutes($data + ['start_time' => $start], $session);

                [$session->starts_at, $session->ends_at] = $this->window($date, $start, $duration);
            }

            $session->save();

            return $session;
        });
    }

    /**
     * Apply changes to this occurrence and every later one in the same series.
     * Time changes keep each occurrence's own local date. Returns the number of
     * occurrences updated.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateFutureInSeries(ClassSession $from, array $data): int
    {
        if ($from->series_uuid === null) {
            $this->updateOccurrence($from, Arr::except($data, ['date']));

            return 1;
        }

        unset($data['date']); // a series keeps its weekday rhythm

        return DB::transaction(function () use ($from, $data) {
            $sessions = ClassSession::query()
                ->where('series_uuid', $from->series_uuid)
                ->where('starts_at', '>=', $from->starts_at)
                ->orderBy('starts_at')
                ->lockForUpdate()
                ->get();

            foreach ($sessions as $session) {
                $this->updateOccurrence($session, $data);
            }

            return $sessions->count();
        });
    }

    public function cancel(ClassSession $session, string $reasonSr, ?string $reasonEn = null): ClassSession
    {
        $session->status = SessionStatus::Cancelled;
        $session->cancellation_reason = array_filter(['sr' => $reasonSr, 'en' => $reasonEn], fn ($v) => $v !== null && $v !== '');
        $session->save();

        return $session;
    }

    public function reinstate(ClassSession $session): ClassSession
    {
        $session->status = SessionStatus::Scheduled;
        $session->forgetTranslations('cancellation_reason', asNull: true);
        $session->save();

        return $session;
    }

    /**
     * Sessions for the local (Europe/Belgrade) week containing $weekStart,
     * Monday 00:00 to next Monday 00:00 local time, ordered by start.
     *
     * Filters: location_ids (int[]|null), training_type_id (?int), trainer_id (?int),
     * public (bool, default true: demo rule on sessions, and only sessions whose
     * location and training type are visible to the public). Admin screens pass
     * 'public' => false to see everything.
     *
     * @param  array{location_ids?: list<int>|null, training_type_id?: int|null, trainer_id?: int|null, public?: bool}  $filters
     * @return Collection<int, ClassSession>
     */
    public function weekFor(CarbonImmutable $weekStart, array $filters = []): Collection
    {
        $filters += ['public' => true];

        $localStart = $weekStart->setTimezone($this->timezone)->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
        $localEnd = $localStart->addWeek();

        $query = ClassSession::query()
            ->with(['location', 'trainingType', 'trainer'])
            ->where('starts_at', '>=', $localStart->utc())
            ->where('starts_at', '<', $localEnd->utc())
            ->when(! empty($filters['location_ids']), fn (Builder $q) => $q->whereIn('location_id', $filters['location_ids']))
            ->when(! empty($filters['training_type_id']), fn (Builder $q) => $q->where('training_type_id', $filters['training_type_id']))
            ->when(! empty($filters['trainer_id']), fn (Builder $q) => $q->where('trainer_id', $filters['trainer_id']))
            ->orderBy('starts_at')
            ->orderBy('id');

        if (! empty($filters['public'])) {
            $this->applyPublicVisibility($query);
        }

        return $query->get();
    }

    /**
     * Next scheduled (not cancelled) public sessions from now.
     *
     * @return Collection<int, ClassSession>
     */
    public function upcoming(int $limit, ?int $locationId = null): Collection
    {
        $query = ClassSession::query()
            ->with(['location', 'trainingType', 'trainer'])
            ->scheduled()
            ->where('starts_at', '>=', now()->utc())
            ->when($locationId !== null, fn (Builder $q) => $q->where('location_id', $locationId))
            ->orderBy('starts_at')
            ->orderBy('id')
            ->limit(max(1, $limit));

        $this->applyPublicVisibility($query);

        return $query->get();
    }

    /**
     * @param  Builder<ClassSession>  $query
     */
    private function applyPublicVisibility(Builder $query): void
    {
        $query->visibleToPublic()
            ->whereHas('location', fn (Builder $q) => $q->visibleToPublic())
            ->whereHas('trainingType', fn (Builder $q) => $q->visibleToPublic());
    }

    /**
     * Convert a local date + wall-clock time to UTC.
     */
    public function localToUtc(string $date, string $time): CarbonImmutable
    {
        if (! preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time)) {
            throw new InvalidArgumentException('Time must be in HH:MM format.');
        }

        return CarbonImmutable::createFromFormat('Y-m-d H:i', $this->parseLocalDate($date)->format('Y-m-d').' '.substr($time, 0, 5), $this->timezone)
            ->utc();
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable} UTC start and end
     */
    private function window(string $date, string $startTime, int $durationMinutes): array
    {
        $start = $this->localToUtc($date, $startTime);

        return [$start, $start->addMinutes($durationMinutes)];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function durationMinutes(array $data, ?ClassSession $existing = null): int
    {
        if (! empty($data['duration_minutes'])) {
            $minutes = (int) $data['duration_minutes'];
        } elseif (! empty($data['end_time']) && ! empty($data['start_time'])) {
            $minutes = $this->minutesOfDay($data['end_time']) - $this->minutesOfDay($data['start_time']);

            if ($minutes <= 0) {
                $minutes += 24 * 60; // ends after midnight
            }
        } elseif ($existing !== null) {
            $minutes = (int) $existing->starts_at->diffInMinutes($existing->ends_at);
        } elseif (! empty($data['training_type_id'])) {
            $minutes = (int) (TrainingType::query()->whereKey($data['training_type_id'])->value('duration_minutes') ?? 60);
        } else {
            $minutes = 60;
        }

        if ($minutes < 5 || $minutes > 600) {
            throw new InvalidArgumentException('Class duration must be between 5 and 600 minutes.');
        }

        return $minutes;
    }

    private function minutesOfDay(string $time): int
    {
        if (! preg_match('/^(\d{2}):(\d{2})/', $time, $m)) {
            throw new InvalidArgumentException('Time must be in HH:MM format.');
        }

        return ((int) $m[1]) * 60 + (int) $m[2];
    }

    private function parseLocalDate(mixed $date): CarbonImmutable
    {
        $parsed = is_string($date) ? CarbonImmutable::createFromFormat('!Y-m-d', $date, $this->timezone) : false;

        if (! $parsed) {
            throw new InvalidArgumentException('Date must be in YYYY-MM-DD format.');
        }

        return $parsed;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function touchesTime(array $data): bool
    {
        return isset($data['date']) || isset($data['start_time']) || isset($data['end_time']) || isset($data['duration_minutes']);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $keys
     */
    private function assertRequired(array $data, array $keys): void
    {
        foreach ($keys as $key) {
            if (! isset($data[$key]) || $data[$key] === '') {
                throw new InvalidArgumentException("Missing required schedule field: {$key}.");
            }
        }

        if (! Location::query()->whereKey($data['location_id'])->exists()) {
            throw new InvalidArgumentException('Unknown location.');
        }
    }
}
