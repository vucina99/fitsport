<?php

namespace Tests\Feature\Public;

use App\Models\Location;
use App\Models\Trainer;
use App\Models\TrainingType;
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

    public function test_filtered_views_are_noindex_and_canonical_to_themselves(): void
    {
        config(['seo.allow_indexing' => true]);
        Location::factory()->verified()->published()->approved()->create(['slug' => 'big-fashion-pancevo']);
        TrainingType::factory()->published()->create(['slug' => 'pilates']);
        Trainer::factory()->published()->create(['slug' => 'nekog']);

        $base = LocalizedRoutes::url('schedule', 'sr');
        // A filtered view is not a duplicate of the clean page, so it must not point its canonical there
        // while being noindex (conflicting signals). Parameters are normalized to a fixed order.
        $cases = [
            'week=2026-W48' => '?week=2026-W48',
            'location=big-fashion-pancevo' => '?location=big-fashion-pancevo',
            'program=pilates' => '?program=pilates',
            'trainer=nekog' => '?trainer=nekog',
            'trainer=nekog&utm_source=x&week=2026-W48' => '?week=2026-W48&trainer=nekog',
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

        // Current week, unknown filters and tracking parameters render the clean page: a duplicate.
        foreach (['week=2026-W47', 'location=nepostojeca', 'program=nepostojeci', 'utm_source=newsletter'] as $query) {
            $response = $this->get($base.'?'.$query);
            $response->assertOk();
            $this->assertSame('index, follow, max-image-preview:large', $this->robots($response), "?{$query}");
            $this->assertSame($base, $this->canonical($response), "?{$query}");
        }
    }

    public function test_unknown_filter_values_are_ignored(): void
    {
        $response = $this->get(LocalizedRoutes::url('schedule', 'sr').'?location=nepostojeca&program=nepostojeci');

        $response->assertOk();
        $this->assertSame(['location' => null, 'program' => null, 'trainer' => null], $this->props($response)['filters']);
    }
}
