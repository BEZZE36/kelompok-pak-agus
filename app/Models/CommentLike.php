<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommentLike extends Model
{
    protected $fillable = [
        'user_id',
        'comment_id',
        'comment_type',
        'type', // 'like' or 'dislike'
    ];

    /**
     * Get the user who liked.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if a user has liked a specific comment.
     */
    public static function hasLiked(int $userId, int $commentId, string $commentType): bool
    {
        return self::where('user_id', $userId)
            ->where('comment_id', $commentId)
            ->where('comment_type', $commentType)
            ->exists();
    }

    /**
     * Toggle like for a comment.
     */
    public static function toggle(int $userId, int $commentId, string $commentType): bool
    {
        $existing = self::where('user_id', $userId)
            ->where('comment_id', $commentId)
            ->where('comment_type', $commentType)
            ->first();

        if ($existing) {
            $existing->delete();
            return false; // unliked
        }

        self::create([
            'user_id' => $userId,
            'comment_id' => $commentId,
            'comment_type' => $commentType,
        ]);

        return true; // liked
    }
}
