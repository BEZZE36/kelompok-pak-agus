<?php

use Illuminate\Support\Facades\Broadcast;
use App\Models\ChatConversation;

// User notification channel
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int)$user->id === (int)$id;
});

// Private channel for specific chat conversation
Broadcast::channel('chat.conversation.{conversationId}', function ($user, $conversationId) {
    $conversation = ChatConversation::find($conversationId);

    if (!$conversation) {
        return false;
    }

    // Check if user is participant (logged in user)
    if ($user && $conversation->user_id === $user->id) {
        return true;
    }

    // Check if admin
    if (auth('admin')->check()) {
        return true;
    }

    // Guest access via session
    $sessionId = session()->getId();
    if ($conversation->session_id === $sessionId) {
        return true;
    }

    return false;
});

// Admin chat panel channel - only authenticated admins
Broadcast::channel('chat.admin', function ($user) {
    // Check if authenticated as admin
    return auth('admin')->check();
});
