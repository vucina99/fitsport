<?php

namespace Tests\Unit\Translation;

use App\Contracts\TranslationProvider;
use App\Enums\TranslationStatus;
use App\Jobs\TranslateContentJob;
use App\Models\ContactMessage;
use App\Models\NewsPost;
use App\Services\Translation\TranslationException;
use App\Services\Translation\TranslationWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Tests\TestCase;

class TranslateContentJobTest extends TestCase
{
    use RefreshDatabase;

    private function run_job(NewsPost $post, FakeTranslationProvider $provider, array $fields = ['title', 'body']): void
    {
        (new TranslateContentJob(NewsPost::class, $post->id, $fields))->handle($provider, new TranslationWorkflow($provider));
    }

    public function test_writes_english_drafts_and_sets_machine_draft(): void
    {
        $post = NewsPost::factory()->create([
            'title' => ['sr' => 'Nova grupa', 'en' => 'Old'],
            'body' => ['sr' => '<p>Tekst</p>', 'en' => '<p>Old</p>'],
            'translation_status' => TranslationStatus::NeedsTranslation,
        ]);
        $provider = new FakeTranslationProvider;

        $this->run_job($post, $provider);

        $post->refresh();
        $this->assertSame('[EN] Nova grupa', $post->getTranslation('title', 'en'));
        $this->assertSame('[EN] <p>Tekst</p>', $post->getTranslation('body', 'en'));
        $this->assertSame(TranslationStatus::MachineDraft, $post->translation_status);
        $this->assertNull($post->translation_reviewed_by);
        $this->assertSame([['texts' => ['title' => 'Nova grupa', 'body' => '<p>Tekst</p>'], 'from' => 'sr', 'to' => 'en']], $provider->calls);
    }

    public function test_never_sets_approved(): void
    {
        $post = NewsPost::factory()->create(['translation_status' => TranslationStatus::NeedsTranslation]);

        $this->run_job($post, new FakeTranslationProvider);

        $this->assertNotSame(TranslationStatus::Approved, $post->fresh()->translation_status);
    }

    public function test_skips_when_editor_already_reviewed(): void
    {
        $post = NewsPost::factory()->create([
            'title' => ['sr' => 'Naslov', 'en' => 'Human title'],
            'translation_status' => TranslationStatus::Approved,
        ]);
        $provider = new FakeTranslationProvider;

        $this->run_job($post, $provider);

        $this->assertSame('Human title', $post->fresh()->getTranslation('title', 'en'));
        $this->assertSame(TranslationStatus::Approved, $post->fresh()->translation_status);
        $this->assertSame([], $provider->calls);
    }

    public function test_skips_when_provider_not_configured(): void
    {
        $post = NewsPost::factory()->create(['translation_status' => TranslationStatus::NeedsTranslation]);
        $provider = new FakeTranslationProvider(configured: false);

        $this->run_job($post, $provider);

        $this->assertSame(TranslationStatus::NeedsTranslation, $post->fresh()->translation_status);
        $this->assertSame([], $provider->calls);
    }

    public function test_missing_model_is_a_no_op(): void
    {
        $provider = new FakeTranslationProvider;

        (new TranslateContentJob(NewsPost::class, 999, ['title']))->handle($provider, new TranslationWorkflow($provider));

        $this->assertSame([], $provider->calls);
    }

    public function test_provider_failure_bubbles_for_retry_and_keeps_status(): void
    {
        $post = NewsPost::factory()->create(['translation_status' => TranslationStatus::NeedsTranslation]);

        try {
            $this->run_job($post, new FakeTranslationProvider(fail: true));
            $this->fail('Expected exception');
        } catch (TranslationException) {
            // retried by the queue
        }

        $this->assertSame(TranslationStatus::NeedsTranslation, $post->fresh()->translation_status);
    }

    public function test_failed_logs_metadata_without_content(): void
    {
        Log::spy();
        $job = new TranslateContentJob(NewsPost::class, 5, ['title']);

        $job->failed(new TranslationException('Anthropic request failed: RateLimitError'));

        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) {
            return $context['model'] === 'NewsPost'
                && $context['id'] === 5
                && $context['fields'] === ['title']
                && $context['exception'] === TranslationException::class
                && ! array_key_exists('texts', $context);
        });
    }

    public function test_retry_configuration(): void
    {
        $job = new TranslateContentJob(NewsPost::class, 1, ['title']);

        $this->assertSame(3, $job->tries);
        $this->assertSame([30, 120, 600], $job->backoff);
    }

    public function test_rejects_models_without_translation_workflow(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TranslateContentJob(ContactMessage::class, 1, ['message']);
    }

    public function test_dispatched_job_runs_end_to_end_on_sync_queue(): void
    {
        $this->app->instance(TranslationProvider::class, new FakeTranslationProvider);
        $post = NewsPost::factory()->approved()->create(['title' => ['sr' => 'Staro', 'en' => 'Old']]);
        $post->setTranslation('title', 'sr', 'Novo');

        app(TranslationWorkflow::class)->persist($post);

        $this->assertSame('[EN] Novo', $post->fresh()->getTranslation('title', 'en'));
        $this->assertSame(TranslationStatus::MachineDraft, $post->fresh()->translation_status);
    }
}
