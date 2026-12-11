<?php

namespace App\Content;

use Carbon\CarbonImmutable;

/**
 * The fixed weekly timetable from resources/content/timetable.php. Every week
 * is the same, so a week is built by putting each class on its weekday.
 * A class only shows while its programme is visible; a hidden coach is left
 * off the class, the class itself stays.
 */
class Timetable
{
    public function __construct(
        private readonly ContentFiles $files,
        private readonly Clubs $clubs,
        private readonly Programmes $programmes,
    ) {}

    /**
     * Classes of the week that starts on $weekStart (any day of that week), by start time.
     *
     * @param  list<string>|null  $clubs  club slugs, null for every club
     * @return list<ClassSlot>
     */
    public function week(CarbonImmutable $weekStart, ?array $clubs = null, ?string $programme = null, ?string $coach = null): array
    {
        $monday = $weekStart->setTimezone($this->timezone())->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
        $coaches = $this->programmes->coaches();
        $programmes = [];
        foreach ($this->programmes->all() as $visible) {
            $programmes[$visible->slug] = $visible;
        }

        $slots = [];
        $id = 0;
        foreach ($this->files->get('timetable') as $slug => $rows) {
            $club = $this->clubs->find($slug);

            foreach ($rows as $row) {
                $id++;
                [$weekday, $start, $end, $type] = $row;
                $coachSlug = $row[4] ?? null;

                $match = $club !== null
                    && isset($programmes[$type])
                    && ($clubs === null || in_array($slug, $clubs, true))
                    && ($programme === null || $programme === $type)
                    && ($coach === null || $coach === $coachSlug);

                if (! $match) {
                    continue;
                }

                $date = $monday->addDays($weekday - 1);
                $slots[] = new ClassSlot(
                    id: $id,
                    club: $club,
                    programme: $programmes[$type],
                    coachSlug: isset($coaches[$coachSlug]) ? $coachSlug : null,
                    coach: $coaches[$coachSlug] ?? null,
                    startsAt: $this->at($date, $start),
                    endsAt: $this->at($date, $end),
                    note: $row[5] ?? null,
                );
            }
        }

        usort($slots, fn (ClassSlot $a, ClassSlot $b) => [$a->startsAt, $a->id] <=> [$b->startsAt, $b->id]);

        return $slots;
    }

    /**
     * The next classes from now on, across every club.
     *
     * @return list<ClassSlot>
     */
    public function upcoming(int $limit, ?CarbonImmutable $now = null): array
    {
        $now = ($now ?? CarbonImmutable::now())->setTimezone($this->timezone());
        $slots = [...$this->week($now), ...$this->week($now->addWeek())];

        return array_slice(array_values(array_filter($slots, fn (ClassSlot $slot) => $slot->startsAt->greaterThanOrEqualTo($now))), 0, $limit);
    }

    /**
     * Names of the coaches who lead each programme's classes, programme slug => names.
     *
     * @return array<string, list<string>>
     */
    public function coachesByProgramme(): array
    {
        $names = [];

        foreach ($this->week(CarbonImmutable::now()) as $slot) {
            if ($slot->coach !== null) {
                $names[$slot->programme->slug][$slot->coach] = $slot->coach;
            }
        }

        // Coaches in the order of programmes.php.
        $order = array_flip(array_values($this->programmes->coaches()));

        return array_map(function (array $coaches) use ($order) {
            $coaches = array_values($coaches);
            usort($coaches, fn (string $a, string $b) => ($order[$a] ?? 99) <=> ($order[$b] ?? 99));

            return $coaches;
        }, $names);
    }

    private function at(CarbonImmutable $date, string $time): CarbonImmutable
    {
        [$hour, $minute] = array_map('intval', explode(':', $time));

        return $date->setTime($hour, $minute);
    }

    private function timezone(): string
    {
        return (string) config('fitsport.timezone', 'Europe/Belgrade');
    }
}
