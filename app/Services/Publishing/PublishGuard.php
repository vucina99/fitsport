<?php

namespace App\Services\Publishing;

use App\Models\Concerns\HasTranslationReview;
use App\Models\Location;
use Illuminate\Database\Eloquent\Model;

/**
 * Decides whether a record may be switched to status=published.
 *
 * - Records with a translation workflow need an approved English translation.
 * - Locations must also be verified, unless the caller explicitly publishes a
 *   demo preview (is_demo locations never become indexable anyway).
 *
 * Enforced by admin FormRequests/services and ContentPolicy::publish().
 */
class PublishGuard
{
    public function check(Model $model, bool $allowDemoPreview = false): PublishDecision
    {
        if ($this->usesTranslationReview($model) && ! $model->isTranslationApproved()) {
            return PublishDecision::deny('Engleski prevod nije odobren. Pregledajte i potvrdite prevod pre objave.');
        }

        if ($model instanceof Location && ! $model->is_verified) {
            if (! ($allowDemoPreview && $model->is_demo)) {
                return PublishDecision::deny('Lokacija nije verifikovana. Vlasnik mora da potvrdi adresu, radno vreme i cene pre objave.');
            }
        }

        return PublishDecision::allow();
    }

    public function canPublish(Model $model, bool $allowDemoPreview = false): bool
    {
        return $this->check($model, $allowDemoPreview)->allowed;
    }

    public function reason(Model $model, bool $allowDemoPreview = false): ?string
    {
        return $this->check($model, $allowDemoPreview)->reason;
    }

    private function usesTranslationReview(Model $model): bool
    {
        return in_array(HasTranslationReview::class, class_uses_recursive($model), true);
    }
}
