<?php

namespace App\Models;

use App\Services\Storage\MediaStorageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\OptimizedQueries;

class Fauna extends Model
{
    use HasFactory, OptimizedQueries;

    protected function getDefaultEagerLoads(): array
    {
        return ['images'];
    }
    protected static function getCacheDurationSeconds(): int
    {
        return 1800;
    }

    protected $table = 'fauna';

    /**
     * The accessors to append to the model's array form.
     */
    protected $appends = [
        'image_url',
        'category_label',
        'conservation_status_label',
        'conservation_status_color',
    ];

    protected $fillable = [
        'name',
        'slug',
        'local_name',
        'scientific_name',
        'description',
        'image_path',
        'habitat',
        'conservation_status',

        'meta_title',
        'meta_description',
        'category',
        'is_featured',
        'is_active',
        'sort_order',
        'view_count',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    // Category constants
    public const CATEGORY_UMUM = 'umum';
    public const CATEGORY_LANGKA = 'langka';
    public const CATEGORY_ENDEMIK = 'endemik';

    public const CATEGORIES = [
        self::CATEGORY_UMUM => 'Umum',
        self::CATEGORY_LANGKA => 'Langka',
        self::CATEGORY_ENDEMIK => 'Endemik',
    ];

    // Conservation Status (IUCN)
    public const STATUS_LC = 'LC'; // Least Concern
    public const STATUS_NT = 'NT'; // Near Threatened
    public const STATUS_VU = 'VU'; // Vulnerable
    public const STATUS_EN = 'EN'; // Endangered
    public const STATUS_CR = 'CR'; // Critically Endangered

    public const CONSERVATION_STATUSES = [
        self::STATUS_LC => 'Risiko Rendah (LC)',
        self::STATUS_NT => 'Hampir Terancam (NT)',
        self::STATUS_VU => 'Rentan (VU)',
        self::STATUS_EN => 'Terancam Punah (EN)',
        self::STATUS_CR => 'Kritis (CR)',
    ];

    public const CONSERVATION_COLORS = [
        self::STATUS_LC => 'green',
        self::STATUS_NT => 'blue',
        self::STATUS_VU => 'yellow',
        self::STATUS_EN => 'orange',
        self::STATUS_CR => 'red',
    ];

    // Accessors
    public function getImageUrlAttribute(): string
    {
        // Check for primary gallery image first if relation is loaded
        if ($this->relationLoaded('images')) {
            $primary = $this->images->firstWhere('is_primary', true);
            if ($primary) {
                return $primary->image_url;
            }
        }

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

    public function getCategoryLabelAttribute(): string
    {
        if (empty($this->category)) {
            return 'Umum';
        }
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function getConservationStatusLabelAttribute(): string
    {
        if (empty($this->conservation_status)) {
            return '-';
        }
        return self::CONSERVATION_STATUSES[$this->conservation_status] ?? $this->conservation_status;
    }

    public function getConservationStatusColorAttribute(): string
    {
        return self::CONSERVATION_COLORS[$this->conservation_status] ?? 'gray';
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

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeEndangered($query)
    {
        return $query->whereIn('conservation_status', [self::STATUS_VU, self::STATUS_EN, self::STATUS_CR]);
    }

    public function images()
    {
        return $this->hasMany(FaunaImage::class)->orderBy('sort_order');
    }

    public function comments()
    {
        return $this->hasMany(FaunaComment::class)->orderBy('created_at', 'desc');
    }



    public function resolveRouteBinding($value, $field = null)
    {
        if ($field !== null) {
            return $this->where($field, $value)->firstOrFail();
        }

        // PostgreSQL cannot compare a bigint id with a non-numeric string,
        // so pick the column by value shape instead of id-OR-slug.
        return is_numeric($value)
            ? $this->where('id', (int) $value)->firstOrFail()
            : $this->where('slug', $value)->firstOrFail();
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->slug)) {
                $model->slug = \Illuminate\Support\Str::slug($model->name);
            }
        });

        static::updating(function ($model) {
            if (empty($model->slug)) {
                $model->slug = \Illuminate\Support\Str::slug($model->name);
            }
        });
    }
}
