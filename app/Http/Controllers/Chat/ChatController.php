<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;

use App\Events\ChatTyping;
use App\Events\MessageRead;
use App\Events\NewChatMessage;
use App\Events\NewChatConversation;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    /**
     * Check if user is authenticated
     */
    public function checkAuth()
    {
        return response()->json([
            'authenticated' => Auth::check(),
            'user' => Auth::check() ? [
                'id' => Auth::id(),
                'name' => Auth::user()->name,
            ] : null,
        ]);
    }

    /**
     * Start a new conversation or get existing one
     */
    public function startConversation(Request $request)
    {
        $user = Auth::user();

        // Update user's last seen
        $user->update(['last_seen_at' => now()]);

        // Check for existing active conversation
        $conversation = ChatConversation::where('user_id', $user->id)
            ->whereIn('status', ['waiting', 'active'])
            ->first();

        if (!$conversation) {
            $conversation = ChatConversation::create([
                'user_id' => $user->id,
                'guest_name' => $user->name,
                'guest_email' => $user->email,
                'status' => 'waiting',
                'started_at' => now(),
            ]);

            // Add system message
            $systemMessage = ChatMessage::create([
                'conversation_id' => $conversation->id,
                'sender_type' => 'system',
                'sender_id' => null,
                'message' => 'Percakapan dimulai. Admin akan segera merespons.',
                'is_read' => true,
            ]);

            // Broadcast new conversation to admins
            broadcast(new NewChatConversation($conversation))->toOthers();
        }

        $messages = $conversation->messages()
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn($m) => [
        'id' => $m->id,
        'sender_type' => $m->sender_type,
        'sender_name' => $m->sender_type === 'user' ? $user->name : ($m->sender_type === 'admin' ? 'Admin' : 'System'),
        'message' => $m->message,
        'is_read' => $m->is_read,
        'formatted_time' => $m->created_at->format('H:i'),
        'created_at' => $m->created_at->toISOString(),
        ]);

        return response()->json([
            'success' => true,
            'conversation' => [
                'id' => $conversation->id,
                'status' => $conversation->status,
            ],
            'messages' => $messages,
        ]);
    }

    /**
     * Get conversation with messages
     */
    public function getConversation($id)
    {
        $user = Auth::user();

        $conversation = ChatConversation::where('id', $id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $messages = $conversation->messages()
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn($m) => [
        'id' => $m->id,
        'sender_type' => $m->sender_type,
        'sender_name' => $m->sender_type === 'user' ? $user->name : ($m->sender_type === 'admin' ? 'Admin' : 'System'),
        'message' => $m->message,
        'is_read' => $m->is_read,
        'formatted_time' => $m->created_at->format('H:i'),
        'created_at' => $m->created_at->toISOString(),
        ]);

        // Mark admin messages as read
        $conversation->messages()
            ->where('sender_type', 'admin')
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return response()->json([
            'success' => true,
            'conversation' => [
                'id' => $conversation->id,
                'status' => $conversation->status,
            ],
            'messages' => $messages,
        ]);
    }

    /**
     * Send a message
     */
    public function sendMessage(Request $request)
    {
        $request->validate([
            'conversation_id' => 'required|exists:chat_conversations,id',
            'message' => 'required|string|max:2000',
        ]);

        $user = Auth::user();

        $conversation = ChatConversation::where('id', $request->conversation_id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        // Create message
        $message = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'user',
            'sender_id' => $user->id,
            'message' => $request->message,
            'is_read' => false,
        ]);

        // Update conversation
        $conversation->update(['last_message_at' => now()]);

        // Broadcast message
        broadcast(new NewChatMessage($message))->toOthers();

        return response()->json([
            'success' => true,
            'message' => [
                'id' => $message->id,
                'sender_type' => 'user',
                'sender_name' => $user->name,
                'message' => $message->message,
                'is_read' => false,
                'formatted_time' => $message->created_at->format('H:i'),
                'created_at' => $message->created_at->toISOString(),
            ],
        ]);
    }

    /**
     * Send typing indicator
     */
    public function typing(Request $request)
    {
        $request->validate([
            'conversation_id' => 'required|exists:chat_conversations,id',
            'is_typing' => 'required|boolean',
        ]);

        $user = Auth::user();

        $conversation = ChatConversation::where('id', $request->conversation_id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        broadcast(new ChatTyping(
            $conversation->id,
            'user',
            $user->id,
            $user->name,
            $request->is_typing
            ))->toOthers();

        return response()->json(['success' => true]);
    }

    /**
     * Mark messages as read
     */
    public function markRead(Request $request)
    {
        $request->validate([
            'conversation_id' => 'required|exists:chat_conversations,id',
            'message_ids' => 'required|array',
        ]);

        $user = Auth::user();

        $conversation = ChatConversation::where('id', $request->conversation_id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        ChatMessage::whereIn('id', $request->message_ids)
            ->where('conversation_id', $conversation->id)
            ->where('sender_type', 'admin')
            ->update(['is_read' => true, 'read_at' => now()]);

        broadcast(new MessageRead(
            $conversation->id,
            $request->message_ids,
            'user'
            ))->toOthers();

        return response()->json(['success' => true]);
    }

    /**
     * End conversation with optional rating
     */
    public function endConversation(Request $request, $id)
    {
        $request->validate([
            'rating' => 'nullable|integer|min:1|max:5',
            'feedback' => 'nullable|string|max:500',
        ]);

        $user = Auth::user();

        $conversation = ChatConversation::where('id', $id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $conversation->update([
            'status' => 'closed',
            'ended_at' => now(),
            'rating' => $request->rating,
            'feedback' => $request->feedback,
        ]);

        // Add system message
        ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'system',
            'sender_id' => null,
            'message' => 'Percakapan telah diakhiri oleh pengguna.',
            'is_read' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Percakapan berhasil diakhiri.',
        ]);
    }

    /**
     * Check if admin is online
     */
    public function adminStatus()
    {
        // For now, always return true. In production, implement actual online check.
        return response()->json([
            'online' => true,
        ]);
    }
}
