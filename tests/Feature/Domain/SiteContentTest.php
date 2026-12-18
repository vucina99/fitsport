<?php

namespace Tests\Feature\Domain;

use App\Content\ClassSlot;
use App\Content\Club;
use App\Content\Clubs;
use App\Content\Gallery;
use App\Content\Pages;
use App\Content\PriceList;
use App\Content\PricePlan;
use App\Content\Programmes;
use App\Content\SiteSettings;
use App\Content\Timetable;
use App\Models\NewsPost;
use App\Models\User;
use App\Support\LocalizedRoutes;
use Carbon\CarbonImmutable;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * The site's content in resources/content: the facts the owner gave, the
 * rules for what may be public, and the copy style. This is the source of
 * truth for every public page; there is no database copy of it.
 */
class SiteContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['fitsport.show_demo_content' => false]);
    }

    private function club(string $slug): Club
    {
        $club = app(Clubs::class)->find($slug);
        $this->assertNotNull($club, $slug);

        return $club;
    }

    /**
     * @return list<array{0: string, 1: string, 2: int, 3: string, 4: ?int}>
     */
    private function prices(string $slug): array
    {
        return array_map(
            fn (PricePlan $plan) => [$plan->categorySlug(), $plan->name('sr'), $plan->price, $plan->unit->value, $plan->commitmentMonths],
            app(PriceList::class)->forClub($this->club($slug)),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function file(string $name): array
    {
        return require resource_path("content/{$name}.php");
    }

    public function test_the_three_clubs_in_order_with_stable_ids(): void
    {
        $clubs = app(Clubs::class)->all();

        // Contact messages and complaints store these ids, so they never change. The order on the
        // site is Big Fashion, Centar, Misa (owner, 11.12.2026).
        $this->assertSame(
            [[1, 'big-fashion-pancevo', 'orange'], [3, 'centar-pancevo', 'ink'], [2, 'nova-misa-pancevo', 'teal']],
            array_map(fn (Club $club) => [$club->id, $club->slug, $club->accent], $clubs),
        );
        $this->assertSame('big-fashion-pancevo', app(Clubs::class)->primary()?->slug);
        $this->assertSame(['big-fashion-pancevo', 'centar-pancevo'], array_values(array_map(
            fn (Club $club) => $club->slug,
            array_filter($clubs, fn (Club $club) => $club->isIndexable()),
        )));
    }

    public function test_big_fashion_is_sourced_verified_and_has_no_coordinates(): void
    {
        $bf = $this->club('big-fashion-pancevo');
        $row = $this->file('clubs')[0];

        $this->assertTrue($bf->verified);
        $this->assertTrue($bf->isIndexable());
        $this->assertStringContainsString('Miloša Obrenovića 12, lokal 23', (string) $bf->addressLine);
        $this->assertSame('26000', $bf->postalCode);
        $this->assertSame('+381 13 332 303', $bf->phone);
        $this->assertSame('kontakt@fitsport.co.rs', $bf->email);
        $this->assertNull($row['latitude'] ?? null);
        $this->assertNull($bf->mapUrl);
        $this->assertStringContainsString('Vlasnik treba da potvrdi', $row['note']);
        $this->assertSame(array_fill(1, 7, ['06:00', '23:00']), $bf->hours);
    }

    public function test_big_fashion_prices_match_the_owner_price_list(): void
    {
        $this->assertSame([
            ['one-pass', 'One Pass, 12 meseci', 3000, 'month', 12],
            ['one-pass', 'One Pass, 6 meseci', 3600, 'month', 6],
            ['one-pass', 'One Pass, 1 mesec', 5000, 'month', null],
            ['one-pass', 'One Pass, godišnja uplata u celosti', 33000, 'year', null],
            ['dnevni', 'Dnevni trening', 700, 'day', null],
            ['studenti', 'Studentski One Pass, 12 meseci', 2600, 'month', 12],
            ['grupni', 'Tae Bo', 4000, 'month', null],
            ['grupni', 'HIIT', 4000, 'month', null],
            ['grupni', 'Hatha Yoga', 4000, 'month', null],
            ['grupni', 'Workout Yoga', 4000, 'month', null],
            ['grupni', 'Hatha Yoga i Workout Yoga', 5500, 'month', null],
        ], $this->prices('big-fashion-pancevo'));

        $plans = app(PriceList::class)->forClub($this->club('big-fashion-pancevo'));
        foreach ($plans as $plan) {
            $this->assertFalse($plan->demo);
            $this->assertNotEmpty($plan->text('name', 'en'));
        }
        // Every price came from the owner (30.11.2026; the student price on 08.12.2026), and the file says so.
        foreach ($this->file('pricing')['plans']['big-fashion-pancevo'] as $row) {
            $this->assertStringContainsString($row['category'] === 'studenti' ? '08.12.2026' : '30.11.2026', $row['note']);
        }
        $this->assertSame([true, false], [$plans[0]->featured, $plans[1]->featured]);
        $this->assertCount(1, array_filter($plans, fn (PricePlan $plan) => $plan->featured));

        // One Pass covers one programme of your choice; yoga is never part of it.
        foreach (array_slice($plans, 0, 2) as $plan) {
            $this->assertStringContainsString('teretana, Tae Bo ili HIIT', (string) $plan->text('description', 'sr'));
            // Owner wording, 04.12.2026; the yoga plans themselves say yoga is not part of One Pass.
            $this->assertSame("Obaveza na {$plan->commitmentMonths} mesečnih uplata. Važi u sve tri teretane i za određene grupne treninge.", $plan->text('conditions', 'sr'));
            $this->assertStringContainsString('all three gyms', (string) $plan->text('conditions', 'en'));
            // No "dvanaest/šest meseci zaredom" in the price list (owner, 02.12.2026).
            $this->assertStringNotContainsString('zaredom', (string) $plan->text('description', 'sr'));
            // The instalments are taken through the GoFitness app, named every time (owner, 03.12.2026).
            $this->assertStringContainsString('aplikacije GoFitness', (string) $plan->text('description', 'sr'));
            $this->assertStringContainsString('GoFitness app', (string) $plan->text('description', 'en'));
        }

        // One Pass is the membership itself: a month, 6 or 12 months, or 12 months paid at once
        // (owner, 03.12.2026). The single month is the gym only; Tae Bo and HIIT by the month are
        // paid as group classes. The full year paid at once still covers one programme of your
        // choice (owner, 02.12.2026).
        $byName = [];
        foreach ($plans as $plan) {
            $byName[$plan->name('sr')] = $plan;
        }
        $this->assertStringNotContainsString('Tae Bo ili HIIT', (string) $byName['One Pass, 1 mesec']->text('description', 'sr'));
        $this->assertStringContainsString('teretana, Tae Bo ili HIIT', (string) $byName['One Pass, godišnja uplata u celosti']->text('description', 'sr'));
        foreach (['One Pass, 1 mesec', 'One Pass, godišnja uplata u celosti'] as $name) {
            $this->assertStringContainsString('Važi u sve tri teretane', (string) $byName[$name]->text('conditions', 'sr'));
        }
        // Each group class says what it is, in the words of its programme card on the home page (owner, 04.12.2026).
        $summaries = collect($this->file('programmes')['types'])->keyBy('slug');
        foreach (['Tae Bo' => 'tae-bo', 'HIIT' => 'hiit', 'Hatha Yoga' => 'hatha-yoga', 'Workout Yoga' => 'workout-yoga'] as $name => $slug) {
            foreach (['sr', 'en'] as $locale) {
                $this->assertSame($summaries[$slug]['summary'][$locale], $byName[$name]->text('description', $locale), $name);
            }
        }
        foreach (['Tae Bo', 'HIIT'] as $name) {
            // One Pass covers Tae Bo and HIIT, so the list shows their One Pass rates next to the price.
            $this->assertTrue($byName[$name]->withOnePass, $name);
        }
        // The One Pass group carries its badge and no subtitle (owner, 04.12.2026).
        $this->assertNull($plans[0]->category['description']);

        // Students: the 12 month One Pass for 2.600 a month (owner, 08.12.2026), the same programme
        // choice and the same GoFitness instalments, under its own heading.
        $student = $byName['Studentski One Pass, 12 meseci'];
        $this->assertSame('studenti', $student->categorySlug());
        $this->assertSame([2600, 12], [$student->price, $student->commitmentMonths]);
        $this->assertFalse($student->featured);
        $this->assertStringContainsString('teretana, Tae Bo ili HIIT', (string) $student->text('description', 'sr'));
        $this->assertStringContainsString('aplikacije GoFitness', (string) $student->text('description', 'sr'));
        $this->assertStringContainsString('Važi u sve tri teretane', (string) $student->text('conditions', 'sr'));
        $this->assertSame('Student One Pass, 12 months', $student->name('en'));
        // Only the heading and a "Pročitaj više" link, no subtitle (owner, 08.12.2026).
        $this->assertNull($student->category['description']);
    }

    public function test_every_club_has_the_same_memberships_and_says_where_group_classes_run(): void
    {
        config(['fitsport.show_demo_content' => true]);
        $memberships = fn (string $slug) => array_values(array_filter($this->prices($slug), fn (array $plan) => $plan[0] !== 'grupni'));

        $expected = $memberships('big-fashion-pancevo');
        $this->assertCount(6, $expected);
        foreach (['nova-misa-pancevo', 'centar-pancevo'] as $slug) {
            $this->assertSame($expected, $memberships($slug), $slug);
            // Group classes only run at Big Fashion, so only its list prices them (owner, 04.12.2026).
            $this->assertSame([], array_filter($this->prices($slug), fn (array $plan) => $plan[0] === 'grupni'), $slug);
        }
        $this->assertCount(5, array_filter($this->prices('big-fashion-pancevo'), fn (array $plan) => $plan[0] === 'grupni'));

        // Instead, the group heading on Misa and Centar carries a note saying why it is empty.
        $notes = fn (string $slug) => app(PriceList::class)->groupNotes($this->club($slug));
        $this->assertSame(['dnevni'], array_keys($notes('big-fashion-pancevo')));
        $this->assertSame(['dnevni', 'grupni'], array_keys($notes('nova-misa-pancevo')));
        $this->assertSame('grupni', $notes('centar-pancevo')['grupni']['category']['slug']);
        $this->assertSame('U teretani Misa nema grupnih treninga. Grupni treninzi održavaju se u teretanama Big Fashion i Centar.', $notes('nova-misa-pancevo')['grupni']['note']['sr']);
        $this->assertSame('Grupni treninzi u teretani Centar stižu uskoro.', $notes('centar-pancevo')['grupni']['note']['sr']);
        foreach (['nova-misa-pancevo', 'centar-pancevo'] as $slug) {
            $this->assertNotEmpty($notes($slug)['grupni']['note']['en']);
        }

        // FitPass, under "Bez članarine": accepted at Centar only (owner, 04.12.2026).
        $this->assertSame('FitPass kartica važi u teretani Centar.', $notes('centar-pancevo')['dnevni']['note']['sr']);
        $this->assertSame('fitpass', $notes('centar-pancevo')['dnevni']['note']['kind']);
        $this->assertSame('FitPass kartica ne važi u teretani Big Fashion.', $notes('big-fashion-pancevo')['dnevni']['note']['sr']);
        $this->assertSame('FitPass kartica ne važi u teretani Misa.', $notes('nova-misa-pancevo')['dnevni']['note']['sr']);
        foreach (['big-fashion-pancevo', 'nova-misa-pancevo'] as $slug) {
            $this->assertSame('fitpass-no', $notes($slug)['dnevni']['note']['kind'], $slug);
        }

        // Misa is not verified yet, but the owner confirmed its prices, so they and the notes show.
        config(['fitsport.show_demo_content' => false]);
        $this->assertSame(['dnevni', 'grupni'], array_keys($notes('nova-misa-pancevo')));
    }

    public function test_misa_prices_are_confirmed_though_the_club_is_not_verified(): void
    {
        // Owner, 04.12.2026: the same prices as Big Fashion, so they are real, not sample prices.
        $this->assertFalse($this->club('nova-misa-pancevo')->verified);
        $plans = app(PriceList::class)->forClub($this->club('nova-misa-pancevo'));
        $this->assertCount(6, $plans);
        $this->assertTrue(collect($plans)->every(fn (PricePlan $plan) => ! $plan->demo));
        $this->assertSame(['nova-misa-pancevo'], $this->file('pricing')['confirmed']);
    }

    public function test_centar_is_verified_from_the_octagon_site_with_exact_contact_data_and_map(): void
    {
        $centar = $this->club('centar-pancevo');
        $row = (array) collect($this->file('clubs'))->firstWhere('slug', 'centar-pancevo');

        $this->assertTrue($centar->verified);
        $this->assertTrue($centar->isIndexable());
        $this->assertSame('Centar', $centar->name('sr'));
        $this->assertSame('Zmaj Jove Jovanovića 2', $centar->addressLine);
        $this->assertSame('Pančevo', $centar->city);
        $this->assertSame('26000', $centar->postalCode);
        $this->assertSame('+381 64 58 08 173', $centar->phone);
        // The general Fit Sport address replaces the old Octagon mailbox (owner, 02.12.2026).
        $this->assertSame('kontakt@fitsport.co.rs', $centar->email);
        $this->assertSame('44.8715701', $row['latitude']);
        $this->assertSame('20.6423074', $row['longitude']);
        $this->assertStringStartsWith('https://www.google.com/maps/place/', (string) $centar->mapUrl);
        $this->assertStringContainsString('!3d44.8715701!4d20.6423074', (string) $centar->mapUrl);

        // The note names the source, the owner confirmation and the hours discrepancy.
        foreach (['octagonpancevo.rs', '22.11.2026', '06:00-23:00', '06:00-23:30'] as $needle) {
            $this->assertStringContainsString($needle, $row['note']);
        }
        $this->assertSame(array_fill(1, 7, ['06:00', '23:00']), $centar->hours);

        // Tagline from the owner (04.12.2026); the former Octagon name stays in the intro.
        $this->assertSame('Teretana u centru Pančeva sa salom za borilačke sportove na 2.000 m².', $centar->text('tagline', 'sr'));
        $this->assertSame('A gym in central Pančevo with a combat sports hall, across 2,000 m².', $centar->text('tagline', 'en'));
        foreach (['sr', 'en'] as $locale) {
            $this->assertStringContainsString('Octagon', (string) $centar->text('intro', $locale));
            $this->assertCount(4, $centar->list('highlights', $locale));
            $this->assertNotEmpty($centar->list('amenities', $locale));
            $this->assertStringNotContainsStringIgnoringCase('najveći', (string) $centar->text('story', $locale));
            $this->assertStringNotContainsStringIgnoringCase('largest', (string) $centar->text('story', $locale));
        }
    }

    public function test_centar_shows_only_the_network_price_list_for_now(): void
    {
        $this->assertSame([
            ['one-pass', 'One Pass, 12 meseci', 3000, 'month', 12],
            ['one-pass', 'One Pass, 6 meseci', 3600, 'month', 6],
            ['one-pass', 'One Pass, 1 mesec', 5000, 'month', null],
            ['one-pass', 'One Pass, godišnja uplata u celosti', 33000, 'year', null],
            ['dnevni', 'Dnevni trening', 700, 'day', null],
            ['studenti', 'Studentski One Pass, 12 meseci', 2600, 'month', 12],
        ], $this->prices('centar-pancevo'));
    }

    public function test_misa_carries_only_the_facts_the_owner_gave(): void
    {
        $misa = $this->club('nova-misa-pancevo');

        $this->assertSame('Novoseljanski put 37A', $misa->addressLine);
        $this->assertSame('Pančevo', $misa->city);
        // Sizes from the owner (10.12.2026): Misa 1.200 m², Centar 2.000 m², Big Fashion 1.000 m².
        $this->assertStringContainsString('1.200 m²', (string) $misa->text('intro', 'sr'));
        $this->assertStringContainsString('1.000 m²', (string) $this->club('big-fashion-pancevo')->text('intro', 'sr'));
        $this->assertStringContainsString('2.000 m²', (string) $this->club('centar-pancevo')->text('intro', 'sr'));
        // The old sizes are gone everywhere (1.100 m² for Misa, "oko 2.000" for Centar).
        foreach (['clubs', 'pages', 'faq'] as $file) {
            $copy = (string) json_encode($this->file($file), JSON_UNESCAPED_UNICODE);
            $this->assertDoesNotMatchRegularExpression('/1[.,]100|oko 2\.000|about 2,000/u', $copy, $file);
        }
        // The owner calls the club just Misa (01.12.2026); the address keeps its old slug.
        $this->assertSame(['Misa', 'Misa'], [$misa->name('sr'), $misa->name('en')]);

        // Not verified yet: public but noindex, and nothing guessed.
        $this->assertFalse($misa->verified);
        $this->assertFalse($misa->isIndexable());
        $this->assertNull($misa->phone);
        $this->assertNull($misa->email);
        $this->assertNull($misa->mapUrl);
        $this->assertNotEmpty(collect($this->file('clubs'))->firstWhere('slug', 'nova-misa-pancevo')['note']);
        // Hours were confirmed by the owner: every club is open daily 06:00-23:00.
        $this->assertSame(array_fill(1, 7, ['06:00', '23:00']), $misa->hours);

        // Opening soon (owner, 11.12.2026): the brands, 100+ machines, the three areas and the
        // recovery equipment; same prices, no group classes, no FitPass, free parking. The copy
        // reads as if the gym is open: only the badge and the phone row say "uskoro".
        $this->assertTrue($misa->openingSoon);
        $this->assertFalse($this->club('big-fashion-pancevo')->openingSoon);
        $this->assertFalse($this->club('centar-pancevo')->openingSoon);
        $intro = (string) $misa->text('intro', 'sr');
        $misaCopy = array_diff_key((array) collect($this->file('clubs'))->firstWhere('slug', 'nova-misa-pancevo'), array_flip(['note', 'opening_soon']));
        // No group classes at Misa, so its page has no timetable.
        $this->assertFalse($misa->hasSchedule);
        $this->assertTrue($this->club('centar-pancevo')->hasSchedule);
        $this->assertDoesNotMatchRegularExpression('/uskoro|soon/iu', (string) json_encode($misaCopy, JSON_UNESCAPED_UNICODE));
        foreach (['Nautilus', 'Core Health & Fitness', 'Star Trac', 'Exigo', 'više od 100 sprava'] as $fact) {
            $this->assertStringContainsString($fact, $intro);
        }
        $story = (string) $misa->text('story', 'sr');
        foreach (['masažne fotelje', 'kriokomora', 'Normatec čizme', 'besplatan parking', 'ne održavaju se grupni treninzi', 'ne važi FitPass kartica'] as $fact) {
            $this->assertStringContainsString($fact, $story);
        }
        $this->assertNull(app(Gallery::class)->hero('nova-misa-pancevo'));
    }

    public function test_clubs_have_distinct_positioning(): void
    {
        $misa = $this->club('nova-misa-pancevo');
        $centar = $this->club('centar-pancevo');

        $this->assertNotSame($misa->text('intro', 'sr'), $centar->text('intro', 'sr'));
        foreach (['sr', 'en'] as $locale) {
            $this->assertNotSame($misa->text('seo_title', $locale), $centar->text('seo_title', $locale));
        }
    }

    public function test_faq_answers_say_teretana_and_fitpass_only_at_centar(): void
    {
        $faqs = app(Pages::class)->faqs();
        $this->assertGreaterThanOrEqual(25, count($faqs));

        // Owner, 02.12.2026: answers always say "teretana", never "klub". FitPass is accepted at Centar only (owner, 04.12.2026).
        foreach ($faqs as $faq) {
            $this->assertDoesNotMatchRegularExpression('/klub/iu', $faq['question']['sr'].' '.$faq['answer']['sr'], $faq['question']['sr']);
            $this->assertDoesNotMatchRegularExpression('/clubs?/i', $faq['answer']['en'], $faq['question']['en']);
            $this->assertNotEmpty($faq['category']);
        }

        $answer = fn (string $question) => collect($faqs)->firstWhere('question.sr', $question)['answer']['sr'] ?? null;
        $this->assertStringStartsWith('FitPass kartica važi samo u teretani Fit Sport Centar. U teretanama Big Fashion i Misa ne važi.', (string) $answer('Da li primate FitPass karticu?'));
        // Group classes at Centar are not running yet (owner, 04.12.2026).
        $this->assertStringContainsString('Uskoro ćeš u teretani Fit Sport Centar', (string) $answer('Gde se održavaju grupni treninzi?'));
        $parking = (string) $answer('Da li teretane imaju parking?');
        $this->assertStringContainsString('Big Fashion i Misa imaju besplatan parking', $parking);
        $this->assertStringContainsString('Fit Sport Centar parking je u zoni i plaća se', $parking);

        // One Pass in practice (owner, 10.12.2026): the contract with the card linked to GoFitness,
        // entry through the QR gate and the freezing rules are published answers.
        $this->assertStringContainsString('potpisuješ ugovor sa teretanom', (string) $answer('Kako funkcioniše Fit Sport One Pass?'));
        $this->assertStringContainsString('pametnoj kapiji', (string) $answer('Kako funkcioniše Fit Sport One Pass?'));
        $this->assertStringContainsString('skeniraš ga na kapiji', (string) $answer('Kako ulazim u teretanu?'));
        $freeze = (string) $answer('Mogu li da zamrznem članarinu?');
        $this->assertStringContainsString('na 12 meseci članarinu možeš da zamrzneš do mesec dana', $freeze);
        $this->assertStringContainsString('na 6 meseci do dve nedelje', $freeze);
        $this->assertStringContainsString('preko aplikacije GoFitness', $freeze);
        $this->assertStringNotContainsString('recepciji', $freeze);
        // Early cancellation (owner, 11.12.2026): used months are recharged at the standard price.
        $cancel = (string) $answer('Šta ako želim da raskinem ugovor pre isteka?');
        $this->assertStringContainsString('standardnoj mesečnoj članarini od 5.000 dinara', $cancel);
        $this->assertStringContainsString('doplaćuješ još 2.000 dinara za svaki od ta četiri meseca', $cancel);
        $this->assertStringStartsWith('Najmanje 7 dana.', (string) $answer('Koliko najkraće može da traje zamrzavanje?'));
        $this->assertStringContainsString('Ugovor se produžava', (string) $answer('Šta se dešava sa ugovorom kada zamrznem članarinu?'));
        $this->assertSame('Teretana Big Fashion ima 1.000 m², Fit Sport Centar 2.000 m², a teretana na Misi 1.200 m².', $answer('Koliko su velike vaše teretane?'));

        // Questions waiting for the owner stay hidden, each with a note saying what to confirm.
        $hidden = array_filter($this->file('faq'), fn (array $row) => $row['hidden'] ?? false);
        $this->assertNotEmpty($hidden);
        foreach ($hidden as $row) {
            $this->assertNotEmpty($row['note'] ?? null, $row['question']['sr']);
            $this->assertNull(collect($faqs)->firstWhere('question.sr', $row['question']['sr']));
        }
    }

    public function test_no_copy_still_says_nova_misa(): void
    {
        foreach (['pages', 'clubs', 'faq', 'gallery', 'pricing', 'programmes'] as $file) {
            $copy = (string) json_encode($this->file($file), JSON_UNESCAPED_UNICODE);
            $this->assertStringNotContainsString('Nova Misa', $copy, $file);
            $this->assertStringNotContainsString('Novoj Misi', $copy, $file);
        }
    }

    public function test_big_fashion_timetable_is_the_owner_list(): void
    {
        $week = array_map(
            fn (ClassSlot $slot) => $slot->programme->slug.' '.$slot->startsAt->format('N H:i').'-'.$slot->endsAt->format('H:i').' '.$slot->coach,
            app(Timetable::class)->week(CarbonImmutable::parse('2026-12-02', 'Europe/Belgrade'), ['big-fashion-pancevo']),
        );
        sort($week);

        $this->assertSame([
            'hatha-yoga 4 19:30-20:30 Dragana Stanojević', 'hatha-yoga 7 19:30-20:30 Dragana Stanojević',
            'hiit 1 19:00-20:00 Vlada Ilić', 'hiit 3 19:00-20:00 Vlada Ilić', 'hiit 5 19:00-20:00 Vlada Ilić',
            'tae-bo 1 09:00-10:00 Anja Obradović', 'tae-bo 1 20:00-21:00 Anja Obradović',
            'tae-bo 3 09:00-10:00 Anja Obradović', 'tae-bo 3 20:00-21:00 Anja Obradović',
            'tae-bo 5 09:00-10:00 Anja Obradović', 'tae-bo 6 09:00-10:00 Anja Obradović',
            'workout-yoga 2 19:30-20:30 Dragana Stanojević', 'workout-yoga 6 19:30-20:30 Dragana Stanojević',
        ], $week);
    }

    public function test_centar_timetable_is_kept_from_the_source_but_hidden_with_its_programmes(): void
    {
        $rows = array_map(
            fn (array $row) => $row[3].' '.$row[0].' '.$row[1].'-'.$row[2],
            $this->file('timetable')['centar-pancevo'],
        );
        sort($rows);

        $this->assertSame([
            'boot-camp 1 18:50-19:50', 'boot-camp 3 18:50-19:50', 'boot-camp 5 18:50-19:50',
            'box 2 16:45-17:45', 'box 3 16:45-17:45', 'box 5 16:45-17:45',
            'cardio-kick-box 1 20:00-21:00', 'cardio-kick-box 1 21:00-22:00',
            'cardio-kick-box 3 20:00-21:00', 'cardio-kick-box 3 21:00-22:00',
            'cardio-kick-box 5 20:00-21:00', 'cardio-kick-box 5 21:00-22:00',
            'kick-box 2 20:00-20:50', 'kick-box 4 20:00-20:50', 'kick-box 6 16:00-16:50', 'kick-box 7 14:00-14:50',
            'mma 2 18:30-19:30', 'mma 3 17:00-18:00', 'mma 4 18:30-19:30', 'mma 6 11:00-12:00', 'mma 7 11:00-12:00',
            'total-body-workout 2 17:30-18:30', 'total-body-workout 4 17:45-18:45', 'total-body-workout 6 19:30-20:30',
        ], $rows);

        // Owner, 30.11.2026: the Centar programmes are hidden for now, so their classes are too.
        $this->assertSame([], app(Timetable::class)->week(CarbonImmutable::now(), ['centar-pancevo']));

        $notes = [];
        foreach ($this->file('timetable')['centar-pancevo'] as $row) {
            if (isset($row[5])) {
                $notes[] = $row[3].' '.$row[0].' '.$row[1].': '.$row[5]['sr'].' / '.$row[5]['en'];
            }
        }
        $this->assertSame([
            'kick-box 7 14:00: Sparing za takmičare / Sparring for competitors',
            'mma 7 11:00: Open mat, u dogovoru sa grupom / Open mat, arranged with the group',
        ], $notes);
    }

    public function test_every_class_points_at_a_known_club_programme_and_coach(): void
    {
        $programmes = array_column($this->file('programmes')['types'], null, 'slug');
        $coaches = array_column($this->file('programmes')['trainers'], null, 'slug');

        foreach ($this->file('timetable') as $club => $rows) {
            $this->assertNotNull(app(Clubs::class)->find($club), $club);
            foreach ($rows as $row) {
                $this->assertArrayHasKey($row[3], $programmes, "{$club}: unknown programme {$row[3]}");
                $this->assertTrue($row[4] === null || isset($coaches[$row[4]]), "{$club}: unknown coach {$row[4]}");
                $this->assertMatchesRegularExpression('/^[1-7]$/', (string) $row[0]);
                $this->assertLessThan($row[2], $row[1], "{$club} {$row[3]}: a class ends after it starts");
            }
        }
    }

    public function test_owner_named_coaches_are_shown_and_the_rest_stay_hidden(): void
    {
        $this->assertSame(
            ['anja-obradovic' => 'Anja Obradović', 'vladimir-ilic' => 'Vlada Ilić', 'dragana-stanojevic' => 'Dragana Stanojević'],
            app(Programmes::class)->coaches(),
        );

        $coaches = array_column($this->file('programmes')['trainers'], null, 'slug');
        foreach (['anja-obradovic', 'vladimir-ilic', 'dragana-stanojevic'] as $slug) {
            $this->assertStringContainsString('30.11.2026', $coaches[$slug]['note']);
        }
        $this->assertTrue($coaches['tatjana-kukric']['hidden']);

        // The Centar coaches keep their bios from the Octagon site, hidden while their programmes are off.
        foreach (['ognjen-dragojerac' => 'Ognjen Dragojerac', 'biljana-regoje' => 'Biljana Regoje', 'ivan-tanasic' => 'Ivan Tanasić'] as $slug => $name) {
            $this->assertSame($name, $coaches[$slug]['name']);
            $this->assertTrue($coaches[$slug]['hidden']);
            $this->assertStringContainsString('octagonpancevo.rs', $coaches[$slug]['note']);
            $this->assertNotEmpty($coaches[$slug]['bio']['sr']);
            $this->assertNotEmpty($coaches[$slug]['bio']['en']);
        }
        $ivan = $coaches['ivan-tanasic']['bio']['sr'];
        $this->assertStringContainsString('27 godina', $ivan);
        $this->assertStringContainsString('Kerber', $ivan);
        // His age is deliberately left out.
        $this->assertStringNotContainsString('33', $ivan);
        $this->assertStringContainsString('Cardio Kick Box', $coaches['biljana-regoje']['bio']['sr']);
        $this->assertStringNotContainsStringIgnoringCase('demo', (string) json_encode($coaches));
    }

    public function test_only_the_four_owner_programmes_are_shown(): void
    {
        // Owner, 30.11.2026: only these programmes are on the site for now.
        $this->assertSame(
            ['hiit', 'tae-bo', 'hatha-yoga', 'workout-yoga'],
            array_map(fn ($programme) => $programme->slug, app(Programmes::class)->all()),
        );

        $types = array_column($this->file('programmes')['types'], null, 'slug');
        foreach (['teretana', 'personalni-trening', 'zumba', 'pilates', 'yoga', 'plivaci', 'funkcionalni-trening', 'kick-box', 'mma'] as $slug) {
            $this->assertTrue($types[$slug]['hidden'] ?? false, $slug);
        }
        $this->assertStringContainsString('Šta je ovaj program', $types['plivaci']['note']);
        // The demo programmes of the old preview are gone.
        $this->assertArrayNotHasKey('mobilnost', $types);
        $this->assertArrayNotHasKey('kondicioni-trening', $types);

        $expected = [
            'kick-box' => [3, 50], 'cardio-kick-box' => [3, 60], 'box' => [3, 60],
            'mma' => [3, 60], 'total-body-workout' => [2, 60], 'boot-camp' => [3, 60],
        ];
        foreach ($expected as $slug => [$intensity, $minutes]) {
            $this->assertSame([$intensity, $minutes], [$types[$slug]['intensity'], $types[$slug]['duration_minutes']], $slug);
            $this->assertStringContainsString('30.11.2026', $types[$slug]['note'], $slug);
            foreach (['sr', 'en'] as $locale) {
                $this->assertNotEmpty($types[$slug]['summary'][$locale], "{$slug} {$locale}");
                $this->assertNotEmpty($types[$slug]['description'][$locale], "{$slug} {$locale}");
            }
        }
    }

    public function test_every_page_has_copy_with_unique_seo_and_approved_legal_texts(): void
    {
        $pages = $this->file('pages');
        $this->assertEqualsCanonicalizing(LocalizedRoutes::STATIC_PAGE_KEYS, array_keys($pages));

        foreach (['sr', 'en'] as $locale) {
            $titles = array_filter(array_map(fn (array $page) => $page['seo_title'][$locale] ?? null, $pages));
            $descriptions = array_filter(array_map(fn (array $page) => $page['seo_description'][$locale] ?? null, $pages));
            $this->assertCount(count($pages), array_unique($titles), "Duplicate or empty SEO titles ({$locale})");
            $this->assertCount(count($pages), array_unique($descriptions), "Duplicate or empty SEO descriptions ({$locale})");
        }

        // Owner approved the legal texts for publication (2026-11-22).
        foreach (['privacy', 'cookies'] as $key) {
            $page = app(Pages::class)->find($key);
            $this->assertFalse($page->legalDraft);
            // Approved, but kept out of Google by the owner's choice (11.12.2026).
            $this->assertFalse($page->isIndexable());
            foreach (['sr', 'en'] as $locale) {
                $body = (string) $page->text('body', $locale);
                $this->assertStringNotContainsString('Nacrt', $body);
                $this->assertStringNotContainsString('Draft', $body);
                foreach (['Google Analytics', 'Meta Pixel', 'kontakt@fitsport.co.rs', 'fs_consent'] as $needle) {
                    if ($key === 'privacy' && $needle === 'fs_consent') {
                        continue;
                    }
                    $this->assertStringContainsString($needle, $body, "{$key} {$locale}");
                }
            }
        }

        $privacy = (string) app(Pages::class)->find('privacy')->text('body', 'sr');
        foreach (['Miloša Obrenovića 12', '24 meseca', '36 meseci', 'Povereniku', 'opozoveš pristanak'] as $needle) {
            $this->assertStringContainsString($needle, $privacy);
        }
        $this->assertArrayNotHasKey('terms', $pages);
    }

    public function test_partners_site_settings_and_redirects(): void
    {
        // Order and logos from the owner (09.12.2026): Pansport and GoFitness, then the equipment collage.
        $partners = app(Pages::class)->partners();
        $this->assertSame(['Pansport', 'GoFitness', 'Technogym', 'Nautilus', 'Star Trac', 'Core Health & Fitness', 'Exigo'], array_column($partners, 'name'));
        foreach ($partners as $partner) {
            $this->assertFileExists(public_path((string) $partner['logo']));
            if ($partner['group'] === 'featured') {
                $this->assertNotEmpty($partner['description']['sr'] ?? null);
                $this->assertNotEmpty($partner['description']['en'] ?? null);
            }
        }

        $settings = app(SiteSettings::class);
        $this->assertSame('Fit Sport', $settings->name());
        $this->assertSame('+381 13 332 303', $settings->phone());
        $this->assertSame('kontakt@fitsport.co.rs', $settings->email());
        $this->assertSame([
            'instagram' => 'https://www.instagram.com/fitsport.pancevo/',
            'facebook' => 'https://www.facebook.com/profile.php?id=61597229099462',
            'tiktok' => 'https://www.tiktok.com/@fitsport.pancevo',
        ], $settings->socials());
        $this->assertNull($settings->analyticsId());
        $this->assertTrue($settings->isVerified('phone'));
        $this->assertTrue($settings->isVerified('tiktok'));
        $this->assertFalse($settings->isVerified('address'));

        $this->assertSame([
            '/politika-kolacica' => '/kolacici',
            '/lokacije/zagrebacka-pancevo' => '/lokacije/centar-pancevo',
            '/en/locations/zagrebacka-pancevo' => '/en/locations/centar-pancevo',
            '/uslovi-koriscenja' => '/politika-privatnosti',
            '/en/terms' => '/en/privacy-policy',
        ], $this->file('redirects'));
    }

    public function test_every_listed_photo_exists_with_its_small_copies(): void
    {
        $photos = app(Gallery::class)->photos();
        $this->assertCount(73, $photos);
        $this->assertSame([34, 39], [count(app(Gallery::class)->photos('big-fashion-pancevo')), count(app(Gallery::class)->photos('centar-pancevo'))]);

        foreach ($photos as $photo) {
            $this->assertFileExists(public_path($photo->path()));
            // Written by `php artisan fitsport:photo-sizes`; the grid never loads the full photo.
            foreach (['sm' => 480, 'md' => 960] as $size => $edge) {
                $this->assertFileExists(public_path($photo->path($size)), "run php artisan fitsport:photo-sizes ({$photo->path()})");
                [$width, $height] = getimagesize(public_path($photo->path($size))) ?: [0, 0];
                $this->assertSame($edge, max($width, $height), $photo->path($size));
            }
            $this->assertNotSame('', $photo->alt('sr'));
            $this->assertNotSame('', $photo->alt('en'));
        }

        // Every photo in the club folders is listed, so nothing is uploaded and forgotten.
        foreach (['big' => 'big-fashion-pancevo', 'oct' => 'centar-pancevo'] as $folder => $club) {
            $files = array_map(fn ($file) => $file->getFilenameWithoutExtension(), File::files(public_path("img/{$folder}")));
            $listed = array_map(fn ($photo) => $photo->name, app(Gallery::class)->photos($club));
            $this->assertEqualsCanonicalizing($files, $listed, $folder);
        }

        // One photo per club, on its card and next to its text (owner, 03.12.2026).
        $this->assertSame('img/big/big-fashion-kablovske-stanice-i-klupe-u-sali.webp', app(Gallery::class)->hero('big-fashion-pancevo')?->path());
        $this->assertSame('img/oct/centar-skot-klupa-i-sipke-sa-fiksnim-tegovima.webp', app(Gallery::class)->hero('centar-pancevo')?->path());
        $this->assertNull(app(Gallery::class)->hero('nova-misa-pancevo'));
        // Every hero is one of the club's listed photos.
        foreach ($this->file('gallery') as $club => $set) {
            if (isset($set['hero'])) {
                $this->assertArrayHasKey($set['hero'], $set['photos'], $club);
            }
        }
    }

    public function test_the_database_only_seeds_the_admin_and_the_sample_news(): void
    {
        config(['fitsport.admin_seed.email' => null, 'fitsport.admin_seed.password' => null]);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, NewsPost::query()->where('is_demo', true)->count());
        $this->assertSame(0, NewsPost::query()->where('is_demo', false)->count());
        $this->assertSame(0, User::count(), 'No admin without env credentials');
    }

    public function test_no_unverified_marketing_claims_in_public_copy(): void
    {
        $copy = $this->allCopy();

        // "More than 14.000 members" was confirmed by the owner on 01.12.2026 and may appear;
        // the rounder or stronger versions may not. The years are 14 since 04.12.2026.
        foreach (['14.000+', '14,000+', '20 godina', '10+ trener', '24/7', 'zvanični distributer', 'Official distributor', 'Technogym Partner', 'najbolja teretana', 'Rafinerij', 'Petrohemij', 'Gradska stambena', 'JKP Grejanje'] as $claim) {
            $this->assertStringNotContainsStringIgnoringCase($claim, $copy, "Unverified claim found: {$claim}");
        }
    }

    public function test_copy_style_has_no_dashes_cliches_or_exclamations(): void
    {
        foreach (File::files(resource_path('content')) as $file) {
            $text = $file->getContents();
            $this->assertStringNotContainsString("\u{2014}", $text, $file->getFilename().' contains an em dash');
            $this->assertStringNotContainsString("\u{2013}", $text, $file->getFilename().' contains an en dash');
        }

        $copy = $this->allCopy();
        foreach (['unleash', 'elevate', 'journey', 'transformiš', 'transformis', 'next level', 'world-class'] as $cliche) {
            $this->assertStringNotContainsStringIgnoringCase($cliche, $copy, "Cliché found: {$cliche}");
        }
        $this->assertStringNotContainsString('!', strip_tags($copy), 'No exclamation marks in the copy');
    }

    public function test_copy_says_teretana_fourteen_years_and_fit_sport_one_pass(): void
    {
        // Owner, 04.12.2026: a Fit Sport place is a "teretana" or a "lokacija", never a "klub";
        // Fit Sport has been around for 14 years; the membership is always "Fit Sport One Pass".
        // Interface strings by value only: keys and the :club placeholder are code, not copy.
        $ui = fn (string $locale) => str_replace(':club', '', implode("\n", Arr::flatten(require lang_path($locale.'/ui.php'))));
        $sr = $ui('sr')."\n".$this->allCopy();
        $en = $ui('en');
        $this->assertStringContainsString('Tri teretane, jedna članarina', $sr);

        // A coach runs a kickboxing club of his own; that one really is a club.
        $this->assertDoesNotMatchRegularExpression('/klub/iu', str_replace('kik boks klub', '', $sr));
        $this->assertDoesNotMatchRegularExpression('/\bclubs?\b/i', $en);
        foreach (['13 godina', '13 years', '13+'] as $old) {
            $this->assertStringNotContainsString($old, $sr.$en);
        }
        $this->assertSame('Već 14 godina', __('ui.home.about_title_1', [], 'sr'));
        $this->assertSame('treniramo zajedno', __('ui.home.about_title_2', [], 'sr'));
        $this->assertStringContainsString('<strong>14+</strong>', File::get(resource_path('js/pages/public/Home.vue')));

        // Short labels (the menu item, the page title, the price group and the plan names next to
        // the One Pass badge) may say "One Pass"; every sentence says "Fit Sport One Pass".
        foreach (['sr' => $sr, 'en' => $en] as $locale => $copy) {
            preg_match_all('/.{0,40}(?<!Fit Sport )(?<!")One Pass(?![,"]).{0,40}/u', $copy, $bare);
            $this->assertSame([], array_values(array_diff($bare[0], ['One Pass'])), $locale);
        }
        $this->assertSame('Uz Fit Sport One Pass treniraš na sve tri naše lokacije u Pančevu, a za svaki dolazak biraš teretanu koja ti najviše odgovara.', __('ui.pricing.payment_note', [], 'sr'));

        // GoFitness "naplaćuje" the instalments, it does not "skida" them (owner, 04.12.2026).
        $this->assertStringNotContainsString('skida', $sr);
        // The monthly payment is a "članarina", never a "rata"; "One Pass-a" takes a hyphen (owner, 04.12.2026).
        // (The copy also holds English, so the plural "rate" is left out: "heart rate".)
        $this->assertDoesNotMatchRegularExpression('/\b(rata|ratama|naplaćujeju)\b|One Passa/u', $sr);
        $this->assertStringContainsString('automatski naplaćuje preko aplikacije GoFitness', $sr);

        // Corporate offer and the news lead, as the owner wrote them (04.12.2026).
        $corporate = (string) app(Pages::class)->find('corporate')?->text('body', 'sr');
        $this->assertStringContainsString('<li>pristup teretani svakog dana od 06:00 do 23:00</li>', $corporate);
        $this->assertStringContainsString('<li>mogućnost treniranja na tri lokacije: u TC Big Fashion, u centru grada ili na Misi</li>', $corporate);
        $this->assertSame('Sve aktuelnosti, važne informacije i novosti iz Fit Sporta na jednom mestu.', app(Pages::class)->find('news')?->text('lead', 'sr'));
    }

    /** Every visitor-facing text in resources/content (notes for the team and links left out). */
    private function allCopy(): string
    {
        $strip = function (mixed $value) use (&$strip): mixed {
            if (! is_array($value)) {
                return $value;
            }
            unset($value['note'], $value['map_url'], $value['url']);

            return array_map($strip, $value);
        };

        $parts = [];
        foreach (['clubs', 'pages', 'faq', 'pricing', 'programmes', 'partners', 'gallery'] as $file) {
            $parts[] = json_encode($strip($this->file($file)), JSON_UNESCAPED_UNICODE);
        }

        return implode("\n", $parts);
    }
}
