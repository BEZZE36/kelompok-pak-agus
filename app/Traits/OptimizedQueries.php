<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Trait for query optimization and versioned model caching.
 * Uses O(1) Versioned Cache Namespacing compatible with File, Database, APCu, and Redis.
 */
trait OptimizedQueries
{
    /**
     * Default eager loading relations — override in model.
     */
    protected function getDefaultEagerLoads(): array
    {
        return [];
    }

    /**
     * Cache duration in seconds (default 30 minutes) — override in model.
     */
    protected static function getCacheDurationSeconds(): int
    {
        return 1800;
    }

    /**
     * Scope for automatic eager loading.
     */
    public function scopeWithDefaults(Builder $query): Builder
    {
        $loads = $this->getDefaultEagerLoads();
        if (!empty($loads)) {
            return $query->with($loads);
        }

        return $query;
    }

    /**
     * Get the current model cache version.
     */
    public static function getModelVersion(): int
    {
        return (int) Cache::get('model_ver:' . static::class, 1);
    }

    /**
     * Increment the model version to atomically invalidate all cached queries for this model.
     */
    public static function incrementModelVersion(): int
    {
        $verKey = 'model_ver:' . static::class;
        $current = (int) Cache::get($verKey, 1);
        $next = $current + 1;
        Cache::forever($verKey, $next);

        return $next;
    }

    /**
     * Generate a version-aware cache key.
     */
    public static function getOptimizedCacheKey(string $key): string
    {
        $prefix = strtolower(class_basename(static::class));
        $version = static::getModelVersion();

        return "{$prefix}:v{$version}:{$key}";
    }

    /**
     * Get cached or fresh data with version awareness.
     */
    public static function getCached(string $key, callable $callback, ?int $ttl = null): mixed
    {
        $ttl = $ttl ?? static::getCacheDurationSeconds();
        $cacheKey = static::getOptimizedCacheKey($key);

        return Cache::remember($cacheKey, $ttl, $callback);
    }

    /**
     * Invalidate model cache (specific key or all model records via version increment).
     */
    public static function clearModelCache(?string $key = null): void
    {
        if ($key) {
            Cache::forget(static::getOptimizedCacheKey($key));
        } else {
            static::incrementModelVersion();
        }
    }

    /**
     * Cached find by ID.
     */
    public static function findCached(int $id, array $with = []): ?static
    {
        $withKey = empty($with) ? '' : ':' . md5(serialize($with));

        return static::getCached("find:{$id}{$withKey}", function () use ($id, $with) {
            $query = static::query();
            $instance = new static();

            if (!empty($with)) {
                $query->with($with);
            } elseif (!empty($instance->getDefaultEagerLoads())) {
                $query->with($instance->getDefaultEagerLoads());
            }

            return $query->find($id);
        });
    }

    /**
     * Cached find by slug.
     */
    public static function findBySlugCached(string $slug, array $with = []): ?static
    {
        $withKey = empty($with) ? '' : ':' . md5(serialize($with));

        return static::getCached("slug:{$slug}{$withKey}", function () use ($slug, $with) {
            $query = static::query();
            $instance = new static();

            if (!empty($with)) {
                $query->with($with);
            } elseif (!empty($instance->getDefaultEagerLoads())) {
                $query->with($instance->getDefaultEagerLoads());
            }

            return $query->where('slug', $slug)->first();
        });
    }

    /**
     * Cached count.
     */
    public static function countCached(?string $condition = null): int
    {
        $key = $condition ? 'count:' . md5($condition) : 'count:all';

        return static::getCached($key, function () use ($condition) {
            $query = static::query();

            if ($condition) {
                $query->whereRaw($condition);
            }

            return $query->count();
        }, 300);
    }

    /**
     * Boot trait - auto-invalidate versioned cache on model lifecycle events.
     */
    protected static function bootOptimizedQueries(): void
    {
        static::saved(function () {
            static::clearModelCache();
        });

        static::deleted(function () {
            static::clearModelCache();
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function () {
                static::clearModelCache();
            });
        }
    }
}
