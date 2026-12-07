<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Booking\BookingController;
use App\Http\Controllers\Booking\PaymentController;

/* |-------------------------------------------------------------------------- | Booking & Payment Routes - SPA Mode |-------------------------------------------------------------------------- | GET routes for pages return SPA shell, Vue Router handles client-side. | Data is fetched via API endpoints. */

// Booking Routes - SPA shell for Vue Router
Route::get('/book/{slug}', fn() => view('app'))->middleware('auth')->name('booking.create');
Route::post('/book/{slug}', [BookingController::class , 'store'])->middleware(['auth', 'throttle:10,1'])->name('booking.store');
Route::get('/booking/{orderNumber}/payment', fn() => view('app'))->name('booking.payment');
Route::post('/booking/{orderNumber}/confirm-cash', [BookingController::class , 'confirmCash'])->name('booking.confirm-cash')->middleware('throttle:5,1');
Route::get('/booking/{orderNumber}/success', fn() => view('app'))->name('booking.success');

// Edit pending booking
Route::get('/booking/{orderNumber}/edit', fn() => view('app'))->middleware('auth')->name('booking.edit');
Route::put('/booking/{orderNumber}', [BookingController::class , 'update'])->middleware(['auth', 'throttle:10,1'])->name('booking.update');

// Payment Callbacks (Midtrans)
Route::prefix('payment')->name('payment.')->group(function () {
    Route::post('/notification', [PaymentController::class , 'handleNotification'])->name('notification');
    Route::get('/finish', [PaymentController::class , 'finish'])->name('finish');
    Route::get('/unfinish', [PaymentController::class , 'unfinish'])->name('unfinish');
    Route::get('/error', [PaymentController::class , 'error'])->name('error');
    Route::get('/status/{orderNumber}', [PaymentController::class , 'checkStatus'])->name('status');
});
