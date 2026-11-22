<?php

namespace Tests\Feature\Admin;

use App\Enums\MediaCollection;
use App\Enums\TranslationStatus;
use App\Http\Controllers\Admin\TrainerController;
use App\Models\ClassSession;
use App\Models\Media;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TrainerAdminTest extends TestCase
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
            'name' => 'Marko Marković',
            'slug' => 'marko-markovic',
            'role' => ['sr' => 'Personalni trener', 'en' => 'Personal trainer'],
            'bio' => ['sr' => '<p>Biografija</p>', 'en' => '<p>Biography</p>'],
            'photo_media_id' => null,
            'is_demo' => false,
            'admin_note' => 'Saglasnost dobijena usmeno 20.11.2026.',
            'sort_order' => 0,
            'status' => 'draft',
            'english_confirmed' => false,
        ], $overrides);
    }

    public function test_guests_are_redirected(): void
    {
        $this->get('/admin/trainers')->assertRedirect('/admin/login');
        $this->post('/admin/trainers', $this->payload())->assertRedirect('/admin/login');
        $this->assertDatabaseCount('trainers', 0);
    }

    public function test_inactive_accounts_are_rejected(): void
    {
        $this->actingAs(User::factory()->inactive()->create())
            ->get('/admin/trainers')
            ->assertRedirect('/admin/login');
    }

    public function test_index_and_form_offer_only_trainer_photos(): void
    {
        Trainer::factory()->create(['name' => 'Ana Anić']);
        Media::factory()->create(['collection' => MediaCollection::Trainer]);
        Media::factory()->create(['collection' => MediaCollection::Gallery]);

        $this->actingAs($this->admin())->get('/admin/trainers?q=Ana')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/trainers/Index')->has('trainers.data', 1));

        $this->actingAs($this->admin())->get('/admin/trainers/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/trainers/Form')
                ->has('photos', 1)
                ->where('consentReminder', TrainerController::CONSENT_REMINDER));
    }

    public function test_store_persists_with_a_trainer_photo(): void
    {
        $photo = Media::factory()->create(['collection' => MediaCollection::Trainer]);

        $this->actingAs($this->admin())
            ->post('/admin/trainers', $this->payload(['photo_media_id' => $photo->id]))
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $trainer = Trainer::query()->sole();
        $this->assertSame('Marko Marković', $trainer->name);
        $this->assertSame($photo->id, $trainer->photo_media_id);
        $this->assertSame('Saglasnost dobijena usmeno 20.11.2026.', $trainer->admin_note);

        $this->actingAs($this->admin())->get("/admin/trainers/{$trainer->id}/edit")
            ->assertInertia(fn (Assert $page) => $page->where('trainer.photo_media_id', $photo->id));
    }

    public function test_photo_must_come_from_the_trainer_collection(): void
    {
        $gallery = Media::factory()->create(['collection' => MediaCollection::Gallery]);

        $this->actingAs($this->admin())
            ->post('/admin/trainers', $this->payload(['photo_media_id' => $gallery->id]))
            ->assertSessionHasErrors('photo_media_id');

        $this->actingAs($this->admin())
            ->post('/admin/trainers', $this->payload(['name' => '', 'slug' => 'Loš Slug']))
            ->assertSessionHasErrors(['name', 'slug']);

        $this->assertDatabaseCount('trainers', 0);
    }

    public function test_publishing_a_real_trainer_shows_the_consent_reminder(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/trainers', $this->payload(['status' => 'published', 'english_confirmed' => true]))
            ->assertSessionHas('success', fn (string $message) => str_contains($message, TrainerController::CONSENT_REMINDER));

        $trainer = Trainer::query()->sole();
        $this->assertSame('published', $trainer->status->value);
        $this->assertSame(TranslationStatus::Approved, $trainer->translation_status);
    }

    public function test_demo_trainer_publishes_without_the_reminder(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/trainers', $this->payload(['is_demo' => true, 'status' => 'published', 'english_confirmed' => true]))
            ->assertSessionHas('success', fn (string $message) => ! str_contains($message, 'saglasnost'));
    }

    public function test_publish_without_approved_english_stays_draft(): void
    {
        $this->actingAs($this->admin())
            ->post('/admin/trainers', $this->payload(['status' => 'published']))
            ->assertSessionHas('error');

        $this->assertSame('draft', Trainer::query()->sole()->status->value);
    }

    public function test_deleting_a_trainer_keeps_their_sessions(): void
    {
        $trainer = Trainer::factory()->create();
        $session = ClassSession::factory()->create(['trainer_id' => $trainer->id]);

        $this->actingAs($this->admin())
            ->delete("/admin/trainers/{$trainer->id}")
            ->assertRedirect('/admin/trainers');

        $this->assertModelMissing($trainer);
        $this->assertNull($session->fresh()->trainer_id);
    }
}
