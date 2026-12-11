<?php

namespace App\Http\Controllers\Public;

use App\Content\ClassSlot;
use App\Content\Programmes;
use App\Content\Timetable;
use App\Support\PublicContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * The weekly timetable. Classes are the same every week, so the page shows
 * the current week with its dates, filtered by club, programme and coach.
 */
class ScheduleController extends PublicController
{
    public function __invoke(Request $request, Timetable $timetable, Programmes $programmes, PublicContext $context): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('schedule');
        $today = CarbonImmutable::now((string) config('fitsport.timezone'));
        $weekStart = $today->startOfWeek();

        $locations = $context->locations($locale);
        $location = collect($locations)->firstWhere('slug', $request->query('location'));
        $type = $programmes->find(is_string($request->query('program')) ? $request->query('program') : null);
        $coaches = $programmes->coaches();
        $coach = is_string($request->query('trainer')) && isset($coaches[$request->query('trainer')]) ? $request->query('trainer') : null;

        $sessions = $timetable->week(
            $weekStart,
            $location ? [$location['slug']] : null,
            $type?->slug,
            $coach,
        );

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

        $seo = $this->pageSeo('schedule', $page);

        // A filtered view is its own noindex document. Unknown values change nothing,
        // so those URLs are duplicates and keep the clean canonical.
        $variant = $this->variantUrl('schedule', [
            'location' => $location['slug'] ?? null,
            'program' => $type?->slug,
            'trainer' => $coach,
        ]);
        if ($variant !== null) {
            $seo->variant($variant);
        }

        return $this->render('public/Schedule', $seo, [
            'page' => $this->presenter->page($page, $locale),
            'days' => $days,
            'sessions' => array_map(fn (ClassSlot $slot) => $this->presenter->session($slot, $locale), $sessions),
            'filters' => [
                'location' => $location['slug'] ?? null,
                'program' => $type?->slug,
                'trainer' => $coach,
            ],
            'options' => [
                'locations' => array_map(fn ($l) => ['value' => $l['slug'], 'label' => $l['name'], 'demo' => $l['demo']], $locations),
                'programs' => array_map(fn ($t) => ['value' => $t->slug, 'label' => $t->name($locale)], $programmes->all()),
                'trainers' => array_map(fn (string $slug) => ['value' => $slug, 'label' => $coaches[$slug]], array_keys($coaches)),
            ],
            'hasDemo' => false,
        ]);
    }
}
