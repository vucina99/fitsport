<?php

namespace Tests\Unit\Translation;

use App\Contracts\TranslationProvider;
use App\Enums\TranslationStatus;
use App\Jobs\TranslateContentJob;
use App\Models\ContactMessage;
use App\Models\NewsPost;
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
        $post = NewsPost::factory()->approved()->create();

        $status = $this->workflow(new FakeTranslationProvider)->afterSave($post, ['title', 'body'], false, false);

        $this->assertSame(TranslationStatus::NeedsTranslation, $status);
        $this->assertSame(TranslationStatus::NeedsTranslation, $post->fresh()->translation_status);
        $this->assertNull($post->fresh()->translation_reviewed_at);
        Queue::assertPushed(TranslateContentJob::class, fn (TranslateContentJob $job) => $job->modelClass === NewsPost::class
            && $job->modelId === $post->id
            && $job->fields === ['title', 'body']);
    }

    public function test_provider_not_configured_marks_needs_translation_without_dispatch(): void
    {
        Queue::fake();
        $post = NewsPost::factory()->approved()->create();

        $status = $this->workflow(new NullTranslationProvider)->afterSave($post, ['title'], false, false);

        $this->assertSame(TranslationStatus::NeedsTranslation, $status);
        $this->assertSame(TranslationStatus::NeedsTranslation, $post->fresh()->translation_status);
        Queue::assertNothingPushed();
    }

    public function test_english_edited_and_confirmed_is_approved_with_reviewer(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $post = NewsPost::factory()->create(['translation_status' => TranslationStatus::MachineDraft]);

        $status = $this->workflow(new FakeTranslationProvider)->afterSave($post, ['title'], true, true, $user);

        $post->refresh();
        $this->assertSame(TranslationStatus::Approved, $status);
        $this->assertSame(TranslationStatus::Approved, $post->translation_status);
        $this->assertSame($user->id, $post->translation_reviewed_by);
        $this->assertNotNull($post->translation_reviewed_at);
        Queue::assertNothingPushed();
    }

    public function test_english_edited_without_confirmation_needs_review(): void
    {
        Queue::fake();
        $post = NewsPost::factory()->approved()->create();

        $status = $this->workflow(new FakeTranslationProvider)->afterSave($post, [], true, false);

        $this->assertSame(TranslationStatus::NeedsReview, $status);
        $this->assertSame(TranslationStatus::NeedsReview, $post->fresh()->translation_status);
        $this->assertNull($post->fresh()->translation_reviewed_by);
        Queue::assertNothingPushed();
    }

    public function test_confirmation_without_english_edit_never_approves(): void
    {
        Queue::fake();
        $post = NewsPost::factory()->create(['translation_status' => TranslationStatus::MachineDraft]);

        $status = $this->workflow(new FakeTranslationProvider)->afterSave($post, ['title'], false, true);

        $this->assertSame(TranslationStatus::NeedsTranslation, $status);
    }

    public function test_no_changes_keep_existing_status(): void
    {
        Queue::fake();
        $post = NewsPost::factory()->approved()->create();

        $status = $this->workflow(new FakeTranslationProvider)->afterSave($post, [], false, false);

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
        $post = NewsPost::factory()->approved()->create();

        $status = $this->workflow(new FakeTranslationProvider)->afterSave($post, ['status', 'key'], false, false);

        $this->assertSame(TranslationStatus::Approved, $status);
        Queue::assertNothingPushed();
    }

    public function test_models_without_workflow_are_rejected(): void
    {
        $message = ContactMessage::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->workflow(new FakeTranslationProvider)->afterSave($message, ['message'], false, false);
    }

    public function test_detect_changes_distinguishes_source_and_english(): void
    {
        $post = NewsPost::factory()->create();
        $workflow = $this->workflow(new FakeTranslationProvider);

        $post->setTranslation('title', 'sr', 'Novi naslov');
        $this->assertSame(['source' => ['title'], 'englishEdited' => false], $workflow->detectChanges($post));

        $post->save();
        $post->setTranslation('excerpt', 'en', 'New excerpt');
        $this->assertSame(['source' => [], 'englishEdited' => true], $workflow->detectChanges($post));
    }

    public function test_persist_saves_and_applies_workflow(): void
    {
        Queue::fake();
        $post = NewsPost::factory()->approved()->create();
        $post->setTranslation('title', 'sr', 'Izmenjen naslov');

        $status = $this->workflow(new FakeTranslationProvider)->persist($post);

        $this->assertSame(TranslationStatus::NeedsTranslation, $status);
        $this->assertSame('Izmenjen naslov', $post->fresh()->getTranslation('title', 'sr'));
        Queue::assertPushed(TranslateContentJob::class);
    }

    public function test_source_texts_skip_slugs_empty_values_and_unknown_fields(): void
    {
        $post = NewsPost::factory()->create([
            'title' => ['sr' => 'Novi termin', 'en' => 'Old'],
            'excerpt' => ['sr' => '   ', 'en' => ''],
            'seo_title' => null,
        ]);

        $texts = $this->workflow(new FakeTranslationProvider)->sourceTexts($post, ['slug', 'title', 'excerpt', 'seo_title', 'status']);

        $this->assertSame(['title' => 'Novi termin'], $texts);
    }

    public function test_apply_machine_draft_writes_english_and_keeps_serbian(): void
    {
        $reviewer = User::factory()->create();
        $post = NewsPost::factory()->create([
            'title' => ['sr' => 'Novi termin', 'en' => 'Old'],
            'body' => ['sr' => '<p>Tekst</p>', 'en' => '<p>Old</p>'],
            'translation_status' => TranslationStatus::NeedsTranslation,
            'translation_reviewed_by' => $reviewer->id,
        ]);
        $workflow = $this->workflow(new FakeTranslationProvider);

        $texts = $workflow->sourceTexts($post, ['title', 'body']);
        $workflow->applyMachineDraft($post, (new FakeTranslationProvider)->translate($texts, 'sr', 'en') + ['unknown' => 'x']);
        $post->refresh();

        $this->assertSame('[EN] Novi termin', $post->getTranslation('title', 'en'));
        $this->assertSame('[EN] <p>Tekst</p>', $post->getTranslation('body', 'en'));
        $this->assertSame('Novi termin', $post->getTranslation('title', 'sr'));
        $this->assertSame(TranslationStatus::MachineDraft, $post->translation_status);
        $this->assertNull($post->translation_reviewed_by);
        $this->assertNull($post->translation_reviewed_at);
    }

    public function test_approve_records_the_reviewer(): void
    {
        $reviewer = User::factory()->create();
        $post = NewsPost::factory()->create(['translation_status' => TranslationStatus::MachineDraft]);

        $this->workflow(new FakeTranslationProvider)->approve($post, $reviewer);

        $this->assertTrue($post->fresh()->isTranslationApproved());
        $this->assertSame($reviewer->id, $post->fresh()->translation_reviewed_by);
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
