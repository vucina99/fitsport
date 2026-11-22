<?php

namespace Tests\Unit\Translation;

use App\Contracts\TranslationProvider;
use App\Enums\TranslationStatus;
use App\Jobs\TranslateContentJob;
use App\Models\Location;
use App\Models\NewsPost;
use App\Models\OpeningHour;
use App\Models\Page;
use App\Models\User;
use App\Services\Translation\AnthropicTranslationProvider;
use App\Services\Translation\NullTranslationProvider;
use App\Services\Translation\TranslationWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use Tests\TestCase;

class TranslationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function workflow(TranslationProvider $provider): TranslationWorkflow
    {
        return new TranslationWorkflow($provider);
    }

    public function test_source_change_without_english_edit_marks_needs_translation_and_dispatches_job(): void
    {
        Queue::fake();
        $page = Page::factory()->approved()->create();

        $status = $this->workflow(new FakeTranslationProvider)->afterSave($page, ['title', 'body'], false, false);

        $this->assertSame(TranslationStatus::NeedsTranslation, $status);
        $this->assertSame(TranslationStatus::NeedsTranslation, $page->fresh()->translation_status);
        $this->assertNull($page->fresh()->translation_reviewed_at);
        Queue::assertPushed(TranslateContentJob::class, fn (TranslateContentJob $job) => $job->modelClass === Page::class
            && $job->modelId === $page->id
            && $job->fields === ['title', 'body']);
    }

    public function test_provider_not_configured_marks_needs_translation_without_dispatch(): void
    {
        Queue::fake();
        $page = Page::factory()->approved()->create();

        $status = $this->workflow(new NullTranslationProvider)->afterSave($page, ['title'], false, false);

        $this->assertSame(TranslationStatus::NeedsTranslation, $status);
        $this->assertSame(TranslationStatus::NeedsTranslation, $page->fresh()->translation_status);
        Queue::assertNothingPushed();
    }

    public function test_english_edited_and_confirmed_is_approved_with_reviewer(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $page = Page::factory()->create(['translation_status' => TranslationStatus::MachineDraft]);

        $status = $this->workflow(new FakeTranslationProvider)->afterSave($page, ['title'], true, true, $user);

        $page->refresh();
        $this->assertSame(TranslationStatus::Approved, $status);
        $this->assertSame(TranslationStatus::Approved, $page->translation_status);
        $this->assertSame($user->id, $page->translation_reviewed_by);
        $this->assertNotNull($page->translation_reviewed_at);
        Queue::assertNothingPushed();
    }

    public function test_english_edited_without_confirmation_needs_review(): void
    {
        Queue::fake();
        $page = Page::factory()->approved()->create();

        $status = $this->workflow(new FakeTranslationProvider)->afterSave($page, [], true, false);

        $this->assertSame(TranslationStatus::NeedsReview, $status);
        $this->assertSame(TranslationStatus::NeedsReview, $page->fresh()->translation_status);
        $this->assertNull($page->fresh()->translation_reviewed_by);
        Queue::assertNothingPushed();
    }

    public function test_confirmation_without_english_edit_never_approves(): void
    {
        Queue::fake();
        $page = Page::factory()->create(['translation_status' => TranslationStatus::MachineDraft]);

        $status = $this->workflow(new FakeTranslationProvider)->afterSave($page, ['title'], false, true);

        $this->assertSame(TranslationStatus::NeedsTranslation, $status);
    }

    public function test_no_changes_keep_existing_status(): void
    {
        Queue::fake();
        $page = Page::factory()->approved()->create();

        $status = $this->workflow(new FakeTranslationProvider)->afterSave($page, [], false, false);

        $this->assertSame(TranslationStatus::Approved, $status);
        Queue::assertNothingPushed();
    }

    public function test_slug_only_changes_are_not_machine_translated(): void
    {
        Queue::fake();
        $post = NewsPost::factory()->approved()->create();

        $status = $this->workflow(new FakeTranslationProvider)->afterSave($post, ['slug'], false, false);

        $this->assertSame(TranslationStatus::NeedsTranslation, $status);
        Queue::assertNothingPushed();
    }

    public function test_unknown_fields_are_ignored(): void
    {
        Queue::fake();
        $page = Page::factory()->approved()->create();

        $status = $this->workflow(new FakeTranslationProvider)->afterSave($page, ['status', 'key'], false, false);

        $this->assertSame(TranslationStatus::Approved, $status);
        Queue::assertNothingPushed();
    }

    public function test_models_without_workflow_are_rejected(): void
    {
        $hour = OpeningHour::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->workflow(new FakeTranslationProvider)->afterSave($hour, ['note'], false, false);
    }

    public function test_detect_changes_distinguishes_source_and_english(): void
    {
        $page = Page::factory()->create();
        $workflow = $this->workflow(new FakeTranslationProvider);

        $page->setTranslation('title', 'sr', 'Novi naslov');
        $this->assertSame(['source' => ['title'], 'englishEdited' => false], $workflow->detectChanges($page));

        $page->save();
        $page->setTranslation('lead', 'en', 'New lead');
        $this->assertSame(['source' => [], 'englishEdited' => true], $workflow->detectChanges($page));
    }

    public function test_persist_saves_and_applies_workflow(): void
    {
        Queue::fake();
        $page = Page::factory()->approved()->create();
        $page->setTranslation('title', 'sr', 'Izmenjen naslov');

        $status = $this->workflow(new FakeTranslationProvider)->persist($page);

        $this->assertSame(TranslationStatus::NeedsTranslation, $status);
        $this->assertSame('Izmenjen naslov', $page->fresh()->getTranslation('title', 'sr'));
        Queue::assertPushed(TranslateContentJob::class);
    }

    public function test_apply_machine_draft_handles_scalar_and_list_fields(): void
    {
        $location = Location::factory()->create([
            'highlights' => ['sr' => [['title' => 'Parking', 'text' => 'Besplatan']], 'en' => []],
            'translation_status' => TranslationStatus::NeedsTranslation,
        ]);
        $workflow = $this->workflow(new FakeTranslationProvider);

        $texts = $workflow->sourceTexts($location, ['tagline', 'highlights']);
        $this->assertSame(['tagline' => 'Kratak opis', 'highlights.0.title' => 'Parking', 'highlights.0.text' => 'Besplatan'], $texts);

        $workflow->applyMachineDraft($location, (new FakeTranslationProvider)->translate($texts, 'sr', 'en'));
        $location->refresh();

        $this->assertSame('[EN] Kratak opis', $location->getTranslation('tagline', 'en'));
        $this->assertSame([['title' => '[EN] Parking', 'text' => '[EN] Besplatan']], $location->getTranslation('highlights', 'en'));
        $this->assertSame(TranslationStatus::MachineDraft, $location->translation_status);
        $this->assertSame('Kratak opis', $location->getTranslation('tagline', 'sr'));
    }

    public function test_container_binds_null_provider_by_default_and_anthropic_when_configured(): void
    {
        config(['fitsport.translation.provider' => 'null']);
        $this->assertInstanceOf(NullTranslationProvider::class, app(TranslationProvider::class));

        config(['fitsport.translation.provider' => 'anthropic', 'fitsport.translation.anthropic.api_key' => 'test-key']);
        $provider = app(TranslationProvider::class);
        $this->assertInstanceOf(AnthropicTranslationProvider::class, $provider);
        $this->assertTrue($provider->isConfigured());
    }
}
