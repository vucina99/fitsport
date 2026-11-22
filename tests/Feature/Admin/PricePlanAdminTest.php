<?php

namespace Tests\Feature\Admin;

use App\Enums\PriceUnit;
use App\Enums\TranslationStatus;
use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\PriceCategory;
use App\Models\PricePlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PricePlanAdminTest extends TestCase
{
    use RefreshDatabase;

    private Location $location;

    private PriceCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->location = Location::factory()->verified()->create(['name' => ['sr' => 'Big Fashion', 'en' => 'Big Fashion']]);
        $this->category = PriceCategory::factory()->create(['name' => ['sr' => 'Članarine', 'en' => 'Memberships']]);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'location_id' => $this->location->id,
            'price_category_id' => $this->category->id,
            'name' => ['sr' => 'Mesečna članarina', 'en' => 'Monthly membership'],
            'description' => ['sr' => 'Neograničen broj dolazaka.', 'en' => 'Unlimited visits.'],
            'conditions' => ['sr' => 'Uz ličnu kartu.', 'en' => 'With a valid ID.'],
            'price' => 4500,
            'unit' => 'month',
            'valid_from' => '2026-12-01',
            'valid_until' => '2027-06-30',
            'is_featured' => true,
            'is_demo' => false,
            'needs_confirmation' => true,
            'confirmation_note' => 'Vlasnik treba da potvrdi cenu.',
            'sort_order' => 2,
            'status' => 'draft',
            'english_confirmed' => false,
        ], $overrides);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $plan = PricePlan::factory()->create();

        $this->get('/admin/prices')->assertRedirect('/admin/login');
        $this->post('/admin/prices', $this->payload())->assertRedirect('/admin/login');
        $this->post('/admin/prices/reorder', ['ids' => [$plan->id]])->assertRedirect('/admin/login');
        $this->post("/admin/prices/{$plan->id}/duplicate", ['location_id' => $this->location->id])->assertRedirect('/admin/login');
        $this->assertDatabaseCount('price_plans', 1);
    }

    public function test_inactive_accounts_are_rejected(): void
    {
        $this->actingAs(User::factory()->inactive()->create())
            ->get('/admin/prices')
            ->assertRedirect('/admin/login');
    }

    public function test_index_groups_plans_and_filters_by_location_and_category(): void
    {
        $other = Location::factory()->demo()->create(['name' => ['sr' => 'Nova Misa', 'en' => 'Nova Misa']]);
        $otherCategory = PriceCategory::factory()->create(['sort_order' => 5]);

        PricePlan::factory()->create(['location_id' => $this->location->id, 'price_category_id' => $this->category->id, 'price' => 4500, 'is_featured' => true]);
        PricePlan::factory()->create(['location_id' => $this->location->id, 'price_category_id' => $otherCategory->id]);
        PricePlan::factory()->demo()->create(['location_id' => $other->id, 'price_category_id' => $this->category->id]);

        $this->actingAs($this->admin())
            ->get('/admin/prices')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/prices/Index')
                ->has('groups', 3)
                ->has('locations', 2)
                ->has('units', count(PriceUnit::cases())));

        $this->actingAs($this->admin())
            ->get("/admin/prices?location={$this->location->id}&category={$this->category->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->has('groups', 1)
                ->where('groups.0.location', 'Big Fashion')
                ->where('groups.0.category', 'Članarine')
                ->where('groups.0.plans.0.price_formatted', '4.500 RSD')
                ->where('groups.0.plans.0.unit', 'mesečno')
                ->where('groups.0.plans.0.is_featured', true)
                ->where('filters.location', $this->location->id));
    }

    public function test_create_and_edit_screens_render(): void
    {
        $plan = PricePlan::factory()->create(['confirmation_note' => 'Interno']);

        $this->actingAs($this->admin())->get('/admin/prices/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/prices/Form')->where('plan', null));

        $this->actingAs($this->admin())->get("/admin/prices/{$plan->id}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/prices/Form')
                ->where('plan.id', $plan->id)
                ->where('plan.confirmation_note', 'Interno'));
    }

    public function test_store_persists_every_field_as_a_draft(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/prices', $this->payload())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $plan = PricePlan::query()->sole();
        $this->assertSame(4500, $plan->price);
        $this->assertSame(PriceUnit::Month, $plan->unit);
        $this->assertSame('2026-12-01', $plan->valid_from->format('Y-m-d'));
        $this->assertSame('2027-06-30', $plan->valid_until->format('Y-m-d'));
        $this->assertTrue($plan->is_featured);
        $this->assertTrue($plan->needs_confirmation);
        $this->assertSame('Vlasnik treba da potvrdi cenu.', $plan->confirmation_note);
        $this->assertSame('Uz ličnu kartu.', $plan->getTranslation('conditions', 'sr'));
        $this->assertSame('draft', $plan->status->value);
        // English typed but not confirmed by the editor.
        $this->assertSame(TranslationStatus::NeedsReview, $plan->translation_status);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, list<string>}>
     */
    public static function invalidPayloads(): iterable
    {
        yield 'negative price' => [['price' => -1], ['price']];
        yield 'price above the limit' => [['price' => 1_000_001], ['price']];
        yield 'price not an integer' => [['price' => '45.5'], ['price']];
        yield 'valid_until before valid_from' => [['valid_from' => '2027-01-10', 'valid_until' => '2027-01-09'], ['valid_until']];
        yield 'invalid unit' => [['unit' => 'year'], ['unit']];
        yield 'missing serbian name' => [['name' => ['sr' => '']], ['name.sr']];
        yield 'unknown location and category' => [['location_id' => 99999, 'price_category_id' => 99999], ['location_id', 'price_category_id']];
        yield 'invalid status' => [['status' => 'live'], ['status']];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  list<string>  $errors
     */
    #[DataProvider('invalidPayloads')]
    public function test_store_validation(array $overrides, array $errors): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/prices', $this->payload($overrides))
            ->assertSessionHasErrors($errors);

        $this->assertDatabaseCount('price_plans', 0);
    }

    public function test_valid_until_may_equal_valid_from_and_bounds_are_optional(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/prices', $this->payload(['valid_from' => '2027-01-10', 'valid_until' => '2027-01-10']))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->admin())
            ->post('/admin/prices', $this->payload(['valid_from' => null, 'valid_until' => null, 'price' => 0]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('price_plans', 2);
    }

    public function test_publishing_without_approved_english_keeps_a_draft(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/prices', $this->payload(['status' => 'published']))
            ->assertRedirect()
            ->assertSessionHas('error');

        $plan = PricePlan::query()->sole();
        $this->assertSame('draft', $plan->status->value);
        $this->assertNotSame(TranslationStatus::Approved, $plan->translation_status);
    }

    public function test_publishing_with_confirmed_english_goes_live(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/admin/prices', $this->payload(['status' => 'published', 'english_confirmed' => true]))
            ->assertSessionHas('success');

        $plan = PricePlan::query()->sole();
        $this->assertSame('published', $plan->status->value);
        $this->assertSame(TranslationStatus::Approved, $plan->translation_status);
        $this->assertSame($admin->id, $plan->translation_reviewed_by);
        $this->assertTrue(ActivityLog::query()->where('action', 'content.created')->where('subject_id', $plan->id)->exists());
    }

    public function test_changing_serbian_text_sends_english_back_and_unpublishes(): void
    {
        $plan = PricePlan::factory()->published()->approved()->create([
            'location_id' => $this->location->id,
            'price_category_id' => $this->category->id,
        ]);

        $this->actingAs($this->admin())
            ->put("/admin/prices/{$plan->id}", $this->payload([
                'name' => ['sr' => 'Godišnja članarina', 'en' => $plan->getTranslation('name', 'en')],
                'description' => $plan->getTranslations('description'),
                'conditions' => ['sr' => null, 'en' => null],
                'status' => 'published',
            ]))
            ->assertRedirect();

        $plan->refresh();
        $this->assertSame('Godišnja članarina', $plan->getTranslation('name', 'sr'));
        $this->assertSame(TranslationStatus::NeedsTranslation, $plan->translation_status);
        $this->assertSame('draft', $plan->status->value);
    }

    public function test_non_demo_plan_is_rejected_on_an_unverified_demo_location(): void
    {
        $demo = Location::factory()->demo()->create();

        $this->actingAs($this->admin())
            ->post('/admin/prices', $this->payload(['location_id' => $demo->id, 'is_demo' => false]))
            ->assertSessionHasErrors(['location_id' => 'Ova lokacija je DEMO i nije verifikovana, zato na njoj mogu biti samo DEMO stavke. Označite stavku kao DEMO ili najpre verifikujte lokaciju.']);

        $this->actingAs($this->admin())
            ->post('/admin/prices', $this->payload(['location_id' => $demo->id, 'is_demo' => true]))
            ->assertSessionHasNoErrors();

        // Once the owner verifies the location, real plans are allowed.
        $demo->forceFill(['is_verified' => true])->save();

        $this->actingAs($this->admin())
            ->post('/admin/prices', $this->payload(['location_id' => $demo->id, 'is_demo' => false]))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('price_plans', 2);
    }

    public function test_reorder_saves_positions_in_the_posted_order(): void
    {
        [$a, $b, $c] = PricePlan::factory()->count(3)->sequence(
            ['sort_order' => 0], ['sort_order' => 1], ['sort_order' => 2],
        )->create(['location_id' => $this->location->id, 'price_category_id' => $this->category->id])->all();

        $this->actingAs($this->admin())
            ->post('/admin/prices/reorder', ['ids' => [$c->id, $a->id, $b->id]])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(0, $c->fresh()->sort_order);
        $this->assertSame(1, $a->fresh()->sort_order);
        $this->assertSame(2, $b->fresh()->sort_order);
        $this->assertTrue(ActivityLog::query()->where('action', 'prices.reordered')->exists());
    }

    public function test_reorder_with_an_unknown_id_changes_nothing(): void
    {
        $plans = PricePlan::factory()->count(2)->sequence(['sort_order' => 0], ['sort_order' => 1])->create();

        $this->actingAs($this->admin())
            ->post('/admin/prices/reorder', ['ids' => [$plans[1]->id, 99999, $plans[0]->id]])
            ->assertSessionHasErrors('ids.1');

        $this->actingAs($this->admin())
            ->post('/admin/prices/reorder', ['ids' => [$plans[1]->id, $plans[1]->id]])
            ->assertSessionHasErrors('ids.0');

        $this->assertSame(0, $plans[0]->fresh()->sort_order);
        $this->assertSame(1, $plans[1]->fresh()->sort_order);
    }

    public function test_duplicate_creates_a_draft_copy_at_another_location(): void
    {
        $target = Location::factory()->verified()->create();
        PricePlan::factory()->create(['location_id' => $target->id, 'price_category_id' => $this->category->id, 'sort_order' => 4]);

        $plan = PricePlan::factory()->published()->create([
            'location_id' => $this->location->id,
            'price_category_id' => $this->category->id,
            'translation_status' => TranslationStatus::NeedsTranslation,
            'is_featured' => true,
            'needs_confirmation' => true,
            'price' => 3900,
        ]);

        $response = $this->actingAs($this->admin())
            ->post("/admin/prices/{$plan->id}/duplicate", ['location_id' => $target->id]);

        $copy = PricePlan::query()->where('location_id', $target->id)->latest('id')->first();
        $response->assertRedirect("/admin/prices/{$copy->id}/edit")->assertSessionHas('success');

        $this->assertNotSame($plan->id, $copy->id);
        $this->assertSame('draft', $copy->status->value);
        $this->assertSame(TranslationStatus::NeedsTranslation, $copy->translation_status);
        $this->assertSame(3900, $copy->price);
        $this->assertTrue($copy->needs_confirmation);
        $this->assertFalse($copy->is_featured);
        $this->assertSame(5, $copy->sort_order);
        $this->assertSame($plan->getTranslations('name'), $copy->getTranslations('name'));
        // The original is untouched.
        $this->assertSame('published', $plan->fresh()->status->value);
        $this->assertTrue(ActivityLog::query()->where('action', 'content.duplicated')->where('subject_id', $copy->id)->exists());
    }

    public function test_duplicate_follows_the_demo_location_rule(): void
    {
        $demoLocation = Location::factory()->demo()->create();
        $plan = PricePlan::factory()->create(['location_id' => $this->location->id, 'is_demo' => false]);

        $this->actingAs($this->admin())
            ->post("/admin/prices/{$plan->id}/duplicate", ['location_id' => $demoLocation->id])
            ->assertSessionHasErrors('location_id');

        $this->actingAs($this->admin())
            ->post("/admin/prices/{$plan->id}/duplicate", ['location_id' => 99999])
            ->assertSessionHasErrors('location_id');

        $this->assertDatabaseCount('price_plans', 1);
    }

    public function test_admin_can_delete_a_plan(): void
    {
        $plan = PricePlan::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/admin/prices/{$plan->id}")
            ->assertRedirect('/admin/prices');

        $this->assertModelMissing($plan);
        $this->assertTrue(ActivityLog::query()->where('action', 'content.deleted')->exists());
    }
}
