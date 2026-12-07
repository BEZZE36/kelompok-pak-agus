<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Common\HomeApiController;
use App\Http\Controllers\Booking\BookingController;
use App\Http\Controllers\Booking\CouponValidationController;
use App\Http\Controllers\Common\SearchController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\UserReviewController;
use App\Http\Controllers\User\WishlistController;
use App\Http\Controllers\User\NotificationController;

/*
|--------------------------------------------------------------------------
| Stateful API Routes (Session & Auth Aware)
|--------------------------------------------------------------------------
| Endpoints requiring user session, CSRF tokens, authentication, or personalization.
*/

// ============================================
// AUTH & SESSION API ENDPOINTS (for SPA)
// ============================================

// Get current authenticated user (for layouts)
Route::get('/auth/user', [HomeApiController::class, 'authUser'])->name('auth.user');

// Shared public layout bootstrap (includes user state + announcements + siteinfo)
Route::get('/public/bootstrap', [HomeApiController::class, 'publicBootstrap'])->name('public.bootstrap');

// Check auth status (for route guards)
Route::get('/auth/check', [HomeApiController::class, 'authCheck'])->name('auth.check');

// Session validation for real-time updates (polling endpoint)
Route::get('/auth/session-check', [HomeApiController::class, 'sessionCheck'])->middleware('auth')->name('auth.session-check');

// ============================================
// SEARCH HISTORY (Auth-dependent)
// ============================================
Route::get('/search/history', [SearchController::class, 'getHistory'])->name('search.history');
Route::post('/search/history', [SearchController::class, 'saveToHistory'])->name('search.history.save');
Route::delete('/search/history', [SearchController::class, 'clearHistory'])->name('search.history.clear');
Route::delete('/search/history/{id}', [SearchController::class, 'deleteHistoryItem'])->name('search.history.delete');

// ============================================
// USER VALIDATION & ACCOUNT STATUS
// ============================================
Route::get('/user/check-status', [HomeApiController::class, 'checkUserStatus'])->name('user.check-status');
Route::post('/user/check-unique', [HomeApiController::class, 'checkUnique'])->middleware('throttle:10,1')->name('user.check-unique');
Route::post('/newsletter/check-email', [HomeApiController::class, 'checkNewsletterEmail'])->middleware('throttle:10,1')->name('newsletter.check-email');
Route::post('/user/verify-password', [HomeApiController::class, 'verifyPassword'])->middleware('throttle:5,1')->name('user.verify-password');

// ============================================
// BOOKING API ENDPOINTS (Session / Cart / Payment)
// ============================================
Route::post('/coupon/validate', [CouponValidationController::class, 'validateCoupon'])->name('coupon.validate');
Route::get('/book/{slug}', [BookingController::class, 'create'])->name('booking.create.data');
Route::get('/booking/{orderNumber}/payment', [BookingController::class, 'payment'])->name('booking.payment.data');
Route::get('/booking/{orderNumber}/success', [BookingController::class, 'success'])->name('booking.success.data');
Route::get('/booking/{orderNumber}/edit', [BookingController::class, 'edit'])->name('booking.edit.data');
Route::get('/booking/{orderNumber}', [BookingController::class, 'show'])->name('booking.show.data');

// ============================================
// USER PROFILE & DASHBOARD API ENDPOINTS
// ============================================
Route::get('/user/profile', [ProfileController::class, 'show'])->name('user.profile.data');
Route::get('/user/reviews', [UserReviewController::class, 'index'])->name('user.reviews.data');
Route::get('/user/bookings/{orderNumber}', [BookingController::class, 'show'])->name('user.bookings.show.data');
Route::get('/user/wishlist', [WishlistController::class, 'index'])->name('user.wishlist.data');
Route::get('/user/notifications', [NotificationController::class, 'index'])->name('user.notifications.data');

Route::get('/newsletter/status', function () {
    $user = auth()->user();

    if (!$user) {
        return response()->json([
            'has_subscription' => false,
            'is_active' => false,
            'disabled_by_admin' => false,
        ]);
    }

    $subscription = App\Models\NewsletterSubscriber::where('user_id', $user->id)->first();

    if (!$subscription) {
        return response()->json([
            'has_subscription' => false,
            'is_active' => false,
            'disabled_by_admin' => false,
        ]);
    }

    return response()->json([
        'has_subscription' => true,
        'is_active' => $subscription->is_active,
        'disabled_by_admin' => $subscription->disabled_by_admin ?? false,
        'email' => $subscription->email,
    ]);
})->name('newsletter.status');
