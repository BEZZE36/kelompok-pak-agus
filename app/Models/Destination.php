<?php

namespace App\Models;

use App\Traits\OptimizedQueries;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Destination extends Model
{
    use HasFactory, SoftDeletes, OptimizedQueries;

    protected function getDefaultEagerLoads(): array
    {
        return ['primaryImage', 'category'];
    }

    protected static function getCacheDurationSeconds(): int
    {
        return 1800;
    }

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * The accessors to append to the model's array form.
     */
    protected $appends = [
        'primary_image_url',
        'cover_url',
        'formatted_adult_price',
        'short_description',
    ];

    protected $fillable = [
        'name',
        'slug',
        'category_id',
        'description',
        'short_description',
        'address',
        'city',
        'province',
        'latitude',
        'longitude',
        'google_maps_embed',
        'operating_hours',
        'contact_phone',
        'contact_email',
        'facilities',
        'rules',
        'parking_fees',
        'is_featured',
        'is_active',
        'show_operating_hours',
        'show_facilities_rules',
        'show_prices',
        'show_parking_fees',
        'rating',
        'review_count',
        'visitor_count',
        'views_count',
        'meta_title',
        'meta_description',
        'keywords',
    ];

    protected function casts(): array
    {
        return [
            'facilities' => 'array',
            'rules' => 'array',
            'parking_fees' => 'array',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'show_operating_hours' => 'boolean',
            'show_facilities_rules' => 'boolean',
            'show_prices' => 'boolean',
            'show_parking_fees' => 'boolean',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'rating' => 'decimal:1',
        ];
    }

    // Auto-generate slug
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($destination) {
            if (empty($destination->slug)) {
                $destination->slug = Str::slug($destination->name);
            }
        });
    }

    // Relationships
    public function category(): BelongsTo
    {
        return $this->belongsTo(DestinationCategory::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(DestinationImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(DestinationImage::class)->ofMany([
            'sort_order' => 'min',
            'id' => 'min',
        ]);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(DestinationPrice::class)->where('is_active', true);
    }

    public function allPrices(): HasMany
    {
        return $this->hasMany(DestinationPrice::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Feedback::class)->where('is_published', true)->latest();
    }

    public function comments(): HasMany
    {
        return $this->hasMany(DestinationComment::class)->orderBy('is_pinned', 'desc')->orderBy('created_at', 'desc');
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'wishlists', 'destination_id', 'user_id')
            ->withTimestamps();
    }

    // Accessors
    public function getPrimaryImageAttribute(): ?DestinationImage
    {
        if ($this->relationLoaded('primaryImage')) {
            return $this->getRelation('primaryImage');
        }

        if ($this->relationLoaded('images')) {
            return $this->images->where('is_primary', true)->first() ?? $this->images->first();
        }

        return null;
    }

    public function getPrimaryImageUrlAttribute(): string
    {
        $primary = null;
        if ($this->relationLoaded('primaryImage')) {
            $primary = $this->getRelation('primaryImage');
        } elseif ($this->relationLoaded('images')) {
            $primary = $this->images->where('is_primary', true)->first() ?? $this->images->first();
        }

        if (!$primary) {
            return asset('assets/tnll-logo.png');
        }

        return $primary->url;
    }

    public function getCoverUrlAttribute(): string
    {
        return $this->primary_image_url;
    }

    // Price helpers
    public function getPrice(string $category): ?DestinationPrice
    {
        if ($this->relationLoaded('prices')) {
            return $this->prices->where('category', $category)->first();
        }

        return null;
    }

    public function getAdultPriceAttribute(): ?float
    {
        if ($this->relationLoaded('prices')) {
            return $this->prices->min('price');
        }

        return null;
    }

    public function getFormattedAdultPriceAttribute(): string
    {
        $price = $this->adult_price;

        return $price ? 'Rp ' . number_format($price, 0, ',', '.') : 'Gratis';
    }

    public function getShortDescriptionAttribute($value): string
    {
        $rawValue = $this->attributes['short_description'] ?? null;

        if (!empty($rawValue)) {
            return $rawValue;
        }

        $description = $this->attributes['description'] ?? '';
        $plainText = strip_tags($description);
        $plainText = html_entity_decode($plainText, ENT_QUOTES, 'UTF-8');
        $plainText = preg_replace('/\s+/', ' ', $plainText);
        $plainText = trim($plainText);

        return Str::limit($plainText, 120);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'ilike', "%{$search}%")
                ->orWhere('city', 'ilike', "%{$search}%")
                ->orWhere('description', 'ilike', "%{$search}%");
        });
    }
}
