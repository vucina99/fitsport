<?php

namespace Tests\Feature\Admin;

use App\Enums\TranslationStatus;
use App\Models\ActivityLog;
use App\Models\Location;
use App\Models\OpeningHour;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpeningHoursAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /**
     * @param  array<int, array<string, mixed>>  $overrides  keyed by day (1-7)
     * @return array{hours: list<array<string, mixed>>}
     */
    private function week(array $overrides = []): array
    {
        $hours = [];
        foreach (range(1, 7) as $day) {
            $hours[] = array_merge([
                'day_of_week' => $day,
                'is_closed' => false,
                'opens_at' => $day === 7 ? '09:00' : '06:00',
                'closes_at' => $day === 7 ? '15:00' : '23:00',
                'note' => ['sr' => '', 'en' => ''],
            ], $overrides[$day] ?? []);
        }

        return ['hours' => $hours];
    }

    public function test_guests_cannot_update_hours(): void
    {
        $location = Location::factory()->create();

        $this->put("/admin/locations/{$location->slug}/hours", $this->week())->assertRedirect('/admin/login');
        $this->assertDatabaseCount('opening_hours', 0);
    }

    public function test_admin_saves_all_seven_days(): void
    {
        $location = Location::factory()->create();
        OpeningHour::factory()->create(['location_id' => $location->id, 'day_of_week' => 1, 'opens_at' => '07:00', 'closes_at' => '20:00']);

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}/hours", $this->week([
                7 => ['is_closed' => true, 'opens_at' => null, 'closes_at' => null, 'note' => ['sr' => 'Praznik', 'en' => 'Holiday']],
            ]))
            ->assertRedirect("/admin/locations/{$location->slug}/edit")
            ->assertSessionHas('success');

        $hours = $location->openingHours()->get();
        $this->assertCount(7, $hours);
        $this->assertSame('06:00', $hours[0]->opensAtShort());
        $this->assertTrue($hours[6]->is_closed);
        $this->assertNull($hours[6]->opens_at);
        $this->assertSame('Holiday', $hours[6]->getTranslation('note', 'en'));
        $this->assertTrue(ActivityLog::query()->where('action', 'location.hours_updated')->exists());
    }

    public function test_invalid_times_are_rejected_and_nothing_is_saved(): void
    {
        $location = Location::factory()->create();
        OpeningHour::factory()->create(['location_id' => $location->id, 'day_of_week' => 1, 'opens_at' => '07:00', 'closes_at' => '20:00']);

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}/hours", $this->week([
                2 => ['opens_at' => '25:00'],
                3 => ['opens_at' => '22:00', 'closes_at' => '08:00'],
                4 => ['opens_at' => null],
            ]))
            ->assertSessionHasErrors(['hours.1.opens_at', 'hours.3.opens_at']);

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}/hours", $this->week([
                3 => ['opens_at' => '22:00', 'closes_at' => '08:00'],
            ]))
            ->assertSessionHasErrors(['hours.2.closes_at']);

        // Day 1 keeps its old value: the whole week is validated before anything is written.
        $this->assertSame(1, $location->openingHours()->count());
        $this->assertSame('07:00', $location->openingHours()->first()->opensAtShort());
    }

    public function test_closed_day_needs_no_times_but_open_day_does(): void
    {
        $location = Location::factory()->create();

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}/hours", $this->week([5 => ['is_closed' => false, 'opens_at' => '', 'closes_at' => '']]))
            ->assertSessionHasErrors(['hours.4.opens_at', 'hours.4.closes_at']);

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}/hours", $this->week([5 => ['is_closed' => true, 'opens_at' => '', 'closes_at' => '']]))
            ->assertSessionHasNoErrors();

        $this->assertTrue($location->openingHours()->where('day_of_week', 5)->sole()->is_closed);
    }

    public function test_week_must_have_seven_distinct_days(): void
    {
        $location = Location::factory()->create();
        $payload = $this->week();
        $payload['hours'][6]['day_of_week'] = 1;

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}/hours", $payload)
            ->assertSessionHasErrors('hours.6.day_of_week');

        $payload['hours'] = array_slice($payload['hours'], 0, 5);
        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}/hours", $payload)
            ->assertSessionHasErrors('hours');

        $this->assertDatabaseCount('opening_hours', 0);
    }

    public function test_changed_serbian_note_sends_location_translation_back(): void
    {
        $location = Location::factory()->approved()->create();

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}/hours", $this->week([6 => ['note' => ['sr' => 'Skraćeno radno vreme', 'en' => '']]]))
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'engleski prevod lokacije čeka proveru'));

        $this->assertSame(TranslationStatus::NeedsTranslation, $location->refresh()->translation_status);
    }

    public function test_unchanged_notes_keep_approved_translation(): void
    {
        $location = Location::factory()->approved()->create();

        $this->actingAs($this->admin())
            ->put("/admin/locations/{$location->slug}/hours", $this->week())
            ->assertSessionHasNoErrors();

        $this->assertSame(TranslationStatus::Approved, $location->refresh()->translation_status);
    }
}
