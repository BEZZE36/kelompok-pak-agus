<?php

namespace App\Models;

use App\Services\Storage\MediaStorageService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryMedia extends Model
{
    protected $table = 'gallery_media';

    /**
     * The accessors to append to the model's array form.
     */
    protected $appends = [
        'url',
    ];

    protected $fillable = [
        'gallery_id',
        'type',
        'image_path',
        'video_url',
        'alt_text',
        'sort_order',
    ];

    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class);
    }

    // Helper to get URL
    public function getUrlAttribute()
    {
        if ($this->type === 'video') {
            return $this->video_url;
        }

        if ($this->image_path) {
            if (str_starts_with($this->image_path, 'http')) {
                return $this->image_path;
            }

            return app(MediaStorageService::class)->url($this->image_path);
        }

        return null; // or default image
    }
}
