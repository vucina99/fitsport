<?php

namespace App\Jobs;

use App\Contracts\TranslationProvider;
use App\Enums\TranslationStatus;
use App\Models\Concerns\HasTranslationReview;
use App\Services\Translation\TranslationWorkflow;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * Writes English machine drafts for changed Serbian fields and sets
 * translation_status = machine_draft. Never approves. Skips the write when an
 * editor has touched the translation since the job was queued. Logs never
 * contain content bodies.
 */
class TranslateContentJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> seconds */
    public array $backoff = [30, 120, 600];

    public int $timeout = 120;

    /**
     * @param  class-string<Model>  $modelClass
     * @param  list<string>  $fields
     */
    public function __construct(
        public readonly string $modelClass,
        public readonly int|string $modelId,
        public readonly array $fields,
    ) {
        if (! is_subclass_of($modelClass, Model::class)
            || ! in_array(HasTranslationReview::class, class_uses_recursive($modelClass), true)) {
            throw new InvalidArgumentException('Unsupported model for translation.');
        }
    }

    public function handle(TranslationProvider $provider, TranslationWorkflow $workflow): void
    {
        if (! $provider->isConfigured()) {
            return; // status stays needs_translation
        }

        $model = $this->freshModel();

        if ($model === null || ! $this->stillNeedsTranslation($model)) {
            return;
        }

        $texts = $workflow->sourceTexts($model, $this->fields);

        if ($texts === []) {
            return;
        }

        $translated = $provider->translate($texts, config('fitsport.source_locale', 'sr'), config('fitsport.target_locale', 'en'));

        // The provider call can take a while; re-check that no editor intervened.
        $model = $this->freshModel();

        if ($model === null || ! $this->stillNeedsTranslation($model)) {
            return;
        }

        $workflow->applyMachineDraft($model, array_intersect_key($translated, $texts));

        Log::info('Machine translation draft written.', $this->logContext());
    }

    public function failed(?Throwable $exception): void
    {
        Log::warning('Machine translation failed; content stays needs_translation.', $this->logContext() + [
            'exception' => $exception ? $exception::class : null,
            'reason' => $exception ? mb_strimwidth($exception->getMessage(), 0, 200) : null,
        ]);
    }

    private function freshModel(): ?Model
    {
        /** @var class-string<Model> $class */
        $class = $this->modelClass;

        return $class::query()->find($this->modelId);
    }

    private function stillNeedsTranslation(Model $model): bool
    {
        return $model->translation_status === TranslationStatus::NeedsTranslation;
    }

    /**
     * @return array<string, mixed>
     */
    private function logContext(): array
    {
        return [
            'model' => class_basename($this->modelClass),
            'id' => $this->modelId,
            'fields' => $this->fields,
        ];
    }
}
