<?php

namespace App\Services\Translation;

use App\Contracts\TranslationProvider;
use App\Enums\TranslationStatus;
use App\Jobs\TranslateContentJob;
use App\Models\Concerns\HasTranslationReview;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * English translation workflow (ARCHITECTURE.md "Translation workflow").
 *
 * - SR changed, EN not edited: needs_translation, and a TranslateContentJob is
 *   queued when a provider is configured (the job writes machine_draft).
 * - EN edited and confirmed by the editor: approved (+ reviewer and time).
 * - EN edited without confirmation: needs_review.
 *
 * Nothing in this workflow ever sets `approved` without an explicit human confirmation.
 */
class TranslationWorkflow
{
    /** Fields that are never machine translated (EN slugs are edited by people). */
    public const EXCLUDED_FROM_MACHINE = ['slug'];

    public function __construct(
        private readonly TranslationProvider $provider,
        private readonly string $sourceLocale = 'sr',
        private readonly string $targetLocale = 'en',
    ) {}

    /**
     * Compare dirty translatable attributes with their original values.
     * Call before saving.
     *
     * @return array{source: list<string>, englishEdited: bool}
     */
    public function detectChanges(Model $model): array
    {
        $this->assertSupported($model);

        $source = [];
        $englishEdited = false;

        foreach ($model->getTranslatableAttributes() as $field) {
            if (! $model->isDirty($field)) {
                continue;
            }

            $raw = $model->getRawOriginal($field);
            $old = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
            $new = $model->getTranslations($field);

            if (($old[$this->sourceLocale] ?? null) !== ($new[$this->sourceLocale] ?? null)) {
                $source[] = $field;
            }

            if (($old[$this->targetLocale] ?? null) !== ($new[$this->targetLocale] ?? null)) {
                $englishEdited = true;
            }
        }

        return ['source' => $source, 'englishEdited' => $englishEdited];
    }

    /**
     * Convenience for admin controllers: detect changes, save in a transaction,
     * then apply the workflow.
     */
    public function persist(Model $model, bool $englishConfirmed = false, ?User $reviewer = null): TranslationStatus
    {
        $changes = $this->detectChanges($model);
        $isNew = ! $model->exists;

        DB::transaction(fn () => $model->save());

        // A brand-new record with both languages typed in counts as "EN edited".
        $englishEdited = $changes['englishEdited'] || ($isNew && $englishConfirmed);

        return $this->afterSave($model, $changes['source'], $englishEdited, $englishConfirmed, $reviewer);
    }

    /**
     * @param  list<string>  $changedSourceFields  translatable fields whose SR text changed
     */
    public function afterSave(
        Model $model,
        array $changedSourceFields,
        bool $englishEdited,
        bool $englishConfirmed,
        ?User $reviewer = null,
    ): TranslationStatus {
        $this->assertSupported($model);

        $changedSourceFields = array_values(array_intersect($changedSourceFields, $model->getTranslatableAttributes()));

        if ($englishEdited && $englishConfirmed) {
            $this->mark($model, TranslationStatus::Approved, $reviewer);

            return TranslationStatus::Approved;
        }

        if ($englishEdited) {
            $this->mark($model, TranslationStatus::NeedsReview, null);

            return TranslationStatus::NeedsReview;
        }

        if ($changedSourceFields !== []) {
            $this->mark($model, TranslationStatus::NeedsTranslation, null);

            $machineFields = array_values(array_diff($changedSourceFields, self::EXCLUDED_FROM_MACHINE));

            if ($machineFields !== [] && $this->provider->isConfigured()) {
                TranslateContentJob::dispatch($model::class, $model->getKey(), $machineFields)->afterCommit();
            }

            return TranslationStatus::NeedsTranslation;
        }

        return $model->translation_status ?? TranslationStatus::NeedsTranslation;
    }

    /**
     * Serbian source texts for the given fields, flattened (lists use dot keys
     * such as "highlights.0.title"). Empty strings are skipped.
     *
     * @param  list<string>  $fields
     * @return array<string, string>
     */
    public function sourceTexts(Model $model, array $fields): array
    {
        $texts = [];

        foreach ($fields as $field) {
            if (! $model->isTranslatableAttribute($field) || in_array($field, self::EXCLUDED_FROM_MACHINE, true)) {
                continue;
            }

            $value = $model->getTranslation($field, $this->sourceLocale, false);

            if (is_array($value)) {
                foreach (Arr::dot($value) as $path => $leaf) {
                    if (is_string($leaf) && trim($leaf) !== '') {
                        $texts[$field.'.'.$path] = $leaf;
                    }
                }
            } elseif (is_string($value) && trim($value) !== '') {
                $texts[$field] = $value;
            }
        }

        return $texts;
    }

    /**
     * Write provider output as English drafts and set machine_draft.
     * Structured (list) fields keep the Serbian structure with translated leaves.
     *
     * @param  array<string, string>  $translated  output of sourceTexts() keys
     */
    public function applyMachineDraft(Model $model, array $translated): void
    {
        $this->assertSupported($model);

        // Scalar fields use the path '' ("title"), list fields a dot path ("highlights.0.title").
        $byField = [];
        foreach ($translated as $key => $text) {
            [$field, $path] = array_pad(explode('.', (string) $key, 2), 2, '');
            $byField[$field][$path] = $text;
        }

        foreach ($byField as $field => $values) {
            if (! $model->isTranslatableAttribute($field)) {
                continue;
            }

            if (array_key_exists('', $values)) {
                $model->setTranslation($field, $this->targetLocale, (string) $values['']);

                continue;
            }

            $sourceValue = $model->getTranslation($field, $this->sourceLocale, false);
            $structure = is_array($sourceValue) ? Arr::dot($sourceValue) : [];

            foreach ($values as $path => $text) {
                $structure[$path] = $text;
            }

            $model->setTranslation($field, $this->targetLocale, Arr::undot($structure));
        }

        $model->forceFill([
            'translation_status' => TranslationStatus::MachineDraft,
            'translation_reviewed_at' => null,
            'translation_reviewed_by' => null,
        ])->save();
    }

    /**
     * Explicit human approval of the current English text (e.g. "Odobri prevod" button).
     */
    public function approve(Model $model, User $reviewer): void
    {
        $this->assertSupported($model);
        $this->mark($model, TranslationStatus::Approved, $reviewer);
    }

    private function mark(Model $model, TranslationStatus $status, ?User $reviewer): void
    {
        $approved = $status === TranslationStatus::Approved;

        $model->forceFill([
            'translation_status' => $status,
            'translation_reviewed_at' => $approved ? now() : null,
            'translation_reviewed_by' => $approved ? $reviewer?->getKey() : null,
        ])->save();
    }

    private function assertSupported(Model $model): void
    {
        if (! in_array(HasTranslationReview::class, class_uses_recursive($model), true)
            || ! method_exists($model, 'getTranslatableAttributes')) {
            throw new InvalidArgumentException(class_basename($model).' does not support the translation workflow.');
        }
    }
}
