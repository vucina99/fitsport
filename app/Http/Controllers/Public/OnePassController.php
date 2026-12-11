<?php

namespace App\Http\Controllers\Public;

use App\Content\ClassSlot;
use App\Content\Clubs;
use App\Content\Timetable;
use App\Services\Pricing\OnePassOffer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Inertia\Response;

/**
 * The One Pass landing page: what it is, what it costs and what it saves,
 * with every amount taken from the main club's price list.
 */
class OnePassController extends PublicController
{
    public function __invoke(Clubs $clubs, OnePassOffer $offers, Timetable $timetable): Response
    {
        $locale = $this->locale();
        $page = $this->pageRecord('one-pass');
        $primary = $clubs->primary();
        $offer = $offers->for($primary, $locale);

        $sessions = $primary
            ? collect($timetable->week(CarbonImmutable::now(config('fitsport.timezone')), [$primary->slug]))
            : collect();

        $seo = $this->pageSeo('one-pass', $page, hasDemoContent: (bool) ($offer['demo'] ?? false));
        $seo->ogImage(asset('img/og/one-pass-og.png'));

        return $this->render('public/OnePass', $seo, [
            'page' => $this->presenter->page($page, $locale),
            'offer' => $offer,
            'classes' => $this->weeklyClasses($sessions, $locale),
            'classesLocation' => $primary?->name($locale),
        ]);
    }

    /**
     * The week's group classes folded into one line per program and start time,
     * e.g. Tae Bo at 09:00 on Monday, Wednesday, Friday and Saturday.
     *
     * @param  Collection<int, ClassSlot>  $sessions
     * @return list<array<string, mixed>>
     */
    private function weeklyClasses(Collection $sessions, string $locale): array
    {
        return $sessions
            ->groupBy(fn (ClassSlot $slot) => $slot->programme->slug)
            ->map(function (Collection $group) use ($locale) {
                $first = $group->first();

                $slots = $group
                    ->groupBy(fn (ClassSlot $slot) => $slot->startsAt->format('H:i'))
                    ->map(fn (Collection $at, string $time) => [
                        'time' => $time,
                        'days' => $at->map(fn (ClassSlot $slot) => $slot->startsAt->isoWeekday())->unique()->sort()->values()->all(),
                    ])
                    ->sortBy('time')
                    ->values()
                    ->all();

                return [
                    'sort' => $first->programme->id,
                    'type' => $first->programme->name($locale),
                    'slug' => $first->programme->slug,
                    'trainer' => $group->pluck('coach')->filter()->unique()->implode(', ') ?: null,
                    'demo' => false,
                    'included' => in_array($first->programme->slug, OnePassOffer::PROGRAMMES, true),
                    'slots' => $slots,
                ];
            })
            ->sortBy('sort')
            ->map(fn (array $row) => collect($row)->except('sort')->all())
            ->values()
            ->all();
    }
}
