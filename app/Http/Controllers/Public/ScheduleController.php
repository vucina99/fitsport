<?php

namespace App\Http\Controllers\Public;

use App\Models\Trainer;
use App\Models\TrainingType;
use App\Services\Schedule\ClassScheduleService;
use App\Support\PublicContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Response;
use Throwable;

class ScheduleController extends PublicController
{
    public function __invoke(Request $request, ClassScheduleService $schedule, PublicContext $context): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('schedule');
        $timezone = (string) config('fitsport.timezone');

        $weekStart = $this->weekStart($request->query('week'), $timezone);
        $today = CarbonImmutable::now($timezone);

        $locations = $context->locations($locale);
        $locationSlug = $request->query('location');
        $location = collect($locations)->firstWhere('slug', $locationSlug);

        $types = TrainingType::query()->visibleToPublic()->ordered()->get();
        $type = $types->firstWhere('slug', $request->query('program'));

        $trainers = Trainer::query()->visibleToPublic()->ordered()->get();
        $trainer = $trainers->firstWhere('slug', $request->query('trainer'));

        $sessions = $schedule->weekFor($weekStart, [
            'location_ids' => $location ? [$location['id']] : array_column($locations, 'id'),
            'training_type_id' => $type?->id,
            'trainer_id' => $trainer?->id,
        ]);

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $weekStart->addDays($i);
            $days[] = [
                'date' => $date->format('Y-m-d'),
                'weekday' => $date->isoWeekday(),
                'label' => trans('ui.days.'.$date->isoWeekday(), [], $locale),
                'short' => trans('ui.days_short.'.$date->isoWeekday(), [], $locale),
                'dayMonth' => $date->format('j.n.'),
                'today' => $date->isSameDay($today),
            ];
        }

        $hasDemo = $sessions->contains('is_demo', true);
        $seo = $this->pageSeo('schedule', $page, hasDemoContent: $hasDemo);

        // Another week or a filtered view is its own noindex document. Unknown values change
        // nothing, so those URLs are duplicates and keep the clean canonical.
        $variant = $this->variantUrl('schedule', [
            'week' => $weekStart->isSameDay($today->startOfWeek()) ? null : $weekStart->format('o-\WW'),
            'location' => $location['slug'] ?? null,
            'program' => $type?->slug,
            'trainer' => $trainer?->slug,
        ]);
        if ($variant !== null) {
            $seo->variant($variant);
        }

        return $this->render('public/Schedule', $seo, [
            'page' => $this->presenter->page($page, $locale),
            'week' => [
                'start' => $weekStart->format('Y-m-d'),
                'end' => $weekStart->addDays(6)->format('Y-m-d'),
                'label' => trans('ui.schedule.week_of', [
                    'from' => $weekStart->format('j.n.'),
                    'to' => $weekStart->addDays(6)->format('j.n.Y.'),
                ], $locale),
                'iso' => $weekStart->format('o-\WW'),
                'prev' => $weekStart->subWeek()->format('o-\WW'),
                'next' => $weekStart->addWeek()->format('o-\WW'),
                'current' => $today->startOfWeek()->format('o-\WW'),
                'isCurrent' => $weekStart->isSameDay($today->startOfWeek()),
            ],
            'days' => $days,
            'sessions' => $sessions->map(fn ($s) => $this->presenter->session($s, $locale))->values()->all(),
            'filters' => [
                'location' => $location['slug'] ?? null,
                'program' => $type?->slug,
                'trainer' => $trainer?->slug,
            ],
            'options' => [
                'locations' => array_map(fn ($l) => ['value' => $l['slug'], 'label' => $l['name'], 'demo' => $l['demo']], $locations),
                'programs' => $types->map(fn ($t) => ['value' => $t->slug, 'label' => $t->getTranslation('name', $locale)])->values()->all(),
                'trainers' => $trainers->map(fn ($t) => ['value' => $t->slug, 'label' => $t->name])->values()->all(),
            ],
            'hasDemo' => $hasDemo,
        ]);
    }

    /** Accepts ISO week strings like "2026-W48"; anything else falls back to this week. */
    private function weekStart(mixed $week, string $timezone): CarbonImmutable
    {
        $now = CarbonImmutable::now($timezone);

        if (is_string($week) && preg_match('/^(\d{4})-W(\d{2})$/', $week, $m)) {
            // Reject week numbers the ISO year does not have (Carbon would silently roll over).
            $weeksInYear = CarbonImmutable::create((int) $m[1], 12, 28, 0, 0, 0, $timezone)->isoWeek();
            if ((int) $m[2] < 1 || (int) $m[2] > $weeksInYear) {
                return $now->startOfWeek();
            }

            try {
                $start = $now->setISODate((int) $m[1], (int) $m[2])->startOfWeek();
                // keep the calendar within a sane window around today
                if ($start->diffInWeeks($now, true) <= 60) {
                    return $start;
                }
            } catch (Throwable) {
                // fall through to the current week
            }
        }

        return $now->startOfWeek();
    }
}
