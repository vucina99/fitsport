<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Publishing\PublishGuard;
use App\Services\Translation\TranslationWorkflow;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * One place for the CMS save rules shared by every content controller:
 *  1. save the record and run the English translation workflow,
 *  2. publish only when PublishGuard allows it (otherwise keep it as a draft and say why),
 *  3. write an activity log entry.
 */
class ContentEditor
{
    public function __construct(
        private readonly TranslationWorkflow $workflow,
        private readonly PublishGuard $guard,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @param  array<string, mixed>  $attributes  validated attributes, translatable ones as ['sr' => ..., 'en' => ...]
     * @param  string|null  $requestedStatus  'published', 'draft', 'scheduled' or null to keep the current status
     */
    public function save(
        Model $model,
        array $attributes,
        ?string $requestedStatus,
        bool $englishConfirmed,
        User $user,
        string $draftStatus = 'draft',
        bool $allowDemoPreview = false,
    ): SaveResult {
        return DB::transaction(function () use ($model, $attributes, $requestedStatus, $englishConfirmed, $user, $draftStatus, $allowDemoPreview) {
            $isNew = ! $model->exists;
            $previousStatus = $this->statusValue($model);

            // The editor confirmed the existing English text without changing it. If the
            // Serbian text changes in this same save, the workflow below sends it back to review.
            if (! $isNew && $englishConfirmed && method_exists($model, 'isTranslationApproved') && ! $model->isTranslationApproved()) {
                $this->workflow->approve($model, $user);
            }

            $model->fill($attributes);

            // A new record starts as a draft until the publish rules have been checked.
            if ($isNew && $model->isFillable('status')) {
                $model->setAttribute('status', $draftStatus);
            }

            $translation = $this->workflow->persist($model, $englishConfirmed, $user);
            $model->refresh();

            $message = null;
            $published = false;
            $wantsLive = in_array($requestedStatus, ['published', 'scheduled'], true);

            if ($requestedStatus !== null && $model->isFillable('status')) {
                if ($wantsLive && ! $this->guard->canPublish($model, $allowDemoPreview)) {
                    $message = 'Sačuvano kao nacrt. '.$this->guard->reason($model, $allowDemoPreview);
                    $model->setAttribute('status', $draftStatus);
                } else {
                    $model->setAttribute('status', $requestedStatus);
                    $published = $wantsLive;
                }
                $model->save();
            }

            $this->activity->log(
                $isNew ? 'content.created' : 'content.updated',
                $model,
                class_basename($model).' #'.$model->getKey(),
                [
                    'status_from' => $previousStatus,
                    'status_to' => $this->statusValue($model),
                    'translation' => $translation->value,
                ],
                $user,
            );

            return new SaveResult($model, $translation, $published, $message);
        });
    }

    private function statusValue(Model $model): ?string
    {
        $status = $model->getAttribute('status');

        return $status instanceof BackedEnum ? (string) $status->value : ($status !== null ? (string) $status : null);
    }
}
