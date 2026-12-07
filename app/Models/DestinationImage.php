<?php

namespace App\Models;

use App\Services\Storage\MediaStorageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DestinationImage extends Model
{
    use HasFactory;

    /**
     * The accessors to append to the model's array form.
     */
    protected $appends = [
        'url',
        'image_url',
    ];

    protected $fillable = [
        'destination_id',
        'image_path',
        'alt_text',
        'is_primary',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
        ];
    }

    // Relationships
    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    // Accessors
    public function getUrlAttribute(): string
    {
        if (!$this->image_path) {
            return asset('images/placeholder-no-image.svg');
        }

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

    public function getImageUrlAttribute(): string
    {
        return $this->url;
    }
}
