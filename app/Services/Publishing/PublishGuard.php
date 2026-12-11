<?php

namespace App\Services\Publishing;

use App\Models\Concerns\HasTranslationReview;
use Illuminate\Database\Eloquent\Model;

/**
 * Decides whether a record may be switched to status=published.
 *
 * Records with a translation workflow (news) need an approved English
 * translation. Enforced by ContentEditor and ContentPolicy::publish().
 */
class PublishGuard
{
    public function check(Model $model): PublishDecision
    {
        if ($this->usesTranslationReview($model) && ! $model->isTranslationApproved()) {
            return PublishDecision::deny('Engleski prevod nije odobren. Pregledajte i potvrdite prevod pre objave.');
        }

        return PublishDecision::allow();
    }

    public function canPublish(Model $model): bool
    {
        return $this->check($model)->allowed;
    }

    public function reason(Model $model): ?string
    {
        return $this->check($model)->reason;
    }

    private function usesTranslationReview(Model $model): bool
    {
        return in_array(HasTranslationReview::class, class_uses_recursive($model), true);
    }
}
