<?php

namespace App\Events;

use App\Models\ChatConversation;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatTyping implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public int $conversationId;
    public string $typerType; // 'user' or 'admin'
    public ?int $typerId;
    public string $typerName;
    public bool $isTyping;

    /**
     * Create a new event instance.
     */
    public function __construct(
        int $conversationId,
        string $typerType,
        ?int $typerId,
        string $typerName,
        bool $isTyping = true
        )
    {
        $this->conversationId = $conversationId;
        $this->typerType = $typerType;
        $this->typerId = $typerId;
        $this->typerName = $typerName;
        $this->isTyping = $isTyping;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('chat.conversation.' . $this->conversationId),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'typing';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->conversationId,
            'typer_type' => $this->typerType,
            'typer_id' => $this->typerId,
            'typer_name' => $this->typerName,
            'is_typing' => $this->isTyping,
        ];
    }
}
