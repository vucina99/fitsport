<?php

namespace App\Models\Concerns;

use App\Enums\TranslationStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * English translation review state (translation_status, translation_reviewed_at,
 * translation_reviewed_by). Serbian is always the source of truth; state changes
 * go through App\Services\Translation\TranslationWorkflow.
 */
trait HasTranslationReview
{
    public function initializeHasTranslationReview(): void
    {
        $this->mergeCasts([
            'translation_status' => TranslationStatus::class,
            'translation_reviewed_at' => 'datetime',
        ]);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function translationReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'translation_reviewed_by');
    }

    public function isTranslationApproved(): bool
    {
        return $this->translation_status === TranslationStatus::Approved;
    }

    #[Scope]
    protected function translationApproved(Builder $query): void
    {
        $query->where($query->qualifyColumn('translation_status'), TranslationStatus::Approved->value);
    }

    #[Scope]
    protected function translationPending(Builder $query): void
    {
        $query->where($query->qualifyColumn('translation_status'), '!=', TranslationStatus::Approved->value);
    }
}
