<?php

namespace Tests\Feature\Public;

use App\Support\LocalizedRoutes;
use Carbon\CarbonImmutable;
use Illuminate\Testing\TestResponse;

/**
 * The One Pass landing page and the places that point to it, on the real site
 * content (owner price list and fixed Big Fashion timetable of 30.11.2026).
 */
class OnePassPageTest extends PublicTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-02 12:00', 'Europe/Belgrade'));
        config(['seo.allow_indexing' => true, 'seo.english_approved' => true]);
    }

    /**
     * The real price list with one change applied to every club's plans.
     *
     * @param  callable(array<string, mixed>): ?array<string, mixed>  $change  null drops the plan
     */
    private function changePrices(callable $change): void
    {
        $pricing = require resource_path('content/pricing.php');
        foreach ($pricing['plans'] as $club => $plans) {
            $pricing['plans'][$club] = array_values(array_filter(array_map($change, $plans)));
        }
        $this->useContent('pricing', $pricing);
    }

    private function onePass(string $locale = 'sr'): TestResponse
    {
        return $this->get(LocalizedRoutes::url('one-pass', $locale));
    }

    public function test_both_locales_render_the_page_with_its_own_head(): void
    {
        $sr = $this->onePass()->assertOk();
        $en = $this->onePass('en')->assertOk();

        $this->assertSame('public/OnePass', $this->inertiaComponent($sr));
        $this->assertSame('/one-pass', parse_url((string) $this->canonical($sr), PHP_URL_PATH));
        $this->assertSame('/en/one-pass', parse_url((string) $this->canonical($en), PHP_URL_PATH));
        $this->assertSame('sr-Latn-RS', $this->htmlLang($sr));
        $this->assertStringContainsString('One Pass', (string) $this->title($sr));
        $this->assertStringContainsString('3.000', (string) $this->title($sr));
        $this->assertStringContainsString('3,000', (string) $this->title($en));
        $this->assertStringNotContainsString('noindex', (string) $this->robots($sr));
        $this->assertSame([config('seo.hreflang.sr'), config('seo.hreflang.en'), 'x-default'], array_keys($this->hreflangs($sr)));
        $this->assertStringContainsString('img/og/one-pass-og.png', $sr->getContent());
        $this->assertContains('BreadcrumbList', $this->jsonLdTypes($sr));
        $this->assertFileExists(public_path('img/og/one-pass-og.png'));
        $this->assertFileExists(public_path('img/onepass/one-pass-dark.svg'));
        $this->assertFileExists(public_path('img/onepass/one-pass-light.svg'));
    }

    public function test_the_offer_is_computed_from_the_main_club_price_list(): void
    {
        $offer = $this->props($this->onePass())['offer'];

        $this->assertSame('Big Fashion', $offer['location']);
        $this->assertFalse($offer['demo']);
        $this->assertSame([12, 6], array_column($offer['plans'], 'months'));
        $this->assertSame([3000, 3600], array_column($offer['plans'], 'price'));

        // 12 x 3.000 = 36.000 instead of 12 x 5.000 = 60.000; 6 x 3.600 = 21.600 instead of 30.000.
        $this->assertSame(['36.000', '21.600'], array_column($offer['plans'], 'totalFormatted'));
        $this->assertSame(['24.000', '8.400'], array_column($offer['plans'], 'savingFormatted'));
        $this->assertSame(['2.000', '1.400'], array_column($offer['plans'], 'monthlySavingFormatted'));
        // 3.000 instead of 5.000 is 40% off; 3.600 is 28% off.
        $this->assertSame([40, 28], array_column($offer['plans'], 'savingPercent'));
        $this->assertSame(12, $offer['best']['months']);
        $this->assertSame('3.000', $offer['best']['priceFormatted']);

        $this->assertSame(5000, $offer['monthly']['price']);
        $this->assertSame(33000, $offer['annual']['price']);
        $this->assertSame('2.750', $offer['annual']['perMonthFormatted']);
        $this->assertSame(700, $offer['day']['price']);

        $this->assertSame(
            [['monthly', '60.000', null], ['one-pass', '36.000', '24.000'], ['annual', '33.000', '27.000']],
            array_map(fn (array $row) => [$row['key'], $row['formatted'], $row['savingFormatted']], $offer['yearly']),
        );

        $this->assertSame(
            ['Tae Bo', 'HIIT', 'Hatha Yoga', 'Workout Yoga', 'Hatha Yoga i Workout Yoga'],
            array_column($offer['group'], 'name'),
        );

        $en = $this->props($this->onePass('en'))['offer'];
        $this->assertSame(['36,000', '21,600'], array_column($en['plans'], 'totalFormatted'));
        $this->assertSame('One Pass, 12 months', $en['best']['name']);
    }

    public function test_the_student_plan_stays_out_of_the_regular_offer_and_has_its_own_numbers(): void
    {
        $offer = $this->props($this->onePass())['offer'];

        // The student price never becomes the "best offer" or a One Pass rate for group classes.
        $this->assertNotContains(2600, array_column($offer['plans'], 'price'));
        $this->assertSame(3000, $offer['best']['price']);
        $this->assertSame(['monthly', 'one-pass', 'annual'], array_column($offer['yearly'], 'key'));
        foreach ($offer['group'] as $plan) {
            $this->assertNotContains(2600, array_column($plan['onePassRates'], 'price'), $plan['name']);
        }

        // 12 x 2.600 = 31.200 instead of 12 x 5.000 = 60.000, and 400 a month below the regular 12 months.
        $student = $offer['student'];
        $this->assertSame('Studentski One Pass, 12 meseci', $student['name']);
        $this->assertSame([2600, 12], [$student['price'], $student['months']]);
        $this->assertSame('31.200', $student['totalFormatted']);
        $this->assertSame('28.800', $student['savingFormatted']);
        $this->assertSame(48, $student['savingPercent']);
        $this->assertSame('400', $student['belowRegularFormatted']);
        $this->assertSame(12, $student['regularMonths']);

        $en = $this->props($this->onePass('en'))['offer']['student'];
        $this->assertSame('Student One Pass, 12 months', $en['name']);
        $this->assertSame('31,200', $en['totalFormatted']);

        // Without a student plan the section simply has nothing to show.
        $this->changePrices(fn (array $plan) => $plan['category'] === 'studenti' ? null : $plan);
        $this->assertNull($this->props($this->onePass())['offer']['student']);
    }

    public function test_faq_answers_the_student_question_with_the_price_list_amount(): void
    {
        foreach (['sr' => ['Imate li studentsku članarinu?', '2.600 dinara'], 'en' => ['Do you have a student membership?', '2,600 dinars']] as $locale => [$question, $amount]) {
            $faqs = collect($this->props($this->get(LocalizedRoutes::url('faq', $locale))->assertOk())['faqs']);
            $item = $faqs->firstWhere('question', $question);

            $this->assertNotNull($item, $locale);
            $this->assertStringContainsString($amount, $item['answer'], $locale);
        }
    }

    public function test_the_week_of_group_classes_marks_what_one_pass_covers(): void
    {
        $props = $this->props($this->onePass());
        $classes = collect($props['classes'])->keyBy('slug');

        $this->assertSame('Big Fashion', $props['classesLocation']);
        $this->assertSame(['hiit', 'tae-bo', 'hatha-yoga', 'workout-yoga'], $classes->keys()->all());

        $this->assertTrue($classes['tae-bo']['included']);
        $this->assertTrue($classes['hiit']['included']);
        $this->assertFalse($classes['hatha-yoga']['included']);
        $this->assertFalse($classes['workout-yoga']['included']);

        $this->assertSame('Anja Obradović', $classes['tae-bo']['trainer']);
        $this->assertSame('Vlada Ilić', $classes['hiit']['trainer']);
        $this->assertSame('Dragana Stanojević', $classes['hatha-yoga']['trainer']);
        $this->assertSame(
            [['time' => '09:00', 'days' => [1, 3, 5, 6]], ['time' => '20:00', 'days' => [1, 3]]],
            $classes['tae-bo']['slots'],
        );
        $this->assertSame([['time' => '19:00', 'days' => [1, 3, 5]]], $classes['hiit']['slots']);
        $this->assertSame([['time' => '19:30', 'days' => [4, 7]]], $classes['hatha-yoga']['slots']);
        $this->assertSame([['time' => '19:30', 'days' => [2, 6]]], $classes['workout-yoga']['slots']);
    }

    public function test_the_timetable_is_the_same_months_from_now(): void
    {
        // The timetable is fixed in code: every week is the same, nothing has to be extended.
        $this->travelTo(CarbonImmutable::parse('2027-07-21 12:00', 'Europe/Belgrade'));

        $classes = collect($this->props($this->onePass())['classes'])->keyBy('slug');
        $this->assertSame([['time' => '19:00', 'days' => [1, 3, 5]]], $classes['hiit']['slots']);

        $sessions = collect($this->props($this->get(LocalizedRoutes::url('schedule', 'sr'))->assertOk())['sessions']);
        $this->assertCount(13, $sessions->where('locationSlug', 'big-fashion-pancevo'));
        $this->assertSame('2027-07-19', $sessions->firstWhere('typeSlug', 'tae-bo')['date']);
    }

    public function test_without_a_one_pass_plan_the_page_still_renders_without_an_offer(): void
    {
        $this->changePrices(fn (array $plan) => $plan['category'] === 'one-pass' ? null : $plan);

        $response = $this->onePass()->assertOk();
        $this->assertNull($this->props($response)['offer']);
        $this->assertNull($this->props($this->get('/')->assertOk())['onePass']);
        $this->assertSame(0, $this->props($this->get(LocalizedRoutes::url('about', 'sr'))->assertOk())['onePassSaving']);
    }

    public function test_the_about_page_shows_the_same_saving_as_the_offer(): void
    {
        foreach (['sr' => 'Svaki dan 06:00-23:00', 'en' => 'Every day 06:00-23:00'] as $locale => $hours) {
            $props = $this->props($this->get(LocalizedRoutes::url('about', $locale))->assertOk());

            $this->assertSame(40, $props['onePassSaving'], $locale);
            $this->assertSame($hours, $props['site']['sharedHours'] ?? null, $locale);
        }

        // A cheaper single month shrinks the saving, so the page never repeats a stale number.
        $this->changePrices(fn (array $plan) => $plan['price'] === 5000 && $plan['unit'] === 'month' ? ['price' => 4000] + $plan : $plan);
        $this->assertSame(25, $this->props($this->get(LocalizedRoutes::url('about', 'sr')))['onePassSaving']);
    }

    public function test_home_pricing_navigation_and_sitemap_point_to_one_pass(): void
    {
        $home = $this->props($this->get('/')->assertOk());
        $this->assertSame(3000, $home['onePass']['best']['price']);
        $this->assertSame(12, $home['onePass']['best']['months']);
        $this->assertSame('3.000', $home['prices'][0]['priceFormatted']);
        // Owner, 08.12.2026: 12 and 6 months, the student plan, the year at once, then the single
        // month; no day pass on the home card.
        $this->assertSame([3000, 3600, 2600, 33000, 5000], array_column($home['prices'], 'price'));
        $this->assertNotContains(700, array_column($home['prices'], 'price'));
        // The price card is the same at every club, so it no longer names one.
        $this->assertArrayNotHasKey('pricesLocation', $home);

        $nav = collect($home['nav'])->firstWhere('key', 'training');
        $this->assertSame('one-pass', $nav['links'][0]['key']);
        $this->assertSame('/one-pass', $nav['links'][0]['href']);

        $pricing = $this->props($this->get(LocalizedRoutes::url('pricing', 'sr'))->assertOk());
        // One Pass is the membership itself: 12 and 6 months in instalments, one month, or a year at once.
        $this->assertSame('one-pass', $pricing['groups'][0]['key']);
        $this->assertSame([12, 6, null, null], array_column($pricing['groups'][0]['plans'], 'commitmentMonths'));
        $this->assertSame(['36.000', '21.600', null, null], array_column($pricing['groups'][0]['plans'], 'commitmentTotalFormatted'));
        // Students right under One Pass, then the day pass and the group classes.
        $this->assertSame(['studenti', 'dnevni', 'grupni'], array_column(array_slice($pricing['groups'], 1), 'key'));
        $this->assertSame('Za studente', $pricing['groups'][1]['title']);
        $this->assertSame([2600], array_column($pricing['groups'][1]['plans'], 'price'));
        $this->assertSame('31.200', $pricing['groups'][1]['plans'][0]['commitmentTotalFormatted']);
        $this->assertNull($pricing['groups'][2]['plans'][0]['commitmentTotalFormatted']);

        $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString(url('/one-pass'), $sitemap);
        $this->assertStringContainsString(url('/en/one-pass'), $sitemap);
    }
}
