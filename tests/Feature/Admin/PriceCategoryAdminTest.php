<?php

namespace Tests\Feature\Admin;

use App\Models\PriceCategory;
use App\Models\PricePlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PriceCategoryAdminTest extends TestCase
{
    use RefreshDatabase;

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
            'slug' => 'clanarine',
            'name' => ['sr' => 'Članarine', 'en' => 'Memberships'],
            'description' => ['sr' => 'Mesečne i godišnje', 'en' => 'Monthly and yearly'],
            'sort_order' => 1,
        ], $overrides);
    }

    public function test_guests_are_redirected(): void
    {
        $this->get('/admin/price-categories')->assertRedirect('/admin/login');
        $this->post('/admin/price-categories', $this->payload())->assertRedirect('/admin/login');
        $this->assertDatabaseCount('price_categories', 0);
    }

    public function test_index_lists_categories_with_plan_counts(): void
    {
        $category = PriceCategory::factory()->create();
        PricePlan::factory()->count(2)->create(['price_category_id' => $category->id]);

        $this->actingAs($this->admin())
            ->get('/admin/price-categories')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/prices/Categories')
                ->where('categories.0.plans_count', 2));
    }

    public function test_store_and_update(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/price-categories', $this->payload())
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/price-categories');

        $category = PriceCategory::query()->sole();
        $this->assertSame('Memberships', $category->getTranslation('name', 'en'));

        $this->actingAs($this->admin())
            ->put("/admin/price-categories/{$category->id}", $this->payload(['name' => ['sr' => 'Paketi', 'en' => 'Packages']]))
            ->assertSessionHasNoErrors();

        $this->assertSame('Paketi', $category->fresh()->getTranslation('name', 'sr'));
    }

    public function test_validation_requires_both_languages_and_a_unique_clean_slug(): void
    {
        PriceCategory::factory()->create(['slug' => 'zauzet']);

        $this->actingAs($this->admin())
            ->post('/admin/price-categories', $this->payload(['slug' => 'zauzet', 'name' => ['en' => '']]))
            ->assertSessionHasErrors(['slug', 'name.en']);

        $this->actingAs($this->admin())
            ->post('/admin/price-categories', $this->payload(['slug' => 'Članarine 2']))
            ->assertSessionHasErrors(['slug']);

        $this->assertDatabaseCount('price_categories', 1);
    }

    public function test_delete_is_blocked_while_plans_exist(): void
    {
        $category = PriceCategory::factory()->create();
        PricePlan::factory()->create(['price_category_id' => $category->id]);

        $this->actingAs($this->admin())
            ->delete("/admin/price-categories/{$category->id}")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertModelExists($category);
    }

    public function test_empty_category_can_be_deleted(): void
    {
        $category = PriceCategory::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/admin/price-categories/{$category->id}")
            ->assertRedirect('/admin/price-categories')
            ->assertSessionHas('success');

        $this->assertModelMissing($category);
    }
}
