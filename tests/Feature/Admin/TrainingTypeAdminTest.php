<?php

namespace Tests\Feature\Admin;

use App\Enums\TranslationStatus;
use App\Models\ClassSession;
use App\Models\TrainingType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TrainingTypeAdminTest extends TestCase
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
            'slug' => 'funkcionalni-trening',
            'name' => ['sr' => 'Funkcionalni trening', 'en' => 'Functional training'],
            'summary' => ['sr' => 'Snaga i kondicija.', 'en' => 'Strength and conditioning.'],
            'description' => ['sr' => '<p>Opis <strong>programa</strong></p><script>alert(1)</script>', 'en' => '<p>Program description</p>'],
            'intensity' => 2,
            'duration_minutes' => 60,
            'is_demo' => false,
            'admin_note' => 'Opis potvrditi sa trenerom.',
            'sort_order' => 1,
            'status' => 'draft',
            'english_confirmed' => false,
        ], $overrides);
    }

    public function test_guests_are_redirected(): void
    {
        $this->get('/admin/training-types')->assertRedirect('/admin/login');
        $this->post('/admin/training-types', $this->payload())->assertRedirect('/admin/login');
        $this->assertDatabaseCount('training_types', 0);
    }

    public function test_inactive_accounts_are_rejected(): void
    {
        $this->actingAs(User::factory()->inactive()->create())
            ->get('/admin/training-types')
            ->assertRedirect('/admin/login');
    }

    public function test_index_and_forms_render(): void
    {
        $type = TrainingType::factory()->create(['name' => ['sr' => 'Pilates', 'en' => 'Pilates']]);
        ClassSession::factory()->create(['training_type_id' => $type->id]);

        $this->actingAs($this->admin())->get('/admin/training-types?q=Pila')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/training-types/Index')
                ->has('types.data', 1)
                ->where('types.data.0.sessions_count', 1));

        $this->actingAs($this->admin())->get('/admin/training-types/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/training-types/Form')->where('type', null));

        $this->actingAs($this->admin())->get("/admin/training-types/{$type->slug}/edit")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/training-types/Form')->where('type.id', $type->id));
    }

    public function test_store_persists_and_sanitizes_rich_text(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/training-types', $this->payload())
            ->assertRedirect('/admin/training-types/funkcionalni-trening/edit')
            ->assertSessionHasNoErrors();

        $type = TrainingType::query()->sole();
        $this->assertSame(60, $type->duration_minutes);
        $this->assertSame(2, $type->intensity);
        $this->assertSame('Opis potvrditi sa trenerom.', $type->admin_note);
        $this->assertStringNotContainsString('<script', $type->getTranslation('description', 'sr'));
        $this->assertStringContainsString('<strong>programa</strong>', $type->getTranslation('description', 'sr'));
        $this->assertSame('draft', $type->status->value);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, list<string>}>
     */
    public static function invalidPayloads(): iterable
    {
        yield 'duration too short' => [['duration_minutes' => 14], ['duration_minutes']];
        yield 'duration too long' => [['duration_minutes' => 241], ['duration_minutes']];
        yield 'intensity out of range' => [['intensity' => 4], ['intensity']];
        yield 'intensity zero' => [['intensity' => 0], ['intensity']];
        yield 'bad slug' => [['slug' => 'Funkcionalni Trening'], ['slug']];
        yield 'missing serbian name' => [['name' => ['sr' => '']], ['name.sr']];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  list<string>  $errors
     */
    #[DataProvider('invalidPayloads')]
    public function test_validation(array $overrides, array $errors): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/training-types', $this->payload($overrides))
            ->assertSessionHasErrors($errors);

        $this->assertDatabaseCount('training_types', 0);
    }

    public function test_duration_bounds_are_inclusive(): void
    {
        $this->actingAs($this->admin())->post('/admin/training-types', $this->payload(['slug' => 'kratki', 'duration_minutes' => 15]))->assertSessionHasNoErrors();
        $this->actingAs($this->admin())->post('/admin/training-types', $this->payload(['slug' => 'dugi', 'duration_minutes' => 240]))->assertSessionHasNoErrors();

        $this->assertDatabaseCount('training_types', 2);
    }

    public function test_slug_must_be_unique_but_may_stay_the_same_on_update(): void
    {
        $existing = TrainingType::factory()->create(['slug' => 'pilates']);
        $type = TrainingType::factory()->create(['slug' => 'joga']);

        $this->actingAs($this->admin())
            ->post('/admin/training-types', $this->payload(['slug' => 'pilates']))
            ->assertSessionHasErrors('slug');

        $this->actingAs($this->admin())
            ->put("/admin/training-types/{$type->slug}", $this->payload(['slug' => 'joga']))
            ->assertSessionHasNoErrors()
            ->assertRedirect('/admin/training-types/joga/edit');

        $this->assertModelExists($existing);
    }

    public function test_publish_requires_approved_english(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/training-types', $this->payload(['status' => 'published']))
            ->assertSessionHas('error');

        $this->assertSame('draft', TrainingType::query()->sole()->status->value);

        $this->actingAs($this->admin())
            ->post('/admin/training-types', $this->payload(['slug' => 'drugi', 'status' => 'published', 'english_confirmed' => true]))
            ->assertSessionHas('success');

        $type = TrainingType::query()->where('slug', 'drugi')->sole();
        $this->assertSame('published', $type->status->value);
        $this->assertSame(TranslationStatus::Approved, $type->translation_status);
    }

    public function test_editing_english_without_confirmation_needs_review(): void
    {
        $type = TrainingType::factory()->approved()->create(['slug' => 'joga']);

        $this->actingAs($this->admin())
            ->put("/admin/training-types/{$type->slug}", $this->payload([
                'slug' => 'joga',
                'name' => $type->getTranslations('name'),
                'summary' => ['sr' => $type->getTranslation('summary', 'sr'), 'en' => 'A new English summary'],
                'description' => $type->getTranslations('description'),
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(TranslationStatus::NeedsReview, $type->fresh()->translation_status);
    }

    public function test_delete_is_blocked_when_sessions_exist_and_draft_is_offered(): void
    {
        $type = TrainingType::factory()->published()->approved()->create();
        ClassSession::factory()->create(['training_type_id' => $type->id]);

        $this->actingAs($this->admin())
            ->delete("/admin/training-types/{$type->slug}")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertModelExists($type);
        $this->assertDatabaseCount('class_sessions', 1);

        $this->actingAs($this->admin())
            ->patch("/admin/training-types/{$type->slug}/draft")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('draft', $type->fresh()->status->value);
        $this->assertDatabaseCount('class_sessions', 1);
    }

    public function test_type_without_sessions_can_be_deleted(): void
    {
        $type = TrainingType::factory()->create();

        $this->actingAs($this->admin())
            ->delete("/admin/training-types/{$type->slug}")
            ->assertRedirect('/admin/training-types');

        $this->assertModelMissing($type);
    }
}
