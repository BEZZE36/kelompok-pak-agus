<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\AdminLoginRequest;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminAuthController extends Controller
{
    /**
     * Show admin login form - returns app shell for Vue Router
     */
    public function showLoginForm()
    {
        return view('app');
    }

    /**
     * Handle admin login - API-first response
     */
    public function login(AdminLoginRequest $request)
    {
        $credentials = $request->only('email', 'password');

        if (Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            $admin = Auth::guard('admin')->user();

            // Check if admin account is active
            if (!$admin->is_active) {
                Auth::guard('admin')->logout();
                return response()->json([
                    'success' => false,
                    'redirect' => route('admin.account.blocked', [], false),
                    'message' => 'Akun Anda dinonaktifkan.'
                ], 403);
            }

            // Check if 2FA is enabled
            if ($admin->hasTwoFactorEnabled()) {
                // Don't complete login yet — store admin ID for 2FA verify step
                Auth::guard('admin')->logout();
                $request->session()->put('2fa_admin_id', $admin->id);
                $request->session()->put('2fa_remember', $request->remember);

                return response()->json([
                    'success' => true,
                    'requires_2fa' => true,
                    'message' => 'Masukkan kode verifikasi 2FA.',
                    'redirect' => '/admin/two-factor/verify',
                ]);
            }

            // No 2FA — proceed with normal login
            // Logout user guard to prevent cross-tab session conflict
            Auth::guard('web')->logout();

            $request->session()->regenerate();
            $request->session()->put('auth_time_admin', now()->timestamp);

            \App\Models\ActivityLog::log(
                'login',
                'Admin ' . $admin->name . ' login',
                null
            );

            return response()->json([
                'success' => true,
                'message' => 'Selamat datang di Admin Panel!',
                'redirect' => '/admin/dashboard',
                'admin' => [
                    'id' => $admin->id,
                    'name' => $admin->name,
                    'email' => $admin->email,
                ]
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Email atau password tidak valid.',
            'errors' => ['email' => ['Email atau password tidak valid.']]
        ], 401);
    }

    /**
     * Handle admin logout - API-first response
     */
    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'message' => 'Anda telah keluar dari admin panel.',
            'redirect' => '/admin/login'
        ]);
    }
}
