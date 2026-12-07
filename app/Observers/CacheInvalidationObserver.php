<?php

namespace App\Observers;

use Illuminate\Support\Facades\Cache;

/**
 * Clears home page cache when related models change.
 * Attached to: Destination, Gallery, Article, Feedback, Setting
 */
class CacheInvalidationObserver
{
    protected array $homeCacheKeys = [
        'home_page_data',
        'home_stats',
    ];

    public function saved($model): void
    {
        $this->clearHomeCache();
    }

    public function deleted($model): void
    {
        $this->clearHomeCache();
    }

    protected function clearHomeCache(): void
    {
        foreach ($this->homeCacheKeys as $key) {
            Cache::forget($key);
        }
    }
}