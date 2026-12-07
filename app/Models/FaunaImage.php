<?php

namespace App\Models;

use App\Services\Storage\MediaStorageService;
use Illuminate\Database\Eloquent\Model;

class FaunaImage extends Model
{
    use \Illuminate\Database\Eloquent\Factories\HasFactory;

    /**
     * The accessors to append to the model's array form.
     */
    protected $appends = ['image_url'];

    protected $fillable = [
        'fauna_id',
        'image_path',
        'sort_order',
        'is_primary',
    ];

    public function fauna()
    {
        return $this->belongsTo(Fauna::class);
    }

    public function getImageUrlAttribute()
    {
        if (!$this->image_path) {
            return asset('images/placeholder-no-image.svg');
        }

        if (str_starts_with($this->image_path, 'http')) {
            return $this->image_path;
        }

        // Fallback to public/assets folder (for seeded images)
        if (str_starts_with($this->image_path, 'assets/')) {
            return asset($this->image_path);
        }

        return app(MediaStorageService::class)->url($this->image_path);
    }
}
