<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpMail;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules;

class AuthController extends Controller
{
    /**
     * Show registration form - returns app shell for Vue Router
     */
    public function showRegisterForm()
    {
        return view('app');
    }

    /**
     * Step 1: Send OTP for registration - API-first
     */
    public function sendRegisterOtp(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $cooldown = Otp::canResend($request->email, Otp::TYPE_REGISTER);
        if (!$cooldown['can_resend']) {
            return response()->json([
                'success' => false,
                'message' => "Tunggu {$cooldown['wait_seconds']} detik sebelum mengirim ulang OTP.",
                'errors' => ['otp' => ["Tunggu {$cooldown['wait_seconds']} detik sebelum mengirim ulang OTP."]]
            ], 429);
        }

        $otp = Otp::generateOtp($request->email, Otp::TYPE_REGISTER);

        \Log::info('OTP Generated', [
            'email' => $request->email,
            'otp_code' => $otp->otp_code,
            'expires_at' => $otp->expires_at,
        ]);

        try {
            Mail::to($request->email)->send(new OtpMail($otp->otp_code, 'register', Otp::EXPIRY_SECONDS));
            \Log::info('OTP Email sent successfully', ['email' => $request->email]);

            $attempt = Otp::recordAttempt($request->email, Otp::TYPE_REGISTER);
            $nextCooldown = Otp::getCooldownForAttempt($attempt);

        } catch (\Exception $e) {
            \Log::error('OTP Email failed', [
                'email' => $request->email,
                'error' => $e->getMessage(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim email OTP: ' . $e->getMessage(),
                'errors' => ['email' => ['Gagal mengirim email OTP.']]
            ], 500);
        }

        $request->session()->put('register_data', [
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
            'password' => $request->password,
        ]);

        return response()->json([
            'success' => true,
            'email' => $request->email,
            'type' => 'register',
            'expirySeconds' => Otp::EXPIRY_SECONDS,
            'maskedEmail' => Otp::maskEmail($request->email),
            'nextCooldown' => $nextCooldown ?? 60,
        ]);
    }

    /**
     * Step 2: Verify OTP and create account - API-first
     */
    public function verifyRegisterOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        if (!Otp::verifyOtp($request->email, $request->otp, Otp::TYPE_REGISTER)) {
            return response()->json([
                'success' => false,
                'message' => 'Kode OTP salah atau sudah kedaluwarsa.',
                'errors' => ['otp' => ['Kode OTP salah atau sudah kedaluwarsa.']]
            ], 422);
        }

        Otp::clearAttempts($request->email, Otp::TYPE_REGISTER);

        $registerData = $request->session()->get('register_data');
        if (!$registerData || $registerData['email'] !== $request->email) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi pendaftaran tidak valid. Silakan daftar ulang.',
                'redirect' => route('register', [], false)
            ], 400);
        }

        $user = User::create([
            'name' => $registerData['name'],
            'email' => $registerData['email'],
            'phone' => $registerData['phone'],
            'password' => Hash::make($registerData['password']),
            'status' => User::STATUS_ACTIVE,
            'email_verified_at' => now(),
        ]);

        $request->session()->forget('register_data');

        Auth::login($user);

        // Store login time for password change detection
        $request->session()->put('auth_time_web', now()->timestamp);

        return response()->json([
            'success' => true,
            'message' => 'Selamat datang di TNLL Explore!',
            'redirect' => '/'
        ]);
    }

    /**
     * Resend OTP for registration - API-first
     */
    public function resendRegisterOtp(Request $request)
    {
        \Log::info('Resend OTP called', ['email' => $request->email]);

        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $registerData = $request->session()->get('register_data');
        if (!$registerData || $registerData['email'] !== $request->email) {
            \Log::warning('Resend OTP - invalid session', ['email' => $request->email]);
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak valid.',
            ], 400);
        }

        $cooldown = Otp::canResend($request->email, Otp::TYPE_REGISTER);
        \Log::info('Resend OTP - cooldown check', $cooldown);

        if (!$cooldown['can_resend']) {
            return response()->json([
                'success' => false,
                'message' => "Tunggu {$cooldown['wait_seconds']} detik.",
                'wait_seconds' => $cooldown['wait_seconds'],
            ], 429);
        }

        $otp = Otp::generateOtp($request->email, Otp::TYPE_REGISTER);

        try {
            Mail::to($request->email)->send(new OtpMail($otp->otp_code, 'register', Otp::EXPIRY_SECONDS));
            \Log::info('Resend OTP - email sent, recording attempt');

            $attempt = Otp::recordAttempt($request->email, Otp::TYPE_REGISTER);
            $nextCooldown = Otp::getCooldownForAttempt($attempt);

            \Log::info('Resend OTP - attempt recorded', [
                'attempt' => $attempt,
                'next_cooldown' => $nextCooldown,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim email.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'OTP berhasil dikirim ulang.',
            'expiry_seconds' => Otp::EXPIRY_SECONDS,
            'next_cooldown' => $nextCooldown,
            'attempt' => $attempt,
        ]);
    }

    /**
     * Show forgot password form - returns app shell for Vue Router
     */
    public function showForgotPassword()
    {
        return view('app');
    }

    /**
     * Find account by email, username, or phone - API-first
     */
    public function findAccount(Request $request)
    {
        $request->validate([
            'search' => ['required', 'string', 'min:3'],
        ]);

        $search = $request->search;

        \Log::info('Finding account', ['search' => $search]);

        $user = User::where('email', $search)
            ->orWhere('username', $search)
            ->orWhere('phone', $search)
            ->first();

        if (!$user) {
            $user = User::where('email', 'ilike', "%{$search}%")
                ->orWhere('username', 'ilike', "%{$search}%")
                ->orWhere('phone', 'ilike', "%{$search}%")
                ->first();
        }

        \Log::info('Account search result', [
            'search' => $search,
            'found' => $user ? true : false,
            'user_id' => $user?->id,
        ]);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Akun tidak ditemukan.',
                'errors' => ['search' => ['Akun tidak ditemukan.']]
            ], 404);
        }

        $request->session()->put('reset_user_id', $user->id);

        return response()->json([
            'success' => true,
            'step' => 2,
            'account' => [
                'username' => Otp::maskUsername($user->username),
                'email' => Otp::maskEmail($user->email),
                'phone' => Otp::maskPhone($user->phone),
                'avatar' => $user->avatar_url,
            ],
        ]);
    }

    /**
     * Send OTP for password reset - API-first
     */
    public function sendResetOtp(Request $request)
    {
        $userId = $request->session()->get('reset_user_id');
        if (!$userId) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak valid. Silakan cari akun Anda kembali.',
                'redirect' => route('password.request', [], false)
            ], 400);
        }

        $user = User::find($userId);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Akun tidak ditemukan.',
                'redirect' => route('password.request', [], false)
            ], 404);
        }

        $cooldown = Otp::canResend($user->email, Otp::TYPE_RESET);
        if (!$cooldown['can_resend']) {
            return response()->json([
                'success' => false,
                'message' => "Tunggu {$cooldown['wait_seconds']} detik sebelum mengirim ulang OTP.",
                'errors' => ['otp' => ["Tunggu {$cooldown['wait_seconds']} detik sebelum mengirim ulang OTP."]]
            ], 429);
        }

        $otp = Otp::generateOtp($user->email, Otp::TYPE_RESET);

        try {
            Mail::to($user->email)->send(new OtpMail($otp->otp_code, 'reset', Otp::EXPIRY_SECONDS));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim email OTP. Silakan coba lagi.',
                'errors' => ['email' => ['Gagal mengirim email OTP.']]
            ], 500);
        }

        return response()->json([
            'success' => true,
            'email' => $user->email,
            'type' => 'reset',
            'expirySeconds' => Otp::EXPIRY_SECONDS,
            'maskedEmail' => Otp::maskEmail($user->email),
        ]);
    }

    /**
     * Verify OTP for password reset - API-first
     */
    public function verifyResetOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $userId = $request->session()->get('reset_user_id');
        $user = User::find($userId);

        if (!$user || $user->email !== $request->email) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak valid.',
                'redirect' => route('password.request', [], false)
            ], 400);
        }

        if (!Otp::verifyOtp($request->email, $request->otp, Otp::TYPE_RESET)) {
            return response()->json([
                'success' => false,
                'message' => 'Kode OTP salah atau sudah kedaluwarsa.',
                'errors' => ['otp' => ['Kode OTP salah atau sudah kedaluwarsa.']]
            ], 422);
        }

        $request->session()->put('reset_otp_verified', true);

        return response()->json([
            'success' => true,
            'email' => $user->email,
        ]);
    }

    /**
     * Resend OTP for password reset - API-first
     */
    public function resendResetOtp(Request $request)
    {
        $userId = $request->session()->get('reset_user_id');
        $user = User::find($userId);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak valid.',
            ], 400);
        }

        $cooldown = Otp::canResend($user->email, Otp::TYPE_RESET);
        if (!$cooldown['can_resend']) {
            return response()->json([
                'success' => false,
                'message' => "Tunggu {$cooldown['wait_seconds']} detik.",
                'wait_seconds' => $cooldown['wait_seconds'],
            ], 429);
        }

        $otp = Otp::generateOtp($user->email, Otp::TYPE_RESET);

        try {
            Mail::to($user->email)->send(new OtpMail($otp->otp_code, 'reset', Otp::EXPIRY_SECONDS));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim email.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'OTP berhasil dikirim ulang.',
            'expiry_seconds' => Otp::EXPIRY_SECONDS,
        ]);
    }

    /**
     * Reset password - API-first
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $userId = $request->session()->get('reset_user_id');
        $otpVerified = $request->session()->get('reset_otp_verified');

        if (!$userId || !$otpVerified) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak valid. Silakan ulangi proses reset password.',
                'redirect' => route('password.request', [], false)
            ], 400);
        }

        $user = User::find($userId);
        if (!$user || $user->email !== $request->email) {
            return response()->json([
                'success' => false,
                'message' => 'Akun tidak ditemukan.',
                'redirect' => route('password.request', [], false)
            ], 404);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        $request->session()->forget(['reset_user_id', 'reset_otp_verified']);

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diubah. Silakan login dengan password baru.',
            'redirect' => route('login', [], false)
        ]);
    }

    /**
     * Show login form - returns app shell for Vue Router
     */
    public function showLoginForm()
    {
        return view('app');
    }

    /**
     * Handle user login - API-first
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $request->email)->first();
        if ($user && $user->password === null && $user->google_id !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini terdaftar menggunakan Google. Silakan login dengan Google.',
                'errors' => ['email' => ['Akun ini terdaftar menggunakan Google.']]
            ], 422);
        }

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            // Store login time for password change detection
            $request->session()->put('auth_time_web', now()->timestamp);

            Auth::user()->update([
                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Selamat datang kembali!',
                'redirect' => '/'
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Email atau password tidak valid.',
            'errors' => ['email' => ['Email atau password tidak valid.']]
        ], 401);
    }

    /**
     * Handle user logout - API-first
     */
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'message' => 'Anda telah keluar dari akun.',
            'redirect' => '/'
        ]);
    }

    /**
     * Redirect to Google OAuth - returns redirect response
     */
    public function redirectToGoogle()
    {
        return \Laravel\Socialite\Facades\Socialite::driver('google')->redirect();
    }

    /**
     * Handle Google OAuth callback - API-first with redirects
     */
    public function handleGoogleCallback()
    {
        try {
            /** @var \Laravel\Socialite\Two\User $googleUser */
            $googleUser = \Laravel\Socialite\Facades\Socialite::driver('google')->user();

            $user = User::where('google_id', $googleUser->id)->first();

            if ($user) {
                Auth::login($user);
                session(['auth_time_web' => now()->timestamp]);
                $user->updateLoginInfo();
                return redirect()->intended('/')
                    ->with('success', 'Selamat datang kembali!');
            }

            $existingUser = User::where('email', $googleUser->email)->first();

            \Log::info('Google OAuth - checking existing user', [
                'email' => $googleUser->email,
                'existing_user_found' => $existingUser ? true : false,
                'has_password' => $existingUser ? !empty($existingUser->password) : null,
                'has_google_id' => $existingUser ? !empty($existingUser->google_id) : null,
            ]);

            if ($existingUser) {
                if (!empty($existingUser->password)) {
                    return redirect()->route('login')->withErrors([
                        'email' => 'Email Google Anda (' . $googleUser->email . ') sudah terdaftar menggunakan password. Silakan login dengan email dan password, atau gunakan fitur Lupa Password untuk reset.',
                    ]);
                }

                $existingUser->update([
                    'google_id' => $googleUser->id,
                    'avatar' => $googleUser->avatar ?? $existingUser->avatar,
                ]);
                Auth::login($existingUser);
                session(['auth_time_web' => now()->timestamp]);
                $existingUser->updateLoginInfo();
                return redirect()->intended('/')
                    ->with('success', 'Selamat datang kembali!');
            }

            $newUser = User::create([
                'name' => $googleUser->name,
                'email' => $googleUser->email,
                'google_id' => $googleUser->id,
                'password' => null,
                'avatar' => $googleUser->avatar,
                'status' => 'active',
                'email_verified_at' => now(),
            ]);

            Auth::login($newUser);
            session(['auth_time_web' => now()->timestamp]);
            return redirect()->intended('/')
                ->with('success', 'Selamat datang di TNLL Explore!');

        } catch (\Exception $e) {
            \Log::error('Google OAuth failed', ['error' => $e->getMessage()]);
            return redirect()->route('login')->withErrors([
                'email' => 'Login dengan Google gagal, silakan coba lagi.',
            ]);
        }
    }
}
