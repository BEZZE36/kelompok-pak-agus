<?php

namespace App\Models\Traits;

use App\Services\Storage\MediaStorageService;

trait HasGalleryMedia
{
    /**
     * Get the image URL from object storage.
     */
    public function getImageUrlAttribute(): ?string
    {
        if ($this->image_path) {
            if (str_starts_with($this->image_path, 'http')) {
                return $this->image_path;
            }

            // Fallback to public/assets folder (for seeded images)
            if (str_starts_with($this->image_path, 'assets/')) {
                $webpPath = preg_replace('/\.(jpe?g|png)$/i', '.webp', $this->image_path);
                if (file_exists(public_path($webpPath))) {
                    return asset($webpPath);
                }
                return asset($this->image_path);
            }

            return app(MediaStorageService::class)->url($this->image_path);
        }

        return null;
    }

    /**
     * Get media URL (image or video).
     */
    public function getMediaUrlAttribute(): ?string
    {
        if ($this->type === self::TYPE_VIDEO) {
            return $this->video_url;
        }

        return $this->image_url;
    }

    /**
     * Get thumbnail URL (for videos, extract from YouTube).
     */
    public function getThumbnailUrlAttribute(): ?string
    {
        if ($this->type === self::TYPE_VIDEO && $this->video_url) {
            preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([\\w-]+)/', $this->video_url, $matches);
            if (!empty($matches[1])) {
                return "https://img.youtube.com/vi/{$matches[1]}/mqdefault.jpg";
            }
        }

        return $this->media_url;
    }
}
