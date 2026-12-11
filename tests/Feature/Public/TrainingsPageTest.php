<?php

namespace Tests\Feature\Public;

use App\Support\LocalizedRoutes;
use Carbon\CarbonImmutable;

/**
 * The trainings page names the coach of each group programme, taken from the
 * fixed Big Fashion timetable (owner, 30.11.2026).
 */
class TrainingsPageTest extends PublicTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-02 12:00', 'Europe/Belgrade'));
    }

    /** @return array<string, list<string>> */
    private function trainers(string $locale = 'sr'): array
    {
        $props = $this->props($this->get(LocalizedRoutes::url('trainings', $locale))->assertOk());

        return collect($props['types'])->pluck('trainers', 'slug')->all();
    }

    public function test_each_group_programme_shows_its_coach_in_both_locales(): void
    {
        $expected = [
            'hiit' => ['Vlada Ilić'],
            'tae-bo' => ['Anja Obradović'],
            'hatha-yoga' => ['Dragana Stanojević'],
            'workout-yoga' => ['Dragana Stanojević'],
        ];

        foreach (['sr', 'en'] as $locale) {
            $trainers = $this->trainers($locale);
            ksort($trainers);
            ksort($expected);
            $this->assertSame($expected, $trainers);
        }
    }

    public function test_a_hidden_coach_is_not_named(): void
    {
        $programmes = require resource_path('content/programmes.php');
        foreach ($programmes['trainers'] as $index => $coach) {
            if ($coach['slug'] === 'vladimir-ilic') {
                $programmes['trainers'][$index]['hidden'] = true;
            }
        }
        $this->useContent('programmes', $programmes);

        $trainers = $this->trainers();

        $this->assertSame([], $trainers['hiit']);
        $this->assertSame(['Anja Obradović'], $trainers['tae-bo']);
    }

    public function test_the_coaches_stay_listed_months_from_now(): void
    {
        // The timetable is the same every week, so nothing runs out.
        $this->travelTo(CarbonImmutable::parse('2027-06-01 12:00', 'Europe/Belgrade'));

        $this->assertSame(['Vlada Ilić'], $this->trainers()['hiit']);
    }
}
