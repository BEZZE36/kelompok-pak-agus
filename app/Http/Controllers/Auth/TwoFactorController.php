<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    protected Google2FA $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    /**
     * Verify 2FA code during login.
     */
    public function verify(Request $request): JsonResponse
    {
        $request->validate([
            'admin_id' => 'required|exists:admins,id',
            'code' => 'required|string|digits:6',
        ]);

        $admin = Admin::findOrFail($request->admin_id);

        if (!$admin->two_factor_enabled || !$admin->two_factor_secret) {
            return response()->json([
                'success' => false,
                'message' => '2FA tidak aktif untuk akun ini.',
            ], 400);
        }

        $valid = $this->google2fa->verifyKey(
            $admin->two_factor_secret,
            $request->code
        );

        if (!$valid) {
            return response()->json([
                'success' => false,
                'message' => 'Kode verifikasi tidak valid. Silakan coba lagi.',
            ], 422);
        }

        // Login the admin
        Auth::guard('admin')->login($admin);
        $request->session()->regenerate();
        session(['auth_time_admin' => now()->timestamp]);

        return response()->json([
            'success' => true,
            'message' => 'Verifikasi berhasil.',
            'redirect' => '/admin/dashboard',
        ]);
    }

    /**
     * Get 2FA status for current admin.
     */
    public function status(): JsonResponse
    {
        $admin = auth('admin')->user();

        return response()->json([
            'enabled' => (bool)$admin->two_factor_enabled,
            'confirmed_at' => $admin->two_factor_confirmed_at,
        ]);
    }

    /**
     * Generate 2FA secret and QR code for setup.
     */
    public function setup(): JsonResponse
    {
        $admin = auth('admin')->user();

        if ($admin->two_factor_enabled) {
            return response()->json([
                'success' => false,
                'message' => '2FA sudah aktif. Nonaktifkan terlebih dahulu untuk setup ulang.',
            ], 400);
        }

        $secret = $this->google2fa->generateSecretKey();

        // Store secret temporarily (not yet confirmed)
        $admin->update(['two_factor_secret' => $secret]);

        $qrCodeUrl = $this->google2fa->getQRCodeUrl(
            config('app.name', 'TNLL'),
            $admin->email,
            $secret
        );

        return response()->json([
            'success' => true,
            'secret' => $secret,
            'qr_code_url' => $qrCodeUrl,
        ]);
    }

    /**
     * Confirm 2FA setup with verification code.
     */
    public function confirmSetup(Request $request): JsonResponse
    {
        $request->validate([
            'code' => 'required|string|digits:6',
        ]);

        $admin = auth('admin')->user();

        if (!$admin->two_factor_secret) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan setup 2FA terlebih dahulu.',
            ], 400);
        }

        $valid = $this->google2fa->verifyKey(
            $admin->two_factor_secret,
            $request->code
        );

        if (!$valid) {
            return response()->json([
                'success' => false,
                'message' => 'Kode verifikasi tidak valid. Pastikan kode dari aplikasi authenticator benar.',
            ], 422);
        }

        $admin->update([
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => '2FA berhasil diaktifkan.',
        ]);
    }

    /**
     * Disable 2FA for current admin.
     */
    public function disable(Request $request): JsonResponse
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        $admin = auth('admin')->user();

        if (!password_verify($request->password, $admin->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password tidak valid.',
            ], 422);
        }

        $admin->update([
            'two_factor_secret' => null,
            'two_factor_enabled' => false,
            'two_factor_confirmed_at' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => '2FA berhasil dinonaktifkan.',
        ]);
    }
}
