<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\Storage\MediaStorageService;

use App\Http\Requests\User\UpdateAvatarRequest;
use App\Http\Requests\User\UpdatePasswordRequest;
use App\Http\Requests\User\UpdateProfileRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\NewsletterSubscriber;

class ProfileController extends Controller
{
    /**
     * Show the user's profile - API-first
     */
    public function show()
    {
        $user = Auth::user();

        $stats = [
            'totalBookings' => $user->bookings()->count(),
            'completedBookings' => $user->bookings()->where('status', 'paid')->count(),
            'totalSpent' => 'Rp ' . number_format($user->bookings()->where('status', 'paid')->sum('total_amount'), 0, ',', '.'),
            'memberSince' => $user->created_at->format('M Y'),
        ];

        $newsletterSubscription = NewsletterSubscriber::where('user_id', $user->id)->first();

        $userData = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'username' => $user->username,
            'address' => $user->address,
            'avatar' => $user->avatar,
            'avatar_url' => $user->avatar_url,
            'google_id' => $user->google_id,
            'created_at' => $user->created_at,
        ];

        return response()->json([
            'stats' => $stats,
            'newsletterSubscription' => $newsletterSubscription,
            'userData' => $userData,
        ]);
    }


    /**
     * Update the user's profile - API-first
     */
    public function update(UpdateProfileRequest $request)
    {
        $user = Auth::user();

        $validated = $request->validated();

        $user->update($validated);

        \App\Models\ActivityLog::log('profile_update', 'User ' . $user->name . ' updated profile');

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui!',
            'user' => $user->fresh()
        ]);
    }

    /**
     * Update the user's password - API-first
     */
    public function updatePassword(UpdatePasswordRequest $request)
    {
        $user = Auth::user();

        $validated = $request->validated();

        $user->password = Hash::make($validated['password']);
        $user->save();

        \App\Models\ActivityLog::log('password_change', 'User ' . $user->name . ' changed password');

        return response()->json([
            'success' => true,
            'message' => 'Password berhasil diperbarui!'
        ]);
    }

    /**
     * Update the user's avatar - API-first
     */
    public function updateAvatar(UpdateAvatarRequest $request)
    {

        $user = Auth::user();

        app(MediaStorageService::class)->delete($user->avatar);

        $path = app(MediaStorageService::class)->putFile('avatars', $request->file('avatar'));

        $user->update(['avatar' => $path]);

        \App\Models\ActivityLog::log('avatar_update', 'User ' . $user->name . ' updated avatar');

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil diperbarui!',
            'avatar_url' => $user->fresh()->avatar_url
        ]);
    }

    /**
     * Delete the user's avatar - API-first
     */
    public function deleteAvatar()
    {
        $user = Auth::user();

        app(MediaStorageService::class)->delete($user->avatar);

        $user->update(['avatar' => null]);

        \App\Models\ActivityLog::log('avatar_update', 'User ' . $user->name . ' deleted avatar');

        return response()->json([
            'success' => true,
            'message' => 'Foto profil berhasil dihapus!'
        ]);
    }

    /**
     * Delete / deactivate the user's account (GDPR compliance).
     * Anonymizes data and soft-deletes the user.
     */
    public function destroyAccount(Request $request)
    {
        $request->validate([
            'password' => 'required|string',
            'reason' => 'nullable|string|max:500',
        ], [
            'password.required' => 'Password wajib diisi untuk konfirmasi penghapusan akun.',
        ]);

        $user = Auth::user();

        // Verify password
        if (!Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Password yang Anda masukkan salah.',
            ], 422);
        }

        // Log before deletion
        \App\Models\ActivityLog::log(
            'account_delete',
            'User ' . $user->name . ' requested account deletion. Reason: ' . ($request->reason ?? 'Tidak disebutkan')
        );

        // Delete avatar file if exists
        app(MediaStorageService::class)->delete($user->avatar);

        // Anonymize personal data (GDPR: right to be forgotten)
        $user->update([
            'name' => 'Pengguna Dihapus',
            'email' => 'deleted_' . $user->id . '_' . time() . '@deleted.local',
            'phone' => null,
            'address' => null,
            'avatar' => null,
            'google_id' => null,
            'username' => 'deleted_user_' . $user->id,
        ]);

        // Soft-delete the user
        $user->delete();

        // Invalidate session
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'message' => 'Akun Anda telah berhasil dihapus. Kami menyesal Anda pergi.',
        ]);
    }
}
