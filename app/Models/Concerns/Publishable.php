<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Shared visibility rules for records with `status` and `is_demo` columns
 * (see ARCHITECTURE.md "Content visibility rules"). Models with different
 * semantics (Location, NewsPost, Page, PricePlan) override the scopes.
 */
trait Publishable
{
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), 'published');
    }

    /**
     * Published, and demo records only when demo content is switched on.
     */
    #[Scope]
    protected function visibleToPublic(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), 'published');

        if (! static::demoContentEnabled()) {
            $query->where($query->qualifyColumn('is_demo'), false);
        }
    }

    public function isPublished(): bool
    {
        $status = $this->status;

        return ($status instanceof \BackedEnum ? $status->value : $status) === 'published';
    }

    public static function demoContentEnabled(): bool
    {
        return (bool) config('fitsport.show_demo_content');
    }
}
