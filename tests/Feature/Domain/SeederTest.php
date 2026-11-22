<?php

namespace Tests\Feature\Domain;

use App\Enums\ContentStatus;
use App\Enums\TranslationStatus;
use App\Models\ClassSession;
use App\Models\Faq;
use App\Models\Location;
use App\Models\NewsPost;
use App\Models\OpeningHour;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PriceCategory;
use App\Models\PricePlan;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\Trainer;
use App\Models\TrainingType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    private const MODELS = [
        Location::class, OpeningHour::class, PriceCategory::class, PricePlan::class, TrainingType::class,
        Trainer::class, ClassSession::class, Page::class, Faq::class, Partner::class, NewsPost::class,
        Redirect::class, Setting::class,
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['fitsport.admin_seed.email' => null, 'fitsport.admin_seed.password' => null]);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_seeding_twice_is_idempotent(): void
    {
        $before = collect(self::MODELS)->mapWithKeys(fn ($m) => [$m => $m::count()]);

        $this->seed(DatabaseSeeder::class);

        foreach (self::MODELS as $model) {
            $this->assertSame($before[$model], $model::count(), "{$model} count changed on re-seed");
        }
        $this->assertSame(3, Location::count());
        $this->assertSame(0, User::count(), 'No admin without env credentials');
    }

    public function test_big_fashion_is_sourced_verified_and_has_no_coordinates(): void
    {
        $bf = Location::query()->where('slug', 'big-fashion-pancevo')->sole();

        $this->assertSame(ContentStatus::Published, $bf->status);
        $this->assertFalse($bf->is_demo);
        $this->assertTrue($bf->is_verified);
        $this->assertTrue($bf->is_indexable);
        $this->assertStringContainsString('Miloša Obrenovića 12, lokal 23', $bf->address_line);
        $this->assertSame('26000', $bf->postal_code);
        $this->assertSame('+381 13 332 303', $bf->phone);
        $this->assertSame('kontakt@fitsport.co.rs', $bf->email);
        $this->assertNull($bf->latitude);
        $this->assertNull($bf->longitude);
        $this->assertNull($bf->map_url);
        $this->assertStringContainsString('Vlasnik treba da potvrdi', $bf->verification_note);
        $this->assertTrue($bf->isIndexable());

        $hours = $bf->openingHours;
        $this->assertCount(7, $hours);
        foreach ($hours as $h) {
            $this->assertSame('06:00', $h->opensAtShort());
            $this->assertSame('23:00', $h->closesAtShort());
            $this->assertFalse($h->is_closed);
        }
    }

    public function test_big_fashion_prices_match_the_source_exactly(): void
    {
        $bf = Location::query()->where('slug', 'big-fashion-pancevo')->sole();
        $plans = PricePlan::query()->where('location_id', $bf->id)->with('category')->orderBy('sort_order')->get();

        $this->assertSame([
            ['clanarine', 'Mesečna članarina', 5000, 'month'],
            ['clanarine', 'Dnevni termin', 700, 'day'],
            ['clanarine', 'Komplet 12 termina', 5000, 'package'],
            ['clanarine', 'Prepodnevni termin', 4500, 'month'],
            ['personalni', 'Personalni trening, jedan termin', 1500, 'session'],
            ['personalni', 'Personalni trening, mesečni paket', 15000, 'month'],
            ['grupni', 'Grupni programi (HIIT, Pilates, Yoga, Tae Bo)', 4000, 'month'],
            ['kombinovani', 'Grupni program i članarina', 5000, 'month'],
        ], $plans->map(fn (PricePlan $p) => [$p->category->slug, $p->getTranslation('name', 'sr'), $p->price, $p->unit->value])->all());

        foreach ($plans as $plan) {
            $this->assertFalse($plan->is_demo);
            $this->assertTrue($plan->needs_confirmation);
            $this->assertNotEmpty($plan->confirmation_note);
        }
        $this->assertStringContainsString('gotovinom', $plans[0]->confirmation_note);
        $this->assertStringContainsString('31. decembra', $plans[2]->confirmation_note);
        $this->assertStringContainsString('bez doplate', $plans[7]->confirmation_note);
    }

    public function test_centar_is_verified_from_the_octagon_site_with_exact_contact_data_and_map(): void
    {
        $centar = Location::query()->where('slug', 'centar-pancevo')->sole();

        $this->assertSame(ContentStatus::Published, $centar->status);
        $this->assertFalse($centar->is_demo);
        $this->assertTrue($centar->is_verified);
        $this->assertTrue($centar->is_indexable);
        $this->assertNotNull($centar->verified_at);
        $this->assertTrue($centar->isIndexable());
        $this->assertTrue($centar->allowsStructuredData());

        $this->assertSame('Centar', $centar->getTranslation('name', 'sr'));
        $this->assertSame('Zmaj Jove Jovanovića 2', $centar->address_line);
        $this->assertSame('Pančevo', $centar->city);
        $this->assertSame('26000', $centar->postal_code);
        $this->assertSame('+381 64 58 08 173', $centar->phone);
        $this->assertSame('info@octagonpancevo.rs', $centar->email);
        $this->assertSame('44.8715701', $centar->latitude);
        $this->assertSame('20.6423074', $centar->longitude);
        $this->assertStringStartsWith('https://www.google.com/maps/place/', $centar->map_url);
        $this->assertStringContainsString('!3d44.8715701!4d20.6423074', $centar->map_url);

        // The note names the source, the owner confirmation and the hours discrepancy.
        foreach (['octagonpancevo.rs', '22.11.2026', '06:00-23:00', '06:00-23:30'] as $needle) {
            $this->assertStringContainsString($needle, $centar->verification_note);
        }

        $this->assertCount(7, $centar->openingHours);
        foreach ($centar->openingHours as $hour) {
            $this->assertSame(['06:00', '23:00'], [$hour->opensAtShort(), $hour->closesAtShort()]);
        }

        foreach (['sr', 'en'] as $locale) {
            $this->assertStringContainsString('Octagon', $centar->getTranslation('tagline', $locale));
            $this->assertCount(4, $centar->getTranslation('highlights', $locale));
            $this->assertNotEmpty($centar->getTranslation('amenities', $locale));
            $this->assertStringNotContainsStringIgnoringCase('najveći', $centar->getTranslation('story', $locale));
            $this->assertStringNotContainsStringIgnoringCase('largest', $centar->getTranslation('story', $locale));
        }
    }

    public function test_centar_prices_are_the_real_octagon_list_awaiting_confirmation(): void
    {
        $centar = Location::query()->where('slug', 'centar-pancevo')->sole();
        $plans = PricePlan::query()->where('location_id', $centar->id)->with('category')->orderBy('sort_order')->get();

        $this->assertSame([
            ['clanarine', 'Mesečna članarina', 3999, 'month', true],
            ['personalni', 'Personalni treninzi, 12 termina', 14999, 'package', false],
            ['grupni', 'Vođeni treninzi', 7999, 'period', false],
            ['grupni', 'Svi grupni treninzi', 3999, 'period', false],
            ['grupni', 'MMA', 3999, 'period', false],
            ['clanarine', 'Jedan termin', 700, 'session', false],
            ['grupni', 'Kick Box', 3999, 'period', false],
        ], $plans->map(fn (PricePlan $p) => [$p->category->slug, $p->getTranslation('name', 'sr'), $p->price, $p->unit->value, $p->is_featured])->all());

        foreach ($plans as $plan) {
            $this->assertFalse($plan->is_demo);
            $this->assertTrue($plan->needs_confirmation);
            $this->assertStringContainsString('Octagon', $plan->confirmation_note);
            $this->assertStringContainsString('posle preuzimanja', $plan->confirmation_note);
            if ($plan->unit->value === 'period') {
                $this->assertStringContainsString('ne navodi period', $plan->confirmation_note);
            }
        }

        $this->assertSame('12 termina sa ličnim trenerom i neograničeno korišćenje celog centra', $plans[1]->getTranslation('conditions', 'sr'));
        $this->assertSame('Sa FitPass karticom potrebna je doplata za grupne treninge.', $plans[3]->getTranslation('conditions', 'sr'));
        $this->assertNotEmpty($plans[3]->getTranslation('conditions', 'en'));
    }

    public function test_unverified_real_locations_are_published_but_carry_no_invented_contact_data(): void
    {
        foreach (['nova-misa-pancevo'] as $slug) {
            $location = Location::query()->where('slug', $slug)->sole();

            $this->assertSame(ContentStatus::Published, $location->status, $slug);
            $this->assertFalse($location->is_demo, $slug);
            $this->assertFalse($location->is_verified, $slug);
            $this->assertFalse($location->is_indexable, $slug);
            $this->assertNotEmpty($location->verification_note, $slug);
            // Owner enters these in the CMS; the seed never guesses them.
            $this->assertNull($location->address_line, $slug);
            $this->assertNull($location->phone, $slug);
            $this->assertNull($location->email, $slug);
            $this->assertNull($location->latitude, $slug);
            $this->assertNull($location->longitude, $slug);
            $this->assertNull($location->map_url, $slug);
            // Hours were confirmed by the owner: every club is open daily 06:00-23:00.
            $this->assertSame(7, $location->openingHours()->count(), $slug);
            $this->assertSame(['06:00'], $location->openingHours->map->opensAtShort()->unique()->values()->all(), $slug);
            $this->assertSame(['23:00'], $location->openingHours->map->closesAtShort()->unique()->values()->all(), $slug);

            // Placeholder prices and sessions for these clubs stay flagged as demo.
            $this->assertSame(0, $location->pricePlans()->where('is_demo', false)->count(), $slug);
            $this->assertSame(0, $location->classSessions()->where('is_demo', false)->count(), $slug);
        }

        $this->assertFalse(Location::query()->where('slug', 'zagrebacka-pancevo')->exists());
        $this->assertSame(['big-fashion-pancevo', 'centar-pancevo'], Location::query()->indexable()->ordered()->pluck('slug')->all());
    }

    public function test_unverified_locations_have_distinct_positioning(): void
    {
        $nm = Location::query()->where('slug', 'nova-misa-pancevo')->sole();
        $centar = Location::query()->where('slug', 'centar-pancevo')->sole();

        $this->assertStringContainsString('Octagon', $centar->getTranslation('tagline', 'sr'));
        $this->assertNotSame($nm->getTranslation('intro', 'sr'), $centar->getTranslation('intro', 'sr'));
        $this->assertNotSame($nm->getTranslation('seo_title', 'sr'), $centar->getTranslation('seo_title', 'sr'));
        $this->assertNotSame($nm->getTranslation('seo_title', 'en'), $centar->getTranslation('seo_title', 'en'));
        $this->assertSame(['orange', 'teal', 'ink'], Location::query()->ordered()->pluck('accent')->all());
    }

    public function test_only_centar_sessions_are_real_and_every_other_seeded_session_is_demo(): void
    {
        $centar = Location::query()->where('slug', 'centar-pancevo')->sole();

        // Big Fashion (12 rows) and Nova Misa (6 rows) demo patterns over 4 weeks.
        $this->assertSame(72, ClassSession::query()->where('location_id', '!=', $centar->id)->count());
        $this->assertSame(0, ClassSession::query()->where('location_id', '!=', $centar->id)->where('is_demo', false)->count());
        // Centar: 24 sourced weekly sessions over 12 weeks, none of them demo.
        $this->assertSame(288, ClassSession::query()->where('location_id', $centar->id)->count());
        $this->assertSame(0, ClassSession::query()->where('location_id', $centar->id)->where('is_demo', true)->count());

        $trainerIds = ClassSession::query()->whereNotNull('trainer_id')->distinct()->pluck('trainer_id');
        $this->assertSame(0, Trainer::query()->whereIn('id', $trainerIds)->where('is_demo', false)->count());
        // The source names no coach per class, so real sessions carry no trainer and no capacity.
        $this->assertSame(0, ClassSession::query()->where('location_id', $centar->id)->whereNotNull('trainer_id')->count());
        $this->assertSame(0, ClassSession::query()->where('location_id', $centar->id)->whereNotNull('capacity')->count());
    }

    public function test_centar_timetable_matches_the_source_in_local_time(): void
    {
        $centar = Location::query()->where('slug', 'centar-pancevo')->sole();

        $week = ClassSession::query()->where('location_id', $centar->id)->with('trainingType')->get()
            ->map(fn (ClassSession $s) => $s->trainingType->slug.' '.$s->localStartsAt()->format('N H:i').'-'.$s->localEndsAt()->format('H:i'))
            ->unique()->sort()->values()->all();

        $this->assertSame([
            'boot-camp 1 18:50-19:50', 'boot-camp 3 18:50-19:50', 'boot-camp 5 18:50-19:50',
            'box 2 16:45-17:45', 'box 3 16:45-17:45', 'box 5 16:45-17:45',
            'cardio-kick-box 1 20:00-21:00', 'cardio-kick-box 1 21:00-22:00',
            'cardio-kick-box 3 20:00-21:00', 'cardio-kick-box 3 21:00-22:00',
            'cardio-kick-box 5 20:00-21:00', 'cardio-kick-box 5 21:00-22:00',
            'kick-box 2 20:00-20:50', 'kick-box 4 20:00-20:50', 'kick-box 6 16:00-16:50', 'kick-box 7 14:00-14:50',
            'mma 2 18:30-19:30', 'mma 3 17:00-18:00', 'mma 4 18:30-19:30', 'mma 6 11:00-12:00', 'mma 7 11:00-12:00',
            'total-body-workout 2 17:30-18:30', 'total-body-workout 4 17:45-18:45', 'total-body-workout 6 19:30-20:30',
        ], $week);

        $notes = ClassSession::query()->where('location_id', $centar->id)->with('trainingType')->get()
            ->filter(fn (ClassSession $s) => filled($s->getTranslation('note', 'sr', false)))
            ->map(fn (ClassSession $s) => $s->trainingType->slug.' '.$s->localStartsAt()->format('N H:i').': '.$s->getTranslation('note', 'sr').' / '.$s->getTranslation('note', 'en'))
            ->unique()->sort()->values()->all();

        $this->assertSame([
            'kick-box 7 14:00: Sparing za takmičare / Sparring for competitors',
            'mma 7 11:00: Open mat, u dogovoru sa grupom / Open mat, arranged with the group',
        ], $notes);
    }

    public function test_seeded_schedule_keeps_local_wall_clock_time(): void
    {
        $hiit = TrainingType::query()->where('slug', 'hiit')->sole();
        $bf = Location::query()->where('slug', 'big-fashion-pancevo')->sole();

        $times = ClassSession::query()->where('location_id', $bf->id)->where('training_type_id', $hiit->id)->get()
            ->map(fn (ClassSession $s) => $s->localStartsAt()->format('N H:i'))->unique()->sort()->values()->all();

        $this->assertSame(['1 19:00', '3 19:00', '5 19:00'], $times);
    }

    public function test_named_coaches_are_draft_and_not_demo(): void
    {
        foreach (['anja-obradovic', 'vladimir-ilic', 'tatjana-kukric'] as $slug) {
            $trainer = Trainer::query()->where('slug', $slug)->sole();
            $this->assertSame(ContentStatus::Draft, $trainer->status);
            $this->assertFalse($trainer->is_demo);
            $this->assertStringContainsString('saglasnost', $trainer->admin_note);
        }
        $this->assertSame(4, Trainer::query()->where('is_demo', true)->count());
        config(['fitsport.show_demo_content' => false]);
        // Only the sourced Centar coaches are public.
        $this->assertSame(['ognjen-dragojerac', 'biljana-regoje', 'ivan-tanasic'], Trainer::query()->visibleToPublic()->ordered()->pluck('slug')->all());
    }

    public function test_centar_coaches_are_published_with_bios_from_the_octagon_site(): void
    {
        foreach (['ognjen-dragojerac' => 'Ognjen Dragojerac', 'biljana-regoje' => 'Biljana Regoje', 'ivan-tanasic' => 'Ivan Tanasić'] as $slug => $name) {
            $trainer = Trainer::query()->where('slug', $slug)->sole();
            $this->assertSame($name, $trainer->name);
            $this->assertSame(ContentStatus::Published, $trainer->status);
            $this->assertFalse($trainer->is_demo);
            $this->assertStringContainsString('octagonpancevo.rs', $trainer->admin_note);
            $this->assertNotEmpty($trainer->getTranslation('bio', 'sr', false));
            $this->assertNotEmpty($trainer->getTranslation('bio', 'en', false));
        }

        $ivan = Trainer::query()->where('slug', 'ivan-tanasic')->sole()->getTranslation('bio', 'sr');
        $this->assertStringContainsString('27 godina', $ivan);
        $this->assertStringContainsString('Kerber', $ivan);
        // His age is deliberately left out.
        $this->assertStringNotContainsString('33', $ivan);
        $this->assertStringContainsString('Cardio Kick Box', Trainer::query()->where('slug', 'biljana-regoje')->sole()->getTranslation('bio', 'sr'));
    }

    public function test_training_types_and_drafts(): void
    {
        $types = TrainingType::query()->pluck('status', 'slug')->map(fn ($s) => $s->value)->all();

        foreach (['teretana', 'hiit', 'tae-bo', 'zumba', 'personalni-trening', 'funkcionalni-trening'] as $slug) {
            $this->assertSame('published', $types[$slug], $slug);
        }
        foreach (['pilates', 'yoga', 'plivaci'] as $slug) {
            $this->assertSame('draft', $types[$slug], $slug);
        }
        $this->assertStringContainsString('Šta je ovaj program', TrainingType::query()->where('slug', 'plivaci')->value('admin_note'));
        $this->assertTrue((bool) TrainingType::query()->where('slug', 'mobilnost')->value('is_demo'));
        // The old Centar demo program is no longer used and no longer public.
        $this->assertSame('draft', $types['kondicioni-trening']);
    }

    public function test_centar_programs_are_published_after_the_existing_ones(): void
    {
        $expected = [
            'kick-box' => [3, 50], 'cardio-kick-box' => [3, 60], 'box' => [3, 60],
            'mma' => [3, 60], 'total-body-workout' => [2, 60], 'boot-camp' => [3, 60],
        ];

        foreach ($expected as $slug => [$intensity, $minutes]) {
            $type = TrainingType::query()->where('slug', $slug)->sole();
            $this->assertSame(ContentStatus::Published, $type->status, $slug);
            $this->assertFalse($type->is_demo, $slug);
            $this->assertSame($intensity, $type->intensity, $slug);
            $this->assertSame($minutes, $type->duration_minutes, $slug);
            $this->assertGreaterThanOrEqual(20, $type->sort_order, $slug);
            foreach (['sr', 'en'] as $locale) {
                $this->assertNotEmpty($type->getTranslation('summary', $locale, false), "{$slug} {$locale}");
                $this->assertNotEmpty($type->getTranslation('description', $locale, false), "{$slug} {$locale}");
            }
        }

        // The home page lists the first six public programs; the new ones do not push those out.
        config(['fitsport.show_demo_content' => false]);
        $this->assertSame(
            ['teretana', 'hiit', 'tae-bo', 'zumba', 'personalni-trening', 'funkcionalni-trening'],
            TrainingType::query()->visibleToPublic()->ordered()->limit(6)->pluck('slug')->all(),
        );
    }

    public function test_pages_exist_for_every_key_with_unique_seo(): void
    {
        $this->assertEqualsCanonicalizing(Page::KEYS, Page::query()->pluck('key')->all());

        foreach (['sr', 'en'] as $locale) {
            $titles = Page::all()->map(fn (Page $p) => $p->getTranslation('seo_title', $locale));
            $descriptions = Page::all()->map(fn (Page $p) => $p->getTranslation('seo_description', $locale));
            $this->assertCount(count(Page::KEYS), $titles->filter()->unique(), "Duplicate or empty SEO titles ({$locale})");
            $this->assertCount(count(Page::KEYS), $descriptions->filter()->unique(), "Duplicate or empty SEO descriptions ({$locale})");
        }

        // Owner approved the legal texts for publication (2026-11-22). Editing them in the CMS
        // still clears the approval, because requires_legal_approval stays on.
        foreach (Page::LEGAL_KEYS as $key) {
            $page = Page::query()->forKey($key)->sole();
            $this->assertTrue($page->requires_legal_approval);
            $this->assertFalse($page->isLegalDraft());
            $this->assertTrue($page->isIndexableNow());
            foreach (['sr', 'en'] as $locale) {
                $body = $page->getTranslation('body', $locale);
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

        $privacy = Page::query()->forKey('privacy')->sole()->getTranslation('body', 'sr');
        foreach (['Miloša Obrenovića 12', '24 meseca', '36 meseci', 'Povereniku', 'opozoveš pristanak'] as $needle) {
            $this->assertStringContainsString($needle, $privacy);
        }
        $this->assertFalse(Page::query()->where('key', 'terms')->exists());
    }

    public function test_english_is_seeded_as_needs_review(): void
    {
        foreach ([Location::class, PricePlan::class, TrainingType::class, Trainer::class, Page::class, NewsPost::class, Faq::class, Partner::class] as $model) {
            $this->assertSame(0, $model::query()->where('translation_status', '!=', TranslationStatus::NeedsReview->value)->count(), $model);
        }
    }

    public function test_partners_faq_news_settings_redirects(): void
    {
        $this->assertEqualsCanonicalizing(['PanSport', 'Technogym'], Partner::query()->pluck('name')->all());
        $this->assertSame(0, Partner::query()->published()->count(), 'Partners stay draft until permission is confirmed');

        $this->assertGreaterThan(0, Faq::query()->published()->count());
        $this->assertGreaterThan(0, Faq::query()->where('status', 'draft')->whereNotNull('admin_note')->count());

        $this->assertSame(3, NewsPost::query()->where('is_demo', true)->count());
        $this->assertSame(0, NewsPost::query()->where('is_demo', false)->count());

        $this->assertSame('Fit Sport', Setting::get('site.name'));
        $this->assertSame('+381 13 332 303', Setting::get('contact.phone'));
        $this->assertSame('kontakt@fitsport.co.rs', Setting::get('contact.email'));
        $this->assertSame('https://www.instagram.com/fitsport.pancevo/', Setting::get('social.instagram'));
        $this->assertSame('https://www.facebook.com/FitSportHealthFitnessClub', Setting::get('social.facebook'));
        $this->assertNull(Setting::get('analytics.id'));
        $this->assertTrue(Setting::isVerified('contact.phone'));
        $this->assertFalse(Setting::isVerified('analytics.id'));

        $this->assertSame([
            ['/politika-kolacica', '/kolacici', 301],
            ['/lokacije/zagrebacka-pancevo', '/lokacije/centar-pancevo', 301],
            ['/en/locations/zagrebacka-pancevo', '/en/locations/centar-pancevo', 301],
            ['/uslovi-koriscenja', '/politika-privatnosti', 301],
            ['/en/terms', '/en/privacy-policy', 301],
        ], Redirect::all()->map(fn ($r) => [$r->from_path, $r->to_path, $r->status_code])->all());
    }

    public function test_no_unverified_marketing_claims_in_public_copy(): void
    {
        $copy = $this->allSeedCopy();

        foreach (['14.000', '14,000', '13+', '13 godina', '10+ trener', '24/7', 'zvanični distributer', 'Official distributor', 'Technogym Partner', 'najbolja teretana', 'Rafinerij', 'Petrohemij', 'Gradska stambena', 'JKP Grejanje'] as $claim) {
            $this->assertStringNotContainsStringIgnoringCase($claim, $copy, "Unverified claim found: {$claim}");
        }
    }

    public function test_copy_style_has_no_dashes_cliches_or_exclamations(): void
    {
        foreach (File::files(database_path('seeders/Content')) as $file) {
            $text = $file->getContents();
            $this->assertStringNotContainsString("\u{2014}", $text, $file->getFilename().' contains an em dash');
            $this->assertStringNotContainsString("\u{2013}", $text, $file->getFilename().' contains an en dash');
        }

        $copy = $this->allSeedCopy();
        foreach (['unleash', 'elevate', 'journey', 'transformiš', 'transformis', 'next level', 'world-class'] as $cliche) {
            $this->assertStringNotContainsStringIgnoringCase($cliche, $copy, "Cliché found: {$cliche}");
        }
        $this->assertStringNotContainsString('!', strip_tags($copy), 'No exclamation marks in seeded copy');
    }

    private function allSeedCopy(): string
    {
        $parts = [];
        foreach ([Location::class, PricePlan::class, PriceCategory::class, TrainingType::class, Trainer::class, Page::class, Faq::class, Partner::class, NewsPost::class] as $model) {
            foreach ($model::all() as $row) {
                $parts[] = json_encode($row->getTranslations(), JSON_UNESCAPED_UNICODE);
            }
        }

        return implode("\n", $parts);
    }
}
