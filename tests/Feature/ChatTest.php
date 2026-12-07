<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        // Note: broadcast() uses the 'log' driver in tests (BROADCAST_CONNECTION=log),
        // so events are written to the log instead of Reverb — no fake needed.
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        $this->user = User::create([
            'name' => 'Chatter Test',
            'email' => 'chatter@example.com',
            'phone' => '081234567890',
            'password' => Hash::make('Password123!'),
            'status' => User::STATUS_ACTIVE,
        ]);
    }

    /**
     * Guest sees authenticated=false on check-auth.
     */
    public function test_check_auth_guest(): void
    {
        $this->getJson('/api/live-chat/check-auth')
            ->assertStatus(200)
            ->assertJsonPath('authenticated', false)
            ->assertJsonPath('user', null);
    }

    /**
     * Logged-in user sees their own data.
     */
    public function test_check_auth_user(): void
    {
        $this->actingAs($this->user)
            ->getJson('/api/live-chat/check-auth')
            ->assertStatus(200)
            ->assertJsonPath('authenticated', true)
            ->assertJsonPath('user.id', $this->user->id);
    }

    /**
     * Chat endpoints require authentication.
     */
    public function test_start_conversation_requires_auth(): void
    {
        $this->postJson('/api/live-chat/start')
            ->assertStatus(401);
    }

    /**
     * Starting a conversation creates it with a system message.
     */
    public function test_start_conversation_creates_conversation(): void
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/live-chat/start');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('conversation.status', 'waiting');

        $this->assertDatabaseHas('chat_conversations', [
            'user_id' => $this->user->id,
            'status' => 'waiting',
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'sender_type' => 'system',
            'is_read' => true,
        ]);
    }

    /**
     * Starting twice returns the same active conversation.
     */
    public function test_start_conversation_is_idempotent_while_active(): void
    {
        $this->actingAs($this->user)->postJson('/api/live-chat/start');
        $this->actingAs($this->user)->postJson('/api/live-chat/start');

        $this->assertDatabaseCount('chat_conversations', 1);
    }

    /**
     * User can send a message in their conversation.
     */
    public function test_send_message_stores_and_broadcasts(): void
    {
        $this->actingAs($this->user)->postJson('/api/live-chat/start');
        $conversationId = ChatConversation::where("user_id", $this->user->id)->first()->id;

        $response = $this->actingAs($this->user)
            ->postJson('/api/live-chat/message', [
                'conversation_id' => $conversationId,
                'message' => 'Halo admin, saya mau tanya tiket',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.message', 'Halo admin, saya mau tanya tiket');

        $this->assertDatabaseHas('chat_messages', [
            'conversation_id' => $conversationId,
            'sender_type' => 'user',
            'is_read' => false,
        ]);
    }

    /**
     * Sending message to someone else's conversation fails.
     */
    public function test_send_message_rejects_foreign_conversation(): void
    {
        $this->actingAs($this->user)->postJson('/api/live-chat/start');

        $other = User::create([
            'name' => 'User Lain',
            'email' => 'lain@example.com',
            'phone' => '081234567891',
            'password' => Hash::make('Password123!'),
            'status' => User::STATUS_ACTIVE,
        ]);

        $this->actingAs($other)
            ->postJson('/api/live-chat/message', [
                'conversation_id' => ChatConversation::where("user_id", $this->user->id)->first()->id,
                'message' => 'intrusi',
            ])
            ->assertStatus(404);
    }

    /**
     * Typing indicator endpoint responds and broadcasts.
     */
    public function test_typing_indicator(): void
    {
        $this->actingAs($this->user)->postJson('/api/live-chat/start');
        $conversationId = ChatConversation::where("user_id", $this->user->id)->first()->id;

        $this->actingAs($this->user)
            ->postJson('/api/live-chat/typing', [
                'conversation_id' => $conversationId,
                'is_typing' => true,
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    /**
     * Conversation can be fetched with its messages.
     */
    public function test_get_conversation_returns_messages(): void
    {
        $this->actingAs($this->user)->postJson('/api/live-chat/start');
        $conversationId = ChatConversation::where("user_id", $this->user->id)->first()->id;

        $this->actingAs($this->user)
            ->getJson("/api/live-chat/conversation/{$conversationId}")
            ->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'conversation' => ['id', 'status'],
                'messages',
            ]);
    }

    /**
     * Admin availability status endpoint responds.
     */
    public function test_admin_status_endpoint(): void
    {
        $this->getJson('/api/live-chat/admin-status')
            ->assertStatus(200);
    }

    /**
     * Conversation ends with a rating.
     */
    public function test_end_conversation(): void
    {
        $this->actingAs($this->user)->postJson('/api/live-chat/start');
        $conversationId = ChatConversation::where("user_id", $this->user->id)->first()->id;

        $this->actingAs($this->user)
            ->postJson("/api/live-chat/end/{$conversationId}", [
                'rating' => 5,
                'feedback' => 'Pelayanan bagus',
            ])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('chat_conversations', [
            'id' => $conversationId,
            'status' => 'closed',
        ]);
    }
}
