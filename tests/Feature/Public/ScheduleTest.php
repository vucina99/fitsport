<?php

namespace Tests\Feature\Public;

use App\Support\LocalizedRoutes;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;

class ScheduleTest extends PublicTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Saturday 2026-11-21 10:00 in Belgrade: ISO week 2026-W47.
        $this->travelTo(CarbonImmutable::parse('2026-11-21 10:00', 'Europe/Belgrade'));
        $this->createPages();
    }

    public function test_unfiltered_schedule_shows_the_current_week_and_is_indexable(): void
    {
        config(['seo.allow_indexing' => true]);

        $response = $this->get(LocalizedRoutes::url('schedule', 'sr'));

        $response->assertOk();
        $this->assertSame('public/Schedule', $this->inertiaComponent($response));
        $week = $this->props($response)['week'];
        $this->assertSame('2026-W47', $week['iso']);
        $this->assertSame('2026-11-16', $week['start']);
        $this->assertSame('2026-11-22', $week['end']);
        $this->assertTrue($week['isCurrent']);
        $this->assertCount(7, $this->props($response)['days']);
        $this->assertSame('index, follow, max-image-preview:large', $this->robots($response));
    }

    public function test_iso_week_parameter_is_accepted(): void
    {
        $response = $this->get(LocalizedRoutes::url('schedule', 'sr').'?week=2026-W48');

        $response->assertOk();
        $week = $this->props($response)['week'];
        $this->assertSame('2026-W48', $week['iso']);
        $this->assertSame('2026-11-23', $week['start']);
        $this->assertSame('2026-W47', $week['prev']);
        $this->assertSame('2026-W49', $week['next']);
        $this->assertFalse($week['isCurrent']);
    }

    public function test_week_across_the_year_boundary_is_accepted(): void
    {
        $response = $this->get(LocalizedRoutes::url('schedule', 'en').'?week=2026-W53');

        $response->assertOk();
        $week = $this->props($response)['week'];
        $this->assertSame('2026-W53', $week['iso']);
        $this->assertSame('2027-W01', $week['next']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function garbageWeeks(): iterable
    {
        yield 'text' => ['abc'];
        yield 'sql-ish' => ["2026-W48' OR 1=1"];
        yield 'week 99' => ['2026-W99'];
        yield 'far future' => ['2099-W10'];
        yield 'missing W' => ['2026-48'];
    }

    #[DataProvider('garbageWeeks')]
    public function test_garbage_week_falls_back_to_the_current_week(string $week): void
    {
        $response = $this->get(LocalizedRoutes::url('schedule', 'sr').'?week='.urlencode($week));

        $response->assertOk();
        $this->assertSame('2026-W47', $this->props($response)['week']['iso']);
    }

    public function test_array_week_parameter_does_not_crash(): void
    {
        $this->get(LocalizedRoutes::url('schedule', 'sr').'?week[]=2026-W48')->assertOk();
    }

    public function test_filtered_views_are_noindex_with_clean_canonical(): void
    {
        config(['seo.allow_indexing' => true]);

        foreach (['week=2026-W48', 'location=big-fashion-pancevo', 'program=pilates', 'trainer=nekog'] as $query) {
            $response = $this->get(LocalizedRoutes::url('schedule', 'sr').'?'.$query);
            $response->assertOk();
            $this->assertSame('noindex, nofollow', $this->robots($response), "?{$query} must be noindex");
            $this->assertSame(LocalizedRoutes::url('schedule', 'sr'), $this->canonical($response));
            $this->assertSame([], $this->hreflangs($response));
        }
    }

    public function test_unknown_filter_values_are_ignored(): void
    {
        $response = $this->get(LocalizedRoutes::url('schedule', 'sr').'?location=nepostojeca&program=nepostojeci');

        $response->assertOk();
        $this->assertSame(['location' => null, 'program' => null, 'trainer' => null], $this->props($response)['filters']);
    }
}
