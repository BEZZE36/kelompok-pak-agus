<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ContentWishlist extends Model
{
    protected $table = 'content_wishlists';

    protected $fillable = [
        'user_id',
        'content_type',
        'content_id',
    ];

    /**
     * Get the user who owns this wishlist item.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the related content based on type.
     */
    public function getContentAttribute()
    {
        return match ($this->content_type) {
            'flora' => Flora::find($this->content_id),
            'fauna' => Fauna::find($this->content_id),
            'article' => Article::find($this->content_id),
            'news' => Article::where('id', $this->content_id)->where('category', 'berita')->first(),
            'gallery' => Gallery::find($this->content_id),
            default => null,
        };
    }

    /**
     * Scope by content type.
     */
    public function scopeOfType($query, string $type)
    {
        return $query->where('content_type', $type);
    }
}
