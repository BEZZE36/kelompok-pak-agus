<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ChatQuickReply;
use App\Events\NewChatMessage;
use App\Events\ChatTyping;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function index()
    {
        $conversations = ChatConversation::with(['user', 'lastMessage'])
            ->orderByRaw("CASE WHEN status = 'waiting' THEN 0 WHEN status = 'active' THEN 1 ELSE 2 END")
            ->orderByDesc('last_message_at')
            ->get()
            ->map(function ($conv) {
                return [
                    'id' => $conv->id,
                    'participant_name' => $conv->user->name ?? $conv->guest_name ?? 'Guest',
                    'status' => $conv->status,
                    'unread_count' => $conv->messages()->where('sender_type', '!=', 'admin')->where('is_read', false)->count(),
                    'last_message' => $conv->lastMessage ? ['message' => $conv->lastMessage->message] : null,
                    'last_message_at' => $conv->last_message_at,
                    'created_at' => $conv->created_at,
                ];
            });
        
        return response()->json([
            'success' => true,
            'conversations' => $conversations,
            'counts' => [
                'waiting' => ChatConversation::where('status', 'waiting')->count(),
                'active' => ChatConversation::where('status', 'active')->count(),
                'closed' => ChatConversation::where('status', 'closed')->count(),
            ],
        ]);
    }

    public function getUnreadCount()
    {
        // Count conversations that have unread messages
        $conversationsWithUnread = ChatConversation::whereHas('messages', function($q) {
            $q->where('sender_type', 'user')->where('is_read', false);
        })->count();
        
        return response()->json([
            'success' => true,
            'total' => ChatMessage::where('sender_type', 'user')->where('is_read', false)->count(),
            'waiting_conversations' => $conversationsWithUnread,
        ]);
    }

    public function show($id)
    {
        $conversation = ChatConversation::with(['user'])->findOrFail($id);
        ChatMessage::where('conversation_id', $id)->where('sender_type', 'user')->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);
        if ($conversation->status === 'waiting') {
            $conversation->update(['status' => 'active', 'admin_id' => Auth::guard('admin')->id()]);
        }
        $messages = ChatMessage::where('conversation_id', $id)->orderBy('created_at')->get()
            ->map(fn($msg) => ['id' => $msg->id, 'message' => $msg->message, 'sender_type' => $msg->sender_type, 'sender_name' => $msg->sender_name, 'is_read' => $msg->is_read, 'formatted_time' => $msg->created_at->format('H:i')]);
        return response()->json(['success' => true, 'conversation' => ['id' => $conversation->id, 'status' => $conversation->status, 'participant_name' => $conversation->user->name ?? $conversation->guest_name ?? 'Guest'], 'messages' => $messages]);
    }

    public function sendMessage(Request $request)
    {
        $request->validate(['conversation_id' => 'required|exists:chat_conversations,id', 'message' => 'required|string|max:5000']);
        $admin = Auth::guard('admin')->user();
        $conversation = ChatConversation::findOrFail($request->conversation_id);
        $message = ChatMessage::create(['conversation_id' => $conversation->id, 'sender_type' => 'admin', 'sender_id' => $admin->id, 'sender_name' => $admin->name ?? 'Admin', 'message' => $request->message, 'is_read' => false]);
        $conversation->update(['last_message_at' => now(), 'status' => 'active', 'admin_id' => $admin->id]);
        broadcast(new NewChatMessage($message))->toOthers();
        return response()->json(['success' => true, 'message' => ['id' => $message->id, 'message' => $message->message, 'sender_type' => 'admin', 'sender_name' => $admin->name ?? 'Admin', 'is_read' => false, 'formatted_time' => $message->created_at->format('H:i')]]);
    }

    public function typing(Request $request)
    {
        $request->validate(['conversation_id' => 'required|exists:chat_conversations,id', 'is_typing' => 'required|boolean']);
        $admin = Auth::guard('admin')->user();
        broadcast(new ChatTyping($request->conversation_id, 'admin', $admin->id, $admin->name ?? 'Admin', $request->is_typing))->toOthers();
        return response()->json(['success' => true]);
    }

    public function closeConversation($id) { ChatConversation::findOrFail($id)->update(['status' => 'closed', 'closed_at' => now()]); ChatMessage::create(['conversation_id' => $id, 'sender_type' => 'system', 'message' => 'Percakapan ditutup.']); return response()->json(['success' => true]); }
    public function reopenConversation($id) { ChatConversation::findOrFail($id)->update(['status' => 'waiting', 'closed_at' => null]); return response()->json(['success' => true]); }
    public function getQuickReplies() { return response()->json(['success' => true, 'quick_replies' => ChatQuickReply::orderBy('usage_count', 'desc')->get()]); }
    public function useQuickReply($id) { $r = ChatQuickReply::findOrFail($id); $r->increment('usage_count'); return response()->json(['success' => true, 'message' => $r->message]); }
    public function storeQuickReply(Request $request) { $request->validate(['title' => 'required|string|max:100', 'message' => 'required|string|max:1000']); return response()->json(['success' => true, 'quick_reply' => ChatQuickReply::create(['title' => $request->title, 'message' => $request->message])]); }
    public function destroyQuickReply($id) { ChatQuickReply::findOrFail($id)->delete(); return response()->json(['success' => true]); }
    public function getRecentConversations() { return response()->json(['success' => true, 'conversations' => ChatConversation::with(['user', 'lastMessage'])->whereIn('status', ['waiting', 'active'])->orderByDesc('last_message_at')->take(10)->get()->map(fn($c) => ['id' => $c->id, 'participant_name' => $c->user->name ?? $c->guest_name ?? 'Guest', 'status' => $c->status, 'unread_count' => $c->messages()->where('sender_type', 'user')->where('is_read', false)->count(), 'last_message' => $c->lastMessage->message ?? null])]); }
}