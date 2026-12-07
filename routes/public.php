<?php

use Illuminate\Support\Facades\Route;

/* |-------------------------------------------------------------------------- | Public Routes - SPA Mode |-------------------------------------------------------------------------- | All frontend routes now return the SPA view. | Vue Router handles client-side routing. | Data is fetched via API endpoints. */

// Home Page - SPA will fetch data via API
Route::get('/', fn() => view('app'))->name('home');

// Chatbot - throttle: 30 requests per minute
Route::post('/chat', [App\Http\Controllers\Chat\ChatbotController::class , 'chat'])->name('chat')->middleware('throttle:30,1');
Route::post('/chat/live', [App\Http\Controllers\Chat\ChatbotController::class , 'liveChat'])->name('chat.live')->middleware('throttle:45,1');

// PWA Offline Page
Route::get('/offline', fn() => view('app'))->name('offline');

// Sitemap
Route::get('/sitemap.xml', [App\Http\Controllers\Common\SitemapController::class , 'index'])->name('sitemap');

// Language Switch
Route::get('/lang/{locale}', function ($locale) {
    if (in_array($locale, ['en', 'id'])) {
        session(['locale' => $locale]);
    }
    return back();
})->name('lang.switch');

// Static Pages - All handled by SPA
Route::get('/about', fn() => view('app'))->name('about');
Route::get('/privacy', fn() => view('app'))->name('privacy');
Route::get('/terms', fn() => view('app'))->name('terms');
Route::get('/compare', fn() => view('app'))->name('destinations.compare');
Route::get('/feedback', fn() => redirect()->route('testimonials'))->name('feedback.index');


// Public Announcements API (without api prefix to match existing usage)
Route::get('/api/announcements/public', [App\Http\Controllers\Common\PublicAnnouncementController::class , 'index'])
    ->name('announcements.public');

// Newsletter Subscription
Route::post('/newsletter/subscribe', [App\Http\Controllers\Common\NewsletterController::class , 'subscribe'])
    ->name('newsletter.subscribe')->middleware('throttle:3,1');

// Push Notification Subscription
Route::prefix('push')->name('push.')->group(function () {
    Route::get('/vapid-public-key', [App\Http\Controllers\User\PushSubscriptionController::class , 'vapidPublicKey'])
        ->name('vapid-key');
    Route::post('/subscribe', [App\Http\Controllers\User\PushSubscriptionController::class , 'subscribe'])
        ->name('subscribe')->middleware('auth');
    Route::post('/unsubscribe', [App\Http\Controllers\User\PushSubscriptionController::class , 'unsubscribe'])
        ->name('unsubscribe')->middleware('auth');
    Route::get('/status', [App\Http\Controllers\User\PushSubscriptionController::class , 'status'])
        ->name('status');
});
