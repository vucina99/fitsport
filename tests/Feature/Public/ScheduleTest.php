<?php

namespace Tests\Feature\Public;

use App\Support\LocalizedRoutes;
use Carbon\CarbonImmutable;

/**
 * The weekly timetable from resources/content/timetable.php: the same classes
 * every week, shown on the current week's dates.
 */
class ScheduleTest extends PublicTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Saturday 2026-11-21 10:00 in Belgrade: the week of 16-22 November.
        $this->travelTo(CarbonImmutable::parse('2026-11-21 10:00', 'Europe/Belgrade'));
    }

    public function test_the_schedule_shows_the_fixed_classes_on_this_weeks_dates_and_stays_out_of_the_index(): void
    {
        config(['seo.allow_indexing' => true]);

        $response = $this->get(LocalizedRoutes::url('schedule', 'sr'));

        $response->assertOk();
        $this->assertSame('public/Schedule', $this->inertiaComponent($response));
        // Owner, 11.12.2026: the timetable is not indexed, its links still are followed.
        $this->assertSame('noindex', $this->robots($response));

        $props = $this->props($response);
        $this->assertSame('2026-11-16', $props['days'][0]['date']);
        $this->assertSame('2026-11-22', $props['days'][6]['date']);
        $this->assertTrue($props['days'][5]['today']);

        // Big Fashion's 13 group classes; the Centar programmes are hidden, so are their classes.
        $sessions = collect($props['sessions']);
        $this->assertCount(13, $sessions);
        $this->assertSame(['big-fashion-pancevo'], $sessions->pluck('locationSlug')->unique()->values()->all());

        $monday = $sessions->where('date', '2026-11-16')->values();
        $this->assertSame(['09:00', '19:00', '20:00'], $monday->pluck('start')->all());
        $this->assertSame(['Tae Bo', 'HIIT', 'Tae Bo'], $monday->pluck('type')->all());
        $this->assertSame('Anja Obradović', $monday[0]['trainer']);
        $this->assertSame(60, $monday[0]['minutes']);
        $this->assertFalse($monday[0]['cancelled']);
    }

    public function test_every_week_shows_the_same_classes(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-03-31 08:00', 'Europe/Belgrade'));

        $sessions = collect($this->props($this->get(LocalizedRoutes::url('schedule', 'en')))['sessions']);

        $this->assertCount(13, $sessions);
        $this->assertSame('2027-03-29', $sessions->first()['date']);
        // Summer time started on 28 March: the wall-clock times do not move.
        $this->assertSame('09:00', $sessions->first()['start']);
        $this->assertStringEndsWith('+02:00', $sessions->first()['iso']);
    }

    public function test_filters_narrow_the_classes(): void
    {
        $base = LocalizedRoutes::url('schedule', 'sr');

        $this->assertSame(['HIIT'], collect($this->props($this->get($base.'?program=hiit'))['sessions'])->pluck('type')->unique()->values()->all());
        $this->assertCount(3, $this->props($this->get($base.'?program=hiit'))['sessions']);
        $this->assertCount(4, $this->props($this->get($base.'?trainer=dragana-stanojevic'))['sessions']);
        $this->assertCount(13, $this->props($this->get($base.'?location=big-fashion-pancevo'))['sessions']);
        $this->assertSame([], $this->props($this->get($base.'?location=centar-pancevo'))['sessions']);

        $options = $this->props($this->get($base))['options'];
        $this->assertSame(['hiit', 'tae-bo', 'hatha-yoga', 'workout-yoga'], array_column($options['programs'], 'value'));
        $this->assertSame(['anja-obradovic', 'vladimir-ilic', 'dragana-stanojevic'], array_column($options['trainers'], 'value'));
        $this->assertSame(['big-fashion-pancevo', 'centar-pancevo', 'nova-misa-pancevo'], array_column($options['locations'], 'value'));
    }

    public function test_filtered_views_are_noindex_and_canonical_to_themselves(): void
    {
        config(['seo.allow_indexing' => true]);
        $base = LocalizedRoutes::url('schedule', 'sr');

        // A filtered view is not a duplicate of the clean page, so it must not point its canonical there
        // while being noindex (conflicting signals). Parameters are normalized to a fixed order.
        $cases = [
            'location=big-fashion-pancevo' => '?location=big-fashion-pancevo',
            'program=hiit' => '?program=hiit',
            'trainer=anja-obradovic' => '?trainer=anja-obradovic',
            'trainer=anja-obradovic&utm_source=x&location=big-fashion-pancevo' => '?location=big-fashion-pancevo&trainer=anja-obradovic',
        ];

        foreach ($cases as $query => $canonical) {
            $response = $this->get($base.'?'.$query);
            $response->assertOk();
            $this->assertSame('noindex, nofollow', $this->robots($response), "?{$query} must be noindex");
            $this->assertSame($base.$canonical, $this->canonical($response), "?{$query}");
            $this->assertSame([], $this->hreflangs($response));
        }
    }

    public function test_parameters_that_change_nothing_keep_the_clean_canonical(): void
    {
        config(['seo.allow_indexing' => true]);
        $base = LocalizedRoutes::url('schedule', 'sr');

        // Old week links, unknown filters and tracking parameters render the clean page: a duplicate.
        foreach (['week=2026-W48', 'location=nepostojeca', 'program=nepostojeci', 'trainer=niko', 'utm_source=newsletter'] as $query) {
            $response = $this->get($base.'?'.$query);
            $response->assertOk();
            $this->assertSame('noindex', $this->robots($response), "?{$query} must match the clean page");
            $this->assertSame($base, $this->canonical($response), "?{$query}");
        }
    }

    public function test_unknown_and_malformed_filter_values_are_ignored(): void
    {
        $response = $this->get(LocalizedRoutes::url('schedule', 'sr').'?location=nepostojeca&program[]=x&trainer=tatjana-kukric');

        $response->assertOk();
        // A hidden coach is not a filter either.
        $this->assertSame(['location' => null, 'program' => null, 'trainer' => null], $this->props($response)['filters']);
    }
}
