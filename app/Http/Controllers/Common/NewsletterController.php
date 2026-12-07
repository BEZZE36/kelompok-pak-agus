<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;

use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NewsletterController extends Controller
{
    /**
     * Subscribe to newsletter - API-first
     */
    public function subscribe(Request $request)
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda harus login terlebih dahulu untuk berlangganan newsletter.',
                'errors' => ['email' => ['Anda harus login terlebih dahulu.']]
            ], 401);
        }

        $user = Auth::user();

        $existingSubscription = NewsletterSubscriber::where('user_id', $user->id)->first();
        if ($existingSubscription) {
            if ($existingSubscription->disabled_by_admin) {
                return response()->json([
                    'success' => false,
                    'message' => 'Langganan newsletter Anda telah dinonaktifkan oleh admin.',
                    'errors' => ['email' => ['Hubungi admin untuk mengaktifkan kembali.']]
                ], 403);
            }

            if ($existingSubscription->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda sudah berlangganan newsletter.',
                    'errors' => ['email' => ['Anda sudah berlangganan newsletter.']]
                ], 422);
            } else {
                $existingSubscription->update([
                    'email' => strtolower(trim($request->email)),
                    'is_active' => true,
                    'subscribed_at' => now(),
                    'unsubscribed_at' => null,
                    'ip_address' => $request->ip(),
                ]);
                return response()->json([
                    'success' => true,
                    'message' => 'Langganan newsletter Anda telah diaktifkan kembali!'
                ]);
            }
        }

        $validated = $request->validate([
            'email' => 'required|email:rfc,dns|max:255|unique:newsletter_subscribers,email',
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar di newsletter.',
        ]);

        try {
            NewsletterSubscriber::create([
                'user_id' => $user->id,
                'email' => strtolower(trim($validated['email'])),
                'name' => $user->name,
                'is_active' => true,
                'disabled_by_admin' => false,
                'subscribed_at' => now(),
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Terima kasih! Anda telah berlangganan newsletter kami.'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan. Silakan coba lagi.',
                'errors' => ['email' => ['Terjadi kesalahan.']]
            ], 500);
        }
    }

    /**
     * Unsubscribe from newsletter - API-first
     */
    public function unsubscribe(Request $request)
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda harus login terlebih dahulu.'
            ], 401);
        }

        $user = Auth::user();
        $subscription = NewsletterSubscriber::where('user_id', $user->id)->first();

        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki langganan newsletter aktif.'
            ], 404);
        }

        if (!$subscription->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Langganan newsletter Anda sudah tidak aktif.'
            ], 422);
        }

        $subscription->update([
            'is_active' => false,
            'unsubscribed_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Anda telah berhenti berlangganan newsletter.'
        ]);
    }

    /**
     * Update newsletter email - API-first
     */
    public function updateEmail(Request $request)
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda harus login terlebih dahulu.'
            ], 401);
        }

        $user = Auth::user();
        $subscription = NewsletterSubscriber::where('user_id', $user->id)->first();

        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki langganan newsletter.'
            ], 404);
        }

        if ($subscription->disabled_by_admin) {
            return response()->json([
                'success' => false,
                'message' => 'Langganan newsletter Anda telah dinonaktifkan oleh admin.'
            ], 403);
        }

        $validated = $request->validate([
            'newsletter_email' => 'required|email:rfc,dns|max:255|unique:newsletter_subscribers,email,' . $subscription->id,
        ], [
            'newsletter_email.required' => 'Email wajib diisi.',
            'newsletter_email.email' => 'Format email tidak valid.',
            'newsletter_email.unique' => 'Email ini sudah digunakan untuk newsletter lain.',
        ]);

        $subscription->update([
            'email' => strtolower(trim($validated['newsletter_email'])),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Email newsletter berhasil diperbarui!'
        ]);
    }

    /**
     * Resubscribe to newsletter - API-first
     */
    public function resubscribe(Request $request)
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda harus login terlebih dahulu.'
            ], 401);
        }

        $user = Auth::user();
        $subscription = NewsletterSubscriber::where('user_id', $user->id)->first();

        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum pernah berlangganan newsletter.'
            ], 404);
        }

        if ($subscription->disabled_by_admin) {
            return response()->json([
                'success' => false,
                'message' => 'Langganan newsletter Anda telah dinonaktifkan oleh admin. Hubungi admin untuk mengaktifkan kembali.'
            ], 403);
        }

        if ($subscription->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah berlangganan newsletter.'
            ], 422);
        }

        $subscription->update([
            'is_active' => true,
            'subscribed_at' => now(),
            'unsubscribed_at' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Anda telah berlangganan kembali ke newsletter!'
        ]);
    }
}
