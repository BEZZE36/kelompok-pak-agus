<?php

use Illuminate\Support\Facades\Route;

/* |-------------------------------------------------------------------------- | Web Routes - Main Entry Point |-------------------------------------------------------------------------- | This file loads all modular route files for better organization. | Each route file is kept under 250 lines for maintainability. | | Route Files: | - public.php      : Home, static pages, PWA | - auth.php        : Login, register, OAuth | - user.php        : User dashboard, profile, notifications | - booking.php     : Booking & payment flow | - content.php     : Destinations, flora, fauna, gallery, blog | - api-web.php     : Public API endpoints | - admin/*.php     : Admin panel routes (split into modules) */

// ============================================
// PUBLIC ROUTES
// ============================================
require __DIR__ . '/public.php';

// ============================================
// AUTHENTICATION ROUTES
// ============================================
require __DIR__ . '/auth.php';

// ============================================
// USER AUTHENTICATED ROUTES
// ============================================
require __DIR__ . '/user.php';

// ============================================
// BOOKING & PAYMENT ROUTES
// ============================================
require __DIR__ . '/booking.php';

// ============================================
// CONTENT ROUTES (Destinations, Flora, Fauna, Gallery, Blog)
// ============================================
require __DIR__ . '/content.php';

// ============================================
// STATELESS PUBLIC API ROUTES (High-Performance Read-Only, No Session Table Lock)
// ============================================
Route::prefix('api')
    ->name('api.')
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        \App\Http\Middleware\CheckBlockedUser::class,
        \App\Http\Middleware\TrackVisitors::class,
    ])
    ->middleware(['throttle:120,1', \App\Http\Middleware\CacheResponse::class . ':60'])
    ->group(function () {
        require __DIR__ . '/api-public.php';
    });

// ============================================
// STATEFUL API ROUTES (Auth, User Profile, Booking, CSRF)
// ============================================
Route::prefix('api')->name('api.')->middleware(['throttle:60,1'])->group(function () {
    require __DIR__ . '/api-web.php';
});

// ============================================
// PRIVATE MEDIA ROUTES (B2 signed redirects)
// ============================================
Route::get('/media/{path}', [App\Http\Controllers\Common\MediaController::class, 'show'])
    ->where('path', '.*')
    ->name('media.show');

// ============================================
// LIVE CHAT ROUTES
// ============================================
Route::prefix('api')->name('api.')->group(function () {
    require __DIR__ . '/chat.php';
});

// ============================================
// ADMIN ROUTES
// ============================================
Route::prefix('admin')->name('admin.')->group(function () {
    require __DIR__ . '/admin/core.php';
    require __DIR__ . '/admin/destinations.php';
    require __DIR__ . '/admin/flora-fauna.php';
    require __DIR__ . '/admin/gallery.php';
    require __DIR__ . '/admin/bookings-users.php';
    require __DIR__ . '/admin/content.php';
    require __DIR__ . '/admin/ai.php';
});

// ============================================
// SPA CATCH-ALL ROUTE
// ============================================
// This must be the LAST route - Vue Router handles all frontend navigation
// All API routes and specific backend routes should be defined above this
// Note: exclusions use ^ to match only at start of path (e.g. /login but not /admin/login)
// Note: health is registered in bootstrap/app.php (after this file loads),
//       so it must be excluded here or the SPA shell would shadow it.
Route::get('/{any}', function () {
    return view('app');
})->where('any', '^(?!api/|media/|sanctum/|push/|health(?:/|$)).*$')
    ->name('spa');
