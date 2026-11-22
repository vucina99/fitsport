<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClassSessionRequest;
use App\Http\Requests\Admin\ClassSessionUpdateRequest;
use App\Models\ClassSession;
use App\Models\Location;
use App\Models\Trainer;
use App\Models\TrainingType;
use App\Services\ActivityLogger;
use App\Services\Schedule\ClassScheduleService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/**
 * Admin class calendar. Every write goes through ClassScheduleService, which
 * turns Europe/Belgrade wall-clock input into UTC (DST safe).
 */
class ClassSessionController extends Controller
{
    private const VIEWS = ['all', 'scheduled', 'cancelled', 'demo'];

    private const DAY_NAMES = [1 => 'Ponedeljak', 2 => 'Utorak', 3 => 'Sreda', 4 => 'Četvrtak', 5 => 'Petak', 6 => 'Subota', 7 => 'Nedelja'];

    public function index(Request $request, ClassScheduleService $schedule): Response
    {
        $this->authorize('viewAny', ClassSession::class);

        $timezone = $this->timezone();
        $weekStart = $this->weekStart($request->query('week'));
        $today = CarbonImmutable::now($timezone);

        $locationId = $request->integer('location') ?: null;
        $typeId = $request->integer('type') ?: null;
        $trainerId = $request->integer('trainer') ?: null;
        $view = in_array($request->query('view'), self::VIEWS, true) ? (string) $request->query('view') : 'all';

        $sessions = $schedule->weekFor($weekStart, [
            'public' => false,
            'location_ids' => $locationId ? [$locationId] : null,
            'training_type_id' => $typeId,
            'trainer_id' => $trainerId,
        ])->filter(fn (ClassSession $s) => match ($view) {
            'scheduled' => ! $s->isCancelled(),
            'cancelled' => $s->isCancelled(),
            'demo' => $s->is_demo,
            default => true,
        });

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $weekStart->addDays($i);
            $days[] = [
                'date' => $date->format('Y-m-d'),
                'label' => self::DAY_NAMES[$date->isoWeekday()],
                'dayMonth' => $date->format('j.n.'),
                'today' => $date->isSameDay($today),
            ];
        }

        return Inertia::render('admin/sessions/Index', [
            'week' => [
                'iso' => $weekStart->format('o-\WW'),
                'label' => $weekStart->format('j.n.').' do '.$weekStart->addDays(6)->format('j.n.Y.'),
                'prev' => $weekStart->subWeek()->format('o-\WW'),
                'next' => $weekStart->addWeek()->format('o-\WW'),
                'current' => $today->startOfWeek()->format('o-\WW'),
                'isCurrent' => $weekStart->isSameDay($today->startOfWeek()),
            ],
            'days' => $days,
            'sessions' => $sessions->map(fn (ClassSession $s) => $this->row($s, $today))->values()->all(),
            'counts' => [
                'total' => $sessions->count(),
                'cancelled' => $sessions->filter->isCancelled()->count(),
                'demo' => $sessions->where('is_demo', true)->count(),
            ],
            'filters' => [
                'location' => $locationId,
                'type' => $typeId,
                'trainer' => $trainerId,
                'view' => $view,
            ],
            'timezone' => $timezone,
            ...$this->options(),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', ClassSession::class);

        $date = $request->query('date');
        $date = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : CarbonImmutable::now($this->timezone())->addDay()->format('Y-m-d');

        return Inertia::render('admin/sessions/Form', [
            'session' => null,
            'defaults' => [
                'date' => $date,
                'location_id' => $request->integer('location') ?: null,
            ],
            'maxSeriesWeeks' => (int) config('fitsport.schedule.max_series_weeks', 52),
            'timezone' => $this->timezone(),
            ...$this->options(),
        ]);
    }

    public function store(ClassSessionRequest $request, ClassScheduleService $schedule, ActivityLogger $activity): RedirectResponse
    {
        try {
            $sessions = $schedule->createSeries($request->scheduleData(), $request->repeatUntil());
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['date' => 'Termin nije sačuvan: proverite datum, vreme i trajanje.']);
        }

        $first = $sessions->first();
        $activity->log('schedule.created', $first, 'ClassSession #'.$first->id, ['occurrences' => $sessions->count(), 'series' => $first->series_uuid], $request->user());

        $message = $sessions->count() > 1
            ? "Napravljena je serija od {$sessions->count()} termina."
            : 'Termin je sačuvan.';

        return redirect()
            ->route('admin.sessions.index', ['week' => $first->localStartsAt()->format('o-\WW'), 'location' => $first->location_id])
            ->with('success', $message);
    }

    public function edit(ClassSession $session): Response
    {
        $this->authorize('update', $session);

        $session->loadMissing(['location', 'trainingType', 'trainer']);
        $start = $session->localStartsAt();

        return Inertia::render('admin/sessions/Form', [
            'session' => [
                'id' => $session->id,
                'location_id' => $session->location_id,
                'training_type_id' => $session->training_type_id,
                'trainer_id' => $session->trainer_id,
                'date' => $start->format('Y-m-d'),
                'start_time' => $start->format('H:i'),
                'duration_minutes' => (int) $session->starts_at->diffInMinutes($session->ends_at),
                'capacity' => $session->capacity,
                'is_full' => $session->is_full,
                'is_demo' => $session->is_demo,
                'note' => $session->getTranslations('note'),
                'status' => $session->status->value,
                'cancellation_reason' => $session->getTranslations('cancellation_reason'),
                'series' => $session->series_uuid !== null,
                'future_in_series' => $session->series_uuid !== null
                    ? ClassSession::query()->where('series_uuid', $session->series_uuid)->where('starts_at', '>=', $session->starts_at)->count()
                    : 1,
                'past' => $session->starts_at->lt(now()),
                'week' => $start->format('o-\WW'),
                'summary' => $session->trainingType?->getTranslation('name', 'sr').', '.$start->format('d.m.Y. H:i').', '.$session->location?->getTranslation('name', 'sr'),
            ],
            'defaults' => null,
            'maxSeriesWeeks' => (int) config('fitsport.schedule.max_series_weeks', 52),
            'timezone' => $this->timezone(),
            ...$this->options(),
        ]);
    }

    public function update(ClassSessionUpdateRequest $request, ClassSession $session, ClassScheduleService $schedule, ActivityLogger $activity): RedirectResponse
    {
        $data = $request->scheduleData();

        try {
            $count = $request->scope() === ClassSessionUpdateRequest::SCOPE_FUTURE
                ? $schedule->updateFutureInSeries($session, $data)
                : ($schedule->updateOccurrence($session, $data)->exists ? 1 : 0);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['date' => 'Termin nije sačuvan: proverite datum, vreme i trajanje.']);
        }

        $activity->log('schedule.updated', $session, 'ClassSession #'.$session->id, ['scope' => $request->scope(), 'occurrences' => $count], $request->user());

        return redirect()
            ->route('admin.sessions.edit', $session)
            ->with('success', $count > 1 ? "Izmenjeno je {$count} termina u seriji." : 'Termin je sačuvan.');
    }

    public function destroy(Request $request, ClassSession $session, ActivityLogger $activity): RedirectResponse
    {
        $this->authorize('delete', $session);

        $future = $request->input('scope') === ClassSessionUpdateRequest::SCOPE_FUTURE && $session->series_uuid !== null;
        $week = $session->localStartsAt()->format('o-\WW');

        $count = DB::transaction(function () use ($session, $future) {
            if (! $future) {
                $session->delete();

                return 1;
            }

            $sessions = ClassSession::query()
                ->where('series_uuid', $session->series_uuid)
                ->where('starts_at', '>=', $session->starts_at)
                ->lockForUpdate()
                ->get();

            // Delete one by one so model events (cache invalidation) fire.
            $sessions->each->delete();

            return $sessions->count();
        });

        $activity->log('schedule.deleted', null, 'ClassSession #'.$session->id, ['occurrences' => $count, 'series' => $session->series_uuid], $request->user());

        return redirect()
            ->route('admin.sessions.index', ['week' => $week])
            ->with('success', $count > 1 ? "Obrisano je {$count} termina iz serije." : 'Termin je obrisan.');
    }

    /**
     * @return array<string, mixed>
     */
    private function row(ClassSession $s, CarbonImmutable $now): array
    {
        $start = $s->localStartsAt();

        return [
            'id' => $s->id,
            'date' => $start->format('Y-m-d'),
            'start' => $start->format('H:i'),
            'end' => $s->localEndsAt()->format('H:i'),
            'type' => $s->trainingType?->getTranslation('name', 'sr'),
            'type_published' => $s->trainingType?->isPublished() ?? false,
            'trainer' => $s->trainer?->name,
            'location' => $s->location?->getTranslation('name', 'sr'),
            'location_id' => $s->location_id,
            'capacity' => $s->capacity,
            'status' => $s->status->value,
            'cancelled' => $s->isCancelled(),
            'reason' => $s->getTranslation('cancellation_reason', 'sr', false) ?: null,
            'full' => $s->is_full,
            'demo' => $s->is_demo,
            'series' => $s->series_uuid !== null,
            'past' => $s->starts_at->lt($now),
        ];
    }

    /**
     * Accepts ISO weeks like "2026-W48"; anything else means the current week.
     */
    private function weekStart(mixed $week): CarbonImmutable
    {
        $now = CarbonImmutable::now($this->timezone());

        if (is_string($week) && preg_match('/^(\d{4})-W(\d{2})$/', $week, $m)) {
            $weeksInYear = CarbonImmutable::create((int) $m[1], 12, 28, 0, 0, 0, $this->timezone())->isoWeek();

            if ((int) $m[2] >= 1 && (int) $m[2] <= $weeksInYear) {
                $start = $now->setISODate((int) $m[1], (int) $m[2])->startOfWeek();

                if ($start->diffInWeeks($now, true) <= 104) {
                    return $start;
                }
            }
        }

        return $now->startOfWeek();
    }

    private function timezone(): string
    {
        return (string) config('fitsport.timezone', 'Europe/Belgrade');
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return [
            'locations' => Location::query()->ordered()->get(['id', 'name', 'is_demo', 'is_verified', 'sort_order'])
                ->map(fn (Location $l) => [
                    'id' => $l->id,
                    'name' => $l->getTranslation('name', 'sr'),
                    'is_demo' => $l->is_demo,
                    'is_verified' => $l->is_verified,
                ])->all(),
            'types' => TrainingType::query()->ordered()->get(['id', 'name', 'duration_minutes', 'status', 'sort_order'])
                ->map(fn (TrainingType $t) => [
                    'id' => $t->id,
                    'name' => $t->getTranslation('name', 'sr'),
                    'duration_minutes' => $t->duration_minutes,
                    'published' => $t->status->value === 'published',
                ])->all(),
            'trainers' => Trainer::query()->ordered()->get(['id', 'name', 'is_demo', 'sort_order'])
                ->map(fn (Trainer $t) => ['id' => $t->id, 'name' => $t->name, 'is_demo' => $t->is_demo])->all(),
            'statuses' => array_map(fn (SessionStatus $s) => ['value' => $s->value, 'label' => $s->label()], SessionStatus::cases()),
        ];
    }
}
