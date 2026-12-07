<?php

namespace App\Models;

use App\Services\Storage\MediaStorageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use App\Traits\OptimizedQueries;

class Event extends Model
{
    use HasFactory, OptimizedQueries;

    protected function getDefaultEagerLoads(): array
    {
        return ['creator'];
    }
    protected static function getCacheDurationSeconds(): int
    {
        return 900;
    }

    protected $fillable = [
        'title',
        'slug',
        'description',
        'content',
        'image',
        'location',
        'start_date',
        'end_date',
        'capacity',
        'price',
        'status',
        'category',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'price' => 'decimal:0',
            'capacity' => 'integer',
        ];
    }

    /**
     * The accessors to append to the model's array form.
     */
    protected $appends = [
        'image_url',
        'formatted_price',
        'category_label',
        'status_label',
        'status_color',
        'is_upcoming',
        'is_ongoing',
        'is_past',
        'formatted_date_range',
    ];

    // ── Status Constants ──

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draf',
        self::STATUS_PUBLISHED => 'Dipublikasikan',
        self::STATUS_CANCELLED => 'Dibatalkan',
        self::STATUS_COMPLETED => 'Selesai',
    ];

    public const STATUS_COLORS = [
        self::STATUS_DRAFT => 'gray',
        self::STATUS_PUBLISHED => 'green',
        self::STATUS_CANCELLED => 'red',
        self::STATUS_COMPLETED => 'blue',
    ];

    // ── Category Constants ──

    public const CATEGORY_FESTIVAL = 'festival';
    public const CATEGORY_WORKSHOP = 'workshop';
    public const CATEGORY_HIKING = 'hiking';
    public const CATEGORY_CONSERVATION = 'conservation';
    public const CATEGORY_EDUCATION = 'education';
    public const CATEGORY_OTHER = 'other';

    public const CATEGORIES = [
        self::CATEGORY_FESTIVAL => 'Festival',
        self::CATEGORY_WORKSHOP => 'Workshop',
        self::CATEGORY_HIKING => 'Hiking',
        self::CATEGORY_CONSERVATION => 'Konservasi',
        self::CATEGORY_EDUCATION => 'Edukasi',
        self::CATEGORY_OTHER => 'Lainnya',
    ];

    public const CATEGORY_ICONS = [
        self::CATEGORY_FESTIVAL => 'party-popper',
        self::CATEGORY_WORKSHOP => 'wrench',
        self::CATEGORY_HIKING => 'mountain',
        self::CATEGORY_CONSERVATION => 'leaf',
        self::CATEGORY_EDUCATION => 'graduation-cap',
        self::CATEGORY_OTHER => 'calendar',
    ];

    // ── Relationships ──

    public function creator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Admin::class , 'created_by');
    }

    // ── Accessors ──

    public function getImageUrlAttribute(): string
    {
        if (!$this->image) {
            return asset('images/placeholder-no-image.svg');
        }

        if (str_starts_with($this->image, 'http')) {
            return $this->image;
        }

        return app(MediaStorageService::class)->url($this->image);
    }

    public function getFormattedPriceAttribute(): string
    {
        if ($this->price <= 0) {
            return 'Gratis';
        }
        return 'Rp ' . number_format($this->price, 0, ',', '.');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category ?? 'Lainnya';
    }

    public function getCategoryIconAttribute(): string
    {
        return self::CATEGORY_ICONS[$this->category] ?? 'calendar';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status ?? 'Draf';
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUS_COLORS[$this->status] ?? 'gray';
    }

    public function getIsUpcomingAttribute(): bool
    {
        return $this->start_date && $this->start_date->isFuture();
    }

    public function getIsOngoingAttribute(): bool
    {
        if (!$this->start_date)
            return false;
        $now = now();
        $end = $this->end_date ?? $this->start_date->endOfDay();
        return $now->between($this->start_date, $end);
    }

    public function getIsPastAttribute(): bool
    {
        $end = $this->end_date ?? $this->start_date;
        return $end && $end->isPast();
    }

    public function getFormattedDateRangeAttribute(): string
    {
        if (!$this->start_date)
            return '-';

        $start = $this->start_date->translatedFormat('d M Y, H:i');

        if ($this->end_date) {
            if ($this->start_date->isSameDay($this->end_date)) {
                return $start . ' - ' . $this->end_date->format('H:i') . ' WITA';
            }
            return $start . ' — ' . $this->end_date->translatedFormat('d M Y, H:i') . ' WITA';
        }

        return $start . ' WITA';
    }

    // ── Scopes ──

    public function scopePublished($query)
    {
        return $query->where('status', self::STATUS_PUBLISHED);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('start_date', '>', now());
    }

    public function scopeOngoing($query)
    {
        $now = now();
        return $query->where('start_date', '<=', $now)
            ->where(function ($q) use ($now) {
            $q->where('end_date', '>=', $now)
                ->orWhereNull('end_date');
        });
    }

    public function scopePast($query)
    {
        return $query->where(function ($q) {
            $q->where('end_date', '<', now())
                ->orWhere(function ($q2) {
                $q2->whereNull('end_date')
                    ->where('start_date', '<', now());
            }
            );
        });
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('title', 'ilike', "%{$search}%")
                ->orWhere('description', 'ilike', "%{$search}%")
                ->orWhere('location', 'ilike', "%{$search}%");
        });
    }

    // ── Route Key ──

    public function getRouteKeyName(): string
    {
        return 'slug';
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

    // ── Boot ──

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->slug)) {
                $model->slug = Str::slug($model->title);
            }
        });

        static::updating(function ($model) {
            if (empty($model->slug)) {
                $model->slug = Str::slug($model->title);
            }
        });
    }
}
