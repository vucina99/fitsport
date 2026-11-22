<?php

namespace Tests\Unit\Translation;

use App\Contracts\TranslationProvider;
use App\Enums\TranslationStatus;
use App\Jobs\TranslateContentJob;
use App\Models\OpeningHour;
use App\Models\Page;
use App\Services\Translation\TranslationException;
use App\Services\Translation\TranslationWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Tests\TestCase;

class TranslateContentJobTest extends TestCase
{
    use RefreshDatabase;

    private function run_job(Page $page, FakeTranslationProvider $provider, array $fields = ['title', 'body']): void
    {
        (new TranslateContentJob(Page::class, $page->id, $fields))->handle($provider, new TranslationWorkflow($provider));
    }

    public function test_writes_english_drafts_and_sets_machine_draft(): void
    {
        $page = Page::factory()->create([
            'title' => ['sr' => 'Cenovnik', 'en' => 'Old'],
            'body' => ['sr' => '<p>Tekst</p>', 'en' => '<p>Old</p>'],
            'translation_status' => TranslationStatus::NeedsTranslation,
        ]);
        $provider = new FakeTranslationProvider;

        $this->run_job($page, $provider);

        $page->refresh();
        $this->assertSame('[EN] Cenovnik', $page->getTranslation('title', 'en'));
        $this->assertSame('[EN] <p>Tekst</p>', $page->getTranslation('body', 'en'));
        $this->assertSame(TranslationStatus::MachineDraft, $page->translation_status);
        $this->assertNull($page->translation_reviewed_by);
        $this->assertSame([['texts' => ['title' => 'Cenovnik', 'body' => '<p>Tekst</p>'], 'from' => 'sr', 'to' => 'en']], $provider->calls);
    }

    public function test_never_sets_approved(): void
    {
        $page = Page::factory()->create(['translation_status' => TranslationStatus::NeedsTranslation]);

        $this->run_job($page, new FakeTranslationProvider);

        $this->assertNotSame(TranslationStatus::Approved, $page->fresh()->translation_status);
    }

    public function test_skips_when_editor_already_reviewed(): void
    {
        $page = Page::factory()->create([
            'title' => ['sr' => 'Naslov', 'en' => 'Human title'],
            'translation_status' => TranslationStatus::Approved,
        ]);
        $provider = new FakeTranslationProvider;

        $this->run_job($page, $provider);

        $this->assertSame('Human title', $page->fresh()->getTranslation('title', 'en'));
        $this->assertSame(TranslationStatus::Approved, $page->fresh()->translation_status);
        $this->assertSame([], $provider->calls);
    }

    public function test_skips_when_provider_not_configured(): void
    {
        $page = Page::factory()->create(['translation_status' => TranslationStatus::NeedsTranslation]);
        $provider = new FakeTranslationProvider(configured: false);

        $this->run_job($page, $provider);

        $this->assertSame(TranslationStatus::NeedsTranslation, $page->fresh()->translation_status);
        $this->assertSame([], $provider->calls);
    }

    public function test_missing_model_is_a_no_op(): void
    {
        $provider = new FakeTranslationProvider;

        (new TranslateContentJob(Page::class, 999, ['title']))->handle($provider, new TranslationWorkflow($provider));

        $this->assertSame([], $provider->calls);
    }

    public function test_provider_failure_bubbles_for_retry_and_keeps_status(): void
    {
        $page = Page::factory()->create(['translation_status' => TranslationStatus::NeedsTranslation]);

        try {
            $this->run_job($page, new FakeTranslationProvider(fail: true));
            $this->fail('Expected exception');
        } catch (TranslationException) {
            // retried by the queue
        }

        $this->assertSame(TranslationStatus::NeedsTranslation, $page->fresh()->translation_status);
    }

    public function test_failed_logs_metadata_without_content(): void
    {
        Log::spy();
        $job = new TranslateContentJob(Page::class, 5, ['title']);

        $job->failed(new TranslationException('Anthropic request failed: RateLimitError'));

        Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) {
            return $context['model'] === 'Page'
                && $context['id'] === 5
                && $context['fields'] === ['title']
                && $context['exception'] === TranslationException::class
                && ! array_key_exists('texts', $context);
        });
    }

    public function test_retry_configuration(): void
    {
        $job = new TranslateContentJob(Page::class, 1, ['title']);

        $this->assertSame(3, $job->tries);
        $this->assertSame([30, 120, 600], $job->backoff);
    }

    public function test_rejects_models_without_translation_workflow(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new TranslateContentJob(OpeningHour::class, 1, ['note']);
    }

    public function test_dispatched_job_runs_end_to_end_on_sync_queue(): void
    {
        $this->app->instance(TranslationProvider::class, new FakeTranslationProvider);
        $page = Page::factory()->approved()->create(['title' => ['sr' => 'Staro', 'en' => 'Old']]);
        $page->setTranslation('title', 'sr', 'Novo');

        app(TranslationWorkflow::class)->persist($page);

        $this->assertSame('[EN] Novo', $page->fresh()->getTranslation('title', 'en'));
        $this->assertSame(TranslationStatus::MachineDraft, $page->fresh()->translation_status);
    }
}
