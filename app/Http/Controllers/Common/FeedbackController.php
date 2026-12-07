<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;

use App\Models\Feedback;
use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FeedbackController extends Controller
{
    /**
     * Display public feedback/testimonials - API-first
     */
    public function index()
    {
        $feedbacks = Feedback::published()
            ->withRating()
            ->with([
                'user',
                'destination',
                'replies' => function ($query) {
                    // Only load public replies
                    $query->where('is_public', true)->with('admin:id,name');
                }
            ])
            ->latest()
            ->paginate(12);

        $avgRating = Feedback::published()->withRating()->avg('rating') ?? 0;
        $totalReviews = Feedback::published()->withRating()->count();

        return response()->json(compact('feedbacks', 'avgRating', 'totalReviews'));
    }

    /**
     * Show feedback submission form - API-first
     */
    public function create()
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan login terlebih dahulu untuk memberikan ulasan.',
                'redirect' => route('login')
            ], 401);
        }

        $hasBooking = Auth::user()->bookings()->whereIn('status', ['confirmed', 'used'])->exists();
        $destinations = Destination::active()->orderBy('name')->get();

        return response()->json(compact('hasBooking', 'destinations'));
    }

    /**
     * Store feedback submission - API-first
     */
    public function store(Request $request)
    {
        if (!Auth::check()) {
            return response()->json([
                'success' => false,
                'message' => 'Login diperlukan.',
                'redirect' => route('login')
            ], 401);
        }

        $validated = $request->validate([
            'destination_id' => 'nullable|exists:destinations,id',
            'rating' => 'required|integer|min:1|max:5',
            'message' => 'required|string|min:20|max:1000',
            'is_anonymous' => 'boolean',
        ]);

        $destination = $validated['destination_id']
            ? \App\Models\Destination::find($validated['destination_id'])
            : null;

        $subject = $destination
            ? 'Ulasan untuk ' . $destination->name
            : 'Ulasan Umum Taman Nasional Lore Lindu';

        $feedback = Feedback::create([
            'user_id' => Auth::id(),
            'destination_id' => $validated['destination_id'],
            'display_name' => Auth::user()->name,
            'is_anonymous' => $validated['is_anonymous'] ?? false,
            'subject' => $subject,
            'message' => $validated['message'],
            'rating' => $validated['rating'],
            'status' => 'unread',
            'is_published' => false,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Terima kasih! Ulasan Anda akan ditampilkan setelah diverifikasi oleh admin.',
            'redirect' => route('testimonials')
        ], 201);
    }
}
