<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserReviewController extends Controller
{
    /**
     * List user's reviews.
     */
    public function index()
    {
        $reviews = Auth::user()->reviews()
            ->with(['destination.images', 'publicReplies'])
            ->latest()
            ->paginate(10);

        return response()->json(compact('reviews'));
    }

    /**
     * Store a new review.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'destination_id' => 'required|exists:destinations,id',
            'rating' => 'required|integer|min:1|max:5',
            'message' => 'required|string|max:1000',
            'subject' => 'nullable|string|max:255',
            'is_anonymous' => 'boolean',
        ], [
            'destination_id.required' => 'Destinasi wajib dipilih.',
            'rating.required' => 'Rating wajib diisi.',
            'rating.min' => 'Rating minimal 1.',
            'rating.max' => 'Rating maksimal 5.',
            'message.required' => 'Pesan ulasan wajib diisi.',
            'message.max' => 'Pesan maksimal 1000 karakter.',
        ]);

        $user = Auth::user();

        // Check if user already reviewed this destination
        $existing = Feedback::where('user_id', $user->id)
            ->where('destination_id', $validated['destination_id'])
            ->first();

        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'Anda sudah pernah memberikan ulasan untuk destinasi ini.',
            ], 422);
        }

        $review = Feedback::create([
            'user_id' => $user->id,
            'destination_id' => $validated['destination_id'],
            'display_name' => $user->name,
            'is_anonymous' => $validated['is_anonymous'] ?? false,
            'subject' => $validated['subject'] ?? null,
            'message' => $validated['message'],
            'rating' => $validated['rating'],
            'status' => 'unread',
            'is_published' => true,
            'ip_address' => $request->ip(),
        ]);

        \App\Models\ActivityLog::log('review_create', 'User ' . $user->name . ' submitted a review', $review);

        return response()->json([
            'success' => true,
            'message' => 'Ulasan berhasil dikirim!',
            'review' => $review->load(['destination.images', 'publicReplies']),
        ]);
    }

    /**
     * Update user's own review.
     */
    public function update(Request $request, Feedback $review)
    {
        // Ownership check
        if ($review->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk mengedit ulasan ini.',
            ], 403);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'message' => 'required|string|max:1000',
            'subject' => 'nullable|string|max:255',
            'is_anonymous' => 'boolean',
        ]);

        $review->update([
            'rating' => $validated['rating'],
            'message' => $validated['message'],
            'subject' => $validated['subject'] ?? $review->subject,
            'is_anonymous' => $validated['is_anonymous'] ?? $review->is_anonymous,
        ]);

        \App\Models\ActivityLog::log('review_update', 'User updated review #' . $review->id, $review);

        return response()->json([
            'success' => true,
            'message' => 'Ulasan berhasil diperbarui!',
            'review' => $review->fresh()->load(['destination.images', 'publicReplies']),
        ]);
    }

    /**
     * Delete user's own review.
     */
    public function destroy(Feedback $review)
    {
        // Ownership check
        if ($review->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk menghapus ulasan ini.',
            ], 403);
        }

        $reviewId = $review->id;
        $review->delete();

        \App\Models\ActivityLog::log('review_delete', 'User deleted review #' . $reviewId);

        return response()->json([
            'success' => true,
            'message' => 'Ulasan berhasil dihapus!',
        ]);
    }
}
