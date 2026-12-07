<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChatConversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'admin_id',
        'guest_name',
        'guest_email',
        'session_id',
        'subject',
        'status',
        'rating',
        'rating_feedback',
        'last_message_at',
        'closed_at',
    ];

    protected $casts = [
        'last_message_at' => 'datetime',
        'closed_at' => 'datetime',
        'rating' => 'integer',
    ];

    // Status constants
    public const STATUS_WAITING = 'waiting';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [
        self::STATUS_WAITING => 'Menunggu',
        self::STATUS_ACTIVE => 'Aktif',
        self::STATUS_CLOSED => 'Selesai',
    ];

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class , 'conversation_id');
    }

    public function lastMessage()
    {
        return $this->hasOne(ChatMessage::class , 'conversation_id')->latestOfMany();
    }

    // Accessors
    public function getParticipantNameAttribute(): string
    {
        if ($this->user) {
            return $this->user->name;
        }
        return $this->guest_name ?? 'Guest';
    }

    public function getParticipantAvatarAttribute(): ?string
    {
        if ($this->user) {
            return $this->user->avatar_url;
        }
        return null;
    }

    public function getLastMessageAttribute(): ?ChatMessage
    {
        return $this->messages()->latest()->first();
    }

    public function getUnreadCountAttribute(): int
    {
        return $this->messages()
            ->where('is_read', false)
            ->where('sender_type', '!=', 'admin')
            ->count();
    }

    public function getUnreadCountForUserAttribute(): int
    {
        return $this->messages()
            ->where('is_read', false)
            ->where('sender_type', 'admin')
            ->count();
    }

    // Scopes
    public function scopeWaiting($query)
    {
        return $query->where('status', self::STATUS_WAITING);
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeOpen($query)
    {
        return $query->whereIn('status', [self::STATUS_WAITING, self::STATUS_ACTIVE]);
    }

    public function scopeClosed($query)
    {
        return $query->where('status', self::STATUS_CLOSED);
    }

    public function scopeForAdmin($query, $adminId)
    {
        return $query->where('admin_id', $adminId);
    }

    // Actions
    public function assignToAdmin(Admin $admin): void
    {
        $this->update([
            'admin_id' => $admin->id,
            'status' => self::STATUS_ACTIVE,
        ]);
    }

    public function close(): void
    {
        $this->update([
            'status' => self::STATUS_CLOSED,
            'closed_at' => now(),
        ]);
    }

    public function reopen(): void
    {
        $this->update([
            'status' => self::STATUS_WAITING,
            'closed_at' => null,
        ]);
    }

    public function addRating(int $rating, ?string $feedback = null): void
    {
        $this->update([
            'rating' => $rating,
            'rating_feedback' => $feedback,
        ]);
    }

    public function updateLastMessageTime(): void
    {
        $this->update(['last_message_at' => now()]);
    }

    // Check if user or guest can access
    public function canAccess($userId = null, $sessionId = null): bool
    {
        if ($userId && $this->user_id === $userId) {
            return true;
        }
        if ($sessionId && $this->session_id === $sessionId) {
            return true;
        }
        return false;
    }
}
