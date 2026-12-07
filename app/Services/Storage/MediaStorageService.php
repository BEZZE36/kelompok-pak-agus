<?php

namespace App\Services\Storage;

use App\Services\Image\ImageOptimizationService;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Central access point for persistent file storage (Backblaze B2 / CDN).
 *
 * Automatically optimizes raster image uploads to WebP format.
 * Resolves direct CDN/B2 public URLs for public assets, eliminating Laravel redirect bottlenecks.
 */
class MediaStorageService
{
    /**
     * The B2 disk — persistent storage disk.
     */
    public function disk(): Filesystem
    {
        return Storage::disk('b2');
    }

    /**
     * Store an uploaded file under the given directory.
     * Automatically optimizes and encodes raster images into WebP.
     *
     * @return string the stored object key
     */
    public function putFile(string $directory, UploadedFile $file): string
    {
        $optimizer = app(ImageOptimizationService::class);
        $directory = trim($directory, '/');

        if ($optimizer->isOptimizable($file)) {
            $optimized = $optimizer->optimize($file);
            $uniqueName = time() . '_' . bin2hex(random_bytes(8)) . '.' . $optimized['extension'];
            $path = "{$directory}/{$uniqueName}";

            $this->put($path, $optimized['data']);

            return $path;
        }

        return $file->store($directory, 'b2');
    }

    /**
     * Write raw binary contents.
     *
     * @return string the normalized object key
     */
    public function put(string $path, string $contents): string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        $this->disk()->put($path, $contents);

        return $path;
    }

    /**
     * Delete an object directly without redundant exists() check. Safe with null/empty keys.
     */
    public function delete(?string $path): void
    {
        if ($path === null || $path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'assets/')) {
            return;
        }

        $path = ltrim(str_replace('\\', '/', $path), '/');

        try {
            $this->disk()->delete($path);
        } catch (Throwable $e) {
            Log::warning("MediaStorageService delete failed for {$path}: " . $e->getMessage());
        }
    }

    /**
     * Permanent application or CDN URL for an object key. Null-safe.
     */
    public function url(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // Local asset paths
        if (str_starts_with($path, 'assets/') || str_starts_with($path, 'images/')) {
            return asset($path);
        }

        $normalized = ltrim(str_replace('\\', '/', $path), '/');

        // If CDN URL is configured, construct direct CDN URL
        $cdnUrl = config('media.cdn_url');
        if (!empty($cdnUrl)) {
            return rtrim($cdnUrl, '/') . '/' . $normalized;
        }

        return url('/media/' . $normalized);
    }

    /**
     * Helper to get responsive variant URL if it exists or fallback to main URL.
     */
    public function variantUrl(?string $path, string $variant = 'card'): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'assets/')) {
            return $this->url($path);
        }

        $ext = pathinfo($path, PATHINFO_EXTENSION);
        if ($ext !== 'webp') {
            return $this->url($path);
        }

        $base = substr($path, 0, -(strlen($ext) + 1));
        $variantPath = "{$base}_{$variant}.webp";

        return $this->url($variantPath);
    }

    /**
     * Direct short-lived signed B2 URL for a private object (tickets, backups).
     */
    public function signedUrl(string $path, int $minutes = 60): string
    {
        return $this->disk()->temporaryUrl($path, now()->addMinutes($minutes));
    }

    public function exists(?string $path): bool
    {
        return $path !== null && $path !== '' && $this->disk()->exists($path);
    }

    public function get(string $path): string
    {
        return $this->disk()->get($path);
    }

    public function size(?string $path): int
    {
        return $path !== null && $path !== '' ? (int) $this->disk()->size($path) : 0;
    }
}
