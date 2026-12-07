<?php

use App\Http\Controllers\Chat\ChatController;
use App\Http\Controllers\Admin\ChatController as AdminChatController;
use Illuminate\Support\Facades\Route;

/* |-------------------------------------------------------------------------- | Live Chat Routes |-------------------------------------------------------------------------- | Real-time chat between users and admins */

// ============================================
// PUBLIC CHAT ENDPOINTS (no auth required)
// ============================================

Route::prefix('live-chat')->group(function () {
    // Check authentication status
    Route::get('/check-auth', [ChatController::class , 'checkAuth'])
        ->name('chat.check-auth');

    // Check admin availability (no auth required)
    Route::get('/admin-status', [ChatController::class , 'adminStatus'])
        ->name('chat.admin-status');
});

// ============================================
// USER CHAT ENDPOINTS (requires authentication)
// ============================================

Route::prefix('live-chat')->middleware(['auth', 'throttle:30,1'])->group(function () {
    // Start or get existing conversation
    Route::post('/start', [ChatController::class , 'startConversation'])
        ->name('chat.start');

    // Get conversation with messages
    Route::get('/conversation/{id}', [ChatController::class , 'getConversation'])
        ->name('chat.conversation');

    // Send message
    Route::post('/message', [ChatController::class , 'sendMessage'])
        ->name('chat.message');

    // Typing indicator
    Route::post('/typing', [ChatController::class , 'typing'])
        ->name('chat.typing');

    // Mark message as read
    Route::post('/read/{messageId}', [ChatController::class , 'markAsRead'])
        ->name('chat.read');

    // End conversation and rate
    Route::post('/end/{id}', [ChatController::class , 'endConversation'])
        ->name('chat.end');
});

// ============================================
// ADMIN CHAT ENDPOINTS (authenticated admins)
// ============================================

Route::prefix('admin/live-chat')->middleware(['web', 'auth:admin', 'throttle:60,1'])->group(function () {
    // Get all conversations
    Route::get('/conversations', [AdminChatController::class , 'index'])
        ->name('admin.chat.index');

    // Get recent conversations for popup
    Route::get('/recent', [AdminChatController::class , 'getRecentConversations'])
        ->name('admin.chat.recent');

    // Get unread count
    Route::get('/unread-count', [AdminChatController::class , 'getUnreadCount'])
        ->name('admin.chat.unread');

    // Get single conversation
    Route::get('/conversation/{id}', [AdminChatController::class , 'show'])
        ->name('admin.chat.show');

    // Send message as admin
    Route::post('/message', [AdminChatController::class , 'sendMessage'])
        ->name('admin.chat.message');

    // Typing indicator
    Route::post('/typing', [AdminChatController::class , 'typing'])
        ->name('admin.chat.typing');

    // Close conversation
    Route::post('/close/{id}', [AdminChatController::class , 'closeConversation'])
        ->name('admin.chat.close');

    // Reopen conversation
    Route::post('/reopen/{id}', [AdminChatController::class , 'reopenConversation'])
        ->name('admin.chat.reopen');

    // Quick Replies
    Route::get('/quick-replies', [AdminChatController::class , 'getQuickReplies'])
        ->name('admin.chat.quick-replies');
    Route::post('/quick-replies/{id}/use', [AdminChatController::class , 'useQuickReply'])
        ->name('admin.chat.quick-reply.use');
    Route::post('/quick-replies', [AdminChatController::class , 'storeQuickReply'])
        ->name('admin.chat.quick-reply.store');
    Route::delete('/quick-replies/{id}', [AdminChatController::class , 'destroyQuickReply'])
        ->name('admin.chat.quick-reply.destroy');
});
