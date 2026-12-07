<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\TicketController as AdminTicketController;

/*
|--------------------------------------------------------------------------
| Admin Routes - Bookings, Users, Tickets (SPA Compatible)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:admin', 'menu.access'])->group(function () {
    // ============ BOOKINGS (SPA Compatible) ============
    // View Routes - return app shell for Vue Router
    Route::get('bookings', fn() => view('app'))->name('bookings.index');
    Route::get('bookings/create', fn() => view('app'))->name('bookings.create');
    Route::get('bookings/{booking}', fn() => view('app'))->name('bookings.show');
    Route::get('bookings/{booking}/edit', fn() => view('app'))->name('bookings.edit');

    // API Routes - return JSON data
    Route::prefix('bookings')->name('bookings.')->group(function () {
        Route::get('/api/list', [AdminBookingController::class, 'index'])->name('api.index');
        Route::get('/api/create', [AdminBookingController::class, 'create'])->name('api.create');
        Route::get('/api/{booking}', [AdminBookingController::class, 'show'])->name('api.show');
        Route::get('/api/{booking}/edit', [AdminBookingController::class, 'edit'])->name('api.edit');
        Route::post('/', [AdminBookingController::class, 'store'])->name('store');
        Route::put('/{booking}', [AdminBookingController::class, 'update'])->name('update');
        Route::patch('/{booking}/status', [AdminBookingController::class, 'updateStatus'])->name('update-status');
        Route::post('/{booking}/cancel', [AdminBookingController::class, 'cancel'])->name('cancel');
        Route::post('/{booking}/send-ticket', [AdminBookingController::class, 'sendTicket'])->name('send-ticket');
        Route::get('/{booking}/invoice', [AdminBookingController::class, 'downloadInvoice'])->name('invoice');
        Route::delete('/{booking}', [AdminBookingController::class, 'destroy'])->name('destroy');
    });
    Route::get('/bookings-export', [AdminBookingController::class, 'export'])->name('bookings.export');

    // ============ BOOKINGS API ============
    Route::get('/api/bookings/pending-count', [AdminBookingController::class, 'pendingCount'])->name('api.bookings.pending-count');

    // ============ URL ALIASES (for backwards compatibility) ============
    Route::get('/scan', fn() => redirect()->route('admin.tickets.scan'))->name('scan.redirect');
    Route::get('/galleries', fn() => redirect()->route('admin.gallery.index'))->name('galleries.redirect');
    Route::get('/reports', fn() => redirect()->route('admin.analytics.index'))->name('reports.redirect');

    // ============ USERS (SPA Compatible) ============
    // View Routes - return app shell for Vue Router
    Route::get('users', fn() => view('app'))->name('users.index');
    Route::get('users/create', fn() => view('app'))->name('users.create');
    Route::get('users/{user}', fn() => view('app'))->name('users.show');
    Route::get('users/{user}/edit', fn() => view('app'))->name('users.edit');

    // API Routes - return JSON data
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/api/list', [AdminUserController::class, 'index'])->name('api.index');
        Route::get('/api/create', [AdminUserController::class, 'create'])->name('api.create');
        Route::get('/api/{user}', [AdminUserController::class, 'show'])->name('api.show');
        Route::get('/api/{user}/edit', [AdminUserController::class, 'edit'])->name('api.edit');
        Route::post('/', [AdminUserController::class, 'store'])->name('store');
        Route::put('/{user}', [AdminUserController::class, 'update'])->name('update');
        Route::patch('/{user}/status', [AdminUserController::class, 'updateStatus'])->name('update-status');
        Route::post('/{user}/block', [AdminUserController::class, 'block'])->name('block');
        Route::post('/{user}/unblock', [AdminUserController::class, 'unblock'])->name('unblock');
        Route::delete('/{user}', [AdminUserController::class, 'destroy'])->name('destroy');
    });

    // ============ TICKETS (SPA Compatible) ============
    // View Routes - return app shell for Vue Router
    Route::get('tickets', fn() => view('app'))->name('tickets.index');
    Route::get('tickets/scan', fn() => view('app'))->name('tickets.scan');
    Route::get('tickets/validate', fn() => view('app'))->name('tickets.validate');
    Route::get('tickets/{ticket}', fn() => view('app'))->name('tickets.show');

    // API Routes - return JSON data
    Route::prefix('tickets')->name('tickets.')->group(function () {
        Route::get('/api/list', [AdminTicketController::class, 'index'])->name('api.index');
        Route::get('/api/validate', [AdminTicketController::class, 'validatePage'])->name('api.validate');
        Route::get('/api/{ticket}', [AdminTicketController::class, 'show'])->name('api.show');
        Route::post('/redeem', [AdminTicketController::class, 'redeem'])->name('redeem');
        Route::post('/{ticket}/manual-validate', [AdminTicketController::class, 'manualValidate'])->name('manual-validate');
        Route::get('/check/{code}', [AdminTicketController::class, 'checkStatus'])->name('check-status');
    });

    // Ticket Scanner API
    Route::post('/tickets/validate', [\App\Http\Controllers\Admin\TicketScanController::class, 'checkTicket'])->name('tickets.scan.check');
    Route::post('/tickets/process-payment', [\App\Http\Controllers\Admin\TicketScanController::class, 'processPayment'])->name('tickets.process-payment');
    Route::post('/tickets/validate-entry', [\App\Http\Controllers\Admin\TicketScanController::class, 'validateEntry'])->name('tickets.validate-entry');

    // ============ COUPONS (SPA Compatible) ============
    // View Routes - return app shell for Vue Router
    Route::get('coupons', fn() => view('app'))->name('coupons.index');
    Route::get('coupons/create', fn() => view('app'))->name('coupons.create');
    Route::get('coupons/{coupon}', fn() => view('app'))->name('coupons.show');
    Route::get('coupons/{coupon}/edit', fn() => view('app'))->name('coupons.edit');

    // API Routes - return JSON data
    Route::get('coupons/api/list', [\App\Http\Controllers\Admin\CouponController::class, 'index'])->name('coupons.api.index');
    Route::get('coupons/api/create', [\App\Http\Controllers\Admin\CouponController::class, 'create'])->name('coupons.api.create');
    Route::get('coupons/api/{coupon}', [\App\Http\Controllers\Admin\CouponController::class, 'show'])->name('coupons.api.show');
    Route::get('coupons/api/{coupon}/edit', [\App\Http\Controllers\Admin\CouponController::class, 'edit'])->name('coupons.api.edit');

    // CRUD Actions
    Route::post('coupons', [\App\Http\Controllers\Admin\CouponController::class, 'store'])->name('coupons.store');
    Route::put('coupons/{coupon}', [\App\Http\Controllers\Admin\CouponController::class, 'update'])->name('coupons.update');
    Route::delete('coupons/{coupon}', [\App\Http\Controllers\Admin\CouponController::class, 'destroy'])->name('coupons.destroy');
    Route::post('/coupons/{coupon}/toggle', [\App\Http\Controllers\Admin\CouponController::class, 'toggle'])->name('coupons.toggle');
});
