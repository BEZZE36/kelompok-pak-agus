<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatMessage extends Model
{
    use HasFactory;

    protected $fillable = [
        'conversation_id',
        'sender_type',
        'sender_id',
        'message',
        'attachment',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    protected $appends = ['sender_name', 'sender_avatar', 'formatted_time'];

    // Sender type constants
    public const SENDER_USER = 'user';
    public const SENDER_ADMIN = 'admin';
    public const SENDER_SYSTEM = 'system';

    // Relationships
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class , 'conversation_id');
    }

    // Polymorphic sender
    public function sender()
    {
        if ($this->sender_type === self::SENDER_USER) {
            return $this->belongsTo(User::class , 'sender_id');
        }
        elseif ($this->sender_type === self::SENDER_ADMIN) {
            return $this->belongsTo(Admin::class , 'sender_id');
        }
        return null;
    }

    // Accessors
    public function getSenderNameAttribute(): string
    {
        if ($this->sender_type === self::SENDER_SYSTEM) {
            return 'System';
        }

        if ($this->sender_type === self::SENDER_USER) {
            $user = User::find($this->sender_id);
            if ($user) {
                return $user->name;
            }
            // Check guest name from conversation
            $conversation = $this->conversation;
            if ($conversation && $conversation->guest_name) {
                return $conversation->guest_name;
            }
            return 'Guest';
        }

        if ($this->sender_type === self::SENDER_ADMIN) {
            $admin = Admin::find($this->sender_id);
            return $admin ? $admin->name : 'Admin';
        }

        return 'Unknown';
    }

    public function getSenderAvatarAttribute(): ?string
    {
        if ($this->sender_type === self::SENDER_USER) {
            $user = User::find($this->sender_id);
            return $user ? $user->avatar_url : null;
        }

        if ($this->sender_type === self::SENDER_ADMIN) {
            // Admin avatar - using UI Avatar
            $admin = Admin::find($this->sender_id);
            $name = $admin ? $admin->name : 'Admin';
            return 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=059669&color=fff';
        }

        return null;
    }

    public function getFormattedTimeAttribute(): string
    {
        return $this->created_at->format('H:i');
    }

    public function getIsFromAdminAttribute(): bool
    {
        return $this->sender_type === self::SENDER_ADMIN;
    }

    // Actions
    public function markAsRead(): void
    {
        if (!$this->is_read) {
            $this->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }
    }

    // Scopes
    public function scopeUnread($query)
    {
        return $query->where('is_read', false);
    }

    public function scopeFromUser($query)
    {
        return $query->where('sender_type', self::SENDER_USER);
    }

    public function scopeFromAdmin($query)
    {
        return $query->where('sender_type', self::SENDER_ADMIN);
    }

    // Static helpers for creating messages
    public static function createUserMessage(ChatConversation $conversation, string $message, ?int $userId = null): self
    {
        $msg = self::create([
            'conversation_id' => $conversation->id,
            'sender_type' => self::SENDER_USER,
            'sender_id' => $userId,
            'message' => $message,
        ]);

        $conversation->updateLastMessageTime();

        return $msg;
    }

    public static function createAdminMessage(ChatConversation $conversation, string $message, int $adminId): self
    {
        $msg = self::create([
            'conversation_id' => $conversation->id,
            'sender_type' => self::SENDER_ADMIN,
            'sender_id' => $adminId,
            'message' => $message,
        ]);

        $conversation->updateLastMessageTime();

        return $msg;
    }

    public static function createSystemMessage(ChatConversation $conversation, string $message): self
    {
        $msg = self::create([
            'conversation_id' => $conversation->id,
            'sender_type' => self::SENDER_SYSTEM,
            'sender_id' => null,
            'message' => $message,
        ]);

        $conversation->updateLastMessageTime();

        return $msg;
    }
}
