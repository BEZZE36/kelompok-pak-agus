<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;

/* |-------------------------------------------------------------------------- | Authentication Routes |-------------------------------------------------------------------------- | Guest and authentication-related routes */

Route::middleware('guest')->group(function () {
    // Login - throttle: 5 attempts per minute
    Route::get('/login', [AuthController::class , 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class , 'login'])->middleware('throttle:15,1');

    // Register with OTP - throttle: 5 for register, 3 for OTP
    Route::get('/register', [AuthController::class , 'showRegisterForm'])->name('register');
    Route::post('/register/send-otp', [AuthController::class , 'sendRegisterOtp'])->name('register.send-otp')->middleware('throttle:3,1');
    Route::post('/register/verify-otp', [AuthController::class , 'verifyRegisterOtp'])->name('register.verify-otp')->middleware('throttle:5,1');
    Route::post('/register/resend-otp', [AuthController::class , 'resendRegisterOtp'])->name('register.resend-otp')->middleware('throttle:3,1');

    // Forgot Password with OTP - throttle: 5 for find/reset, 3 for OTP
    Route::get('/forgot-password', [AuthController::class , 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password/find', [AuthController::class , 'findAccount'])->name('password.find')->middleware('throttle:5,1');
    Route::post('/forgot-password/send-otp', [AuthController::class , 'sendResetOtp'])->name('password.send-otp')->middleware('throttle:3,1');
    Route::post('/forgot-password/verify-otp', [AuthController::class , 'verifyResetOtp'])->name('password.verify-otp')->middleware('throttle:5,1');
    Route::post('/forgot-password/resend-otp', [AuthController::class , 'resendResetOtp'])->name('password.resend-otp')->middleware('throttle:3,1');
    Route::post('/forgot-password/reset', [AuthController::class , 'resetPassword'])->name('password.reset')->middleware('throttle:5,1');

    // Google OAuth
    Route::get('/auth/google', [AuthController::class , 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class , 'handleGoogleCallback']);
});

// Logout (requires auth)
Route::post('/logout', [AuthController::class , 'logout'])->name('logout')->middleware('auth');

// Blocked Account Page
Route::get('/account-blocked', function () {
    // For SPA: return the app shell, Vue Router will handle the component
    return view('app');
})->name('account.blocked')->middleware('auth');
