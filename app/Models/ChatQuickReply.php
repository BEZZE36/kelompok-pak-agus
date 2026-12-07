<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChatQuickReply extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'message',
        'category',
        'usage_count',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'usage_count' => 'integer',
    ];

    // Category constants
    public const CATEGORY_GREETING = 'greeting';
    public const CATEGORY_PRICING = 'pricing';
    public const CATEGORY_HOURS = 'hours';
    public const CATEGORY_GENERAL = 'general';
    public const CATEGORY_CLOSING = 'closing';

    public const CATEGORIES = [
        self::CATEGORY_GREETING => 'Salam Pembuka',
        self::CATEGORY_PRICING => 'Harga & Tiket',
        self::CATEGORY_HOURS => 'Jam Operasional',
        self::CATEGORY_GENERAL => 'Umum',
        self::CATEGORY_CLOSING => 'Penutup',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    public function scopePopular($query, int $limit = 5)
    {
        return $query->orderByDesc('usage_count')->limit($limit);
    }

    // Actions
    public function incrementUsage(): void
    {
        $this->increment('usage_count');
    }
}
