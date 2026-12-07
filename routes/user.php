<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Booking\BookingController;
use App\Http\Controllers\Common\NewsletterController;
use App\Http\Controllers\Destination\DestinationInteractionController;
use App\Http\Controllers\Fauna\FaunaInteractionController;
use App\Http\Controllers\Flora\FloraInteractionController;
use App\Http\Controllers\Gallery\GalleryInteractionController;
use App\Http\Controllers\User\ContentWishlistController;
use App\Http\Controllers\User\DataExportController;
use App\Http\Controllers\User\NotificationController;
use App\Http\Controllers\User\ProfileController;
use App\Http\Controllers\User\UserDashboardController;
use App\Http\Controllers\User\WishlistController;

/* |-------------------------------------------------------------------------- | User Authenticated Routes |-------------------------------------------------------------------------- | Routes that require user authentication */

Route::middleware('auth')->group(function () {

    // ── Dashboard & Bookings ──

    Route::get('/dashboard', [UserDashboardController::class , 'index'])->name('dashboard');
    Route::get('/my-bookings', [UserDashboardController::class , 'bookings'])->name('user.bookings');
    Route::get('/my-reviews', fn() => view('app'))->name('user.reviews');
    Route::post('/my-reviews', [\App\Http\Controllers\User\UserReviewController::class , 'store'])->name('user.reviews.store');
    Route::put('/my-reviews/{review}', [\App\Http\Controllers\User\UserReviewController::class , 'update'])->name('user.reviews.update');
    Route::delete('/my-reviews/{review}', [\App\Http\Controllers\User\UserReviewController::class , 'destroy'])->name('user.reviews.destroy');
    Route::get('/my-bookings/{orderNumber}', fn() => view('app'))->name('user.bookings.show');
    Route::get('/booking/{orderNumber}/ticket', [BookingController::class , 'downloadTicket'])->name('booking.ticket');
    Route::get('/booking/{orderNumber}/invoice', [BookingController::class , 'downloadInvoice'])->name('booking.invoice');

    // ── Profile ──

    Route::get('/profile', fn() => view('app'))->name('user.profile');
    Route::put('/profile', [ProfileController::class , 'update'])->name('user.profile.update');
    Route::put('/profile/password', [ProfileController::class , 'updatePassword'])->name('user.profile.password');
    Route::post('/profile/avatar', [ProfileController::class , 'updateAvatar'])->name('user.profile.avatar');
    Route::delete('/profile/avatar', [ProfileController::class , 'deleteAvatar'])->name('user.profile.avatar.delete');
    Route::delete('/profile/account', [ProfileController::class , 'destroyAccount'])->name('user.profile.destroy');

    // ── Activity Log ──

    Route::get('/activity-log', fn() => view('app'))->name('user.activity-log');
    Route::get('/api/activity-log', [UserDashboardController::class , 'activityLog'])->name('user.api.activity-log');

    // ── Data Export ──

    Route::get('/export-data', [DataExportController::class , 'export'])->name('user.export-data');

    // ── Newsletter ──

    Route::prefix('newsletter')->name('user.newsletter.')->group(function () {
            Route::post('/unsubscribe', [NewsletterController::class , 'unsubscribe'])->name('unsubscribe');
            Route::put('/update-email', [NewsletterController::class , 'updateEmail'])->name('update-email');
            Route::post('/resubscribe', [NewsletterController::class , 'resubscribe'])->name('resubscribe');
        }
        );

        // ── Notifications ──
    
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', fn() => view('app'))->name('index');
            Route::get('/recent', [NotificationController::class , 'getRecent'])->name('recent');
            Route::get('/unread-count', [NotificationController::class , 'getUnreadCount'])->name('unread-count');
            Route::post('/{id}/read', [NotificationController::class , 'markAsRead'])->name('read');
            Route::post('/mark-all-read', [NotificationController::class , 'markAllAsRead'])->name('mark-all-read');
            Route::delete('/clear-all', [NotificationController::class , 'clearAll'])->name('clear-all');
            Route::delete('/{id}', [NotificationController::class , 'destroy'])->name('destroy');
        }
        );

        // Route push didefinisikan di routes/public.php (vapid-public-key & status
    // publik, subscribe/unsubscribe dengan auth). Jangan duplikat di sini agar
    // definisi public tidak tertimpa middleware auth grup user ini.

        // ── Wishlist ──
    
        Route::get('/wishlist', fn() => view('app'))->name('wishlist.index');
        Route::post('/wishlist/{slug}', [WishlistController::class , 'toggle'])->name('wishlist.toggle');

        // ── Gallery Interactions ──
    
        Route::post('/gallery/{gallery}/like', [GalleryInteractionController::class , 'toggleGalleryLike'])->name('gallery.like');
        Route::post('/gallery/{gallery}/wishlist', [GalleryInteractionController::class , 'toggleWishlist'])->name('gallery.wishlist');
        Route::post('/gallery/{gallery}/comment', [GalleryInteractionController::class , 'storeComment'])->name('gallery.comment');
        Route::delete('/gallery/comment/{comment}', [GalleryInteractionController::class , 'deleteComment'])->name('gallery.comment.delete');

        // ── Content Wishlists (Flora, Fauna, Article, News) ──
    
        Route::post('/flora/{slug}/wishlist', [ContentWishlistController::class , 'toggleFlora'])->name('flora.wishlist');
        Route::post('/fauna/{slug}/wishlist', [ContentWishlistController::class , 'toggleFauna'])->name('fauna.wishlist');
        Route::post('/article/{slug}/wishlist', [ContentWishlistController::class , 'toggleArticle'])->name('article.wishlist');
        Route::post('/news/{slug}/wishlist', [ContentWishlistController::class , 'toggleNews'])->name('news.wishlist');
        Route::get('/content-wishlist', [ContentWishlistController::class , 'index'])->name('content.wishlist.index');
        Route::get('/content-wishlist/check', [ContentWishlistController::class , 'check'])->name('content.wishlist.check');

        // ── Content Comments ──
    
        Route::post('/flora/{flora}/comment', [FloraInteractionController::class , 'storeComment'])->name('flora.comment');
        Route::delete('/flora/comment/{comment}', [FloraInteractionController::class , 'deleteComment'])->name('flora.comment.delete');
        Route::post('/fauna/{fauna}/comment', [FaunaInteractionController::class , 'storeComment'])->name('fauna.comment');
        Route::delete('/fauna/comment/{comment}', [FaunaInteractionController::class , 'deleteComment'])->name('fauna.comment.delete');
        Route::post('/api/destinations/{destination}/comment', [DestinationInteractionController::class , 'storeComment'])->name('destinations.comment.store');
    });