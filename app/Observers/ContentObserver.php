<?php

namespace App\Observers;

use App\Services\ContentCache;
use Illuminate\Database\Eloquent\Model;

/**
 * Invalidates the public content cache whenever a content model changes.
 * Registered for every content model in AppServiceProvider::CONTENT_MODELS.
 */
class ContentObserver
{
    public function __construct(private readonly ContentCache $cache) {}

    public function saved(Model $model): void
    {
        $this->cache->flush();
    }

    public function deleted(Model $model): void
    {
        $this->cache->flush();
    }
}
