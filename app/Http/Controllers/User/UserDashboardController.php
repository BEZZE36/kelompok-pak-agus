<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Article;
use App\Services\Booking\BookingService;
use App\Services\Midtrans\MidtransService;
use Illuminate\Http\JsonResponse;

class UserDashboardController extends Controller
{
    /**
     * User dashboard data.
     */
    public function index(): mixed
    {
        $user = auth()->user();

        $stats = [
            'totalBookings' => $user->bookings()->count(),
            'activeTickets' => $user->bookings()->where('status', 'paid')->count(),
            'pendingPayments' => $user->bookings()->where('status', 'pending')->count(),
        ];

        $recentBookings = $user->bookings()
            ->with(['destination.images', 'payment'])
            ->latest()
            ->take(3)
            ->get();

        $recentNews = Article::published()
            ->where('category', 'berita')
            ->latest('published_at')
            ->take(3)
            ->get();

        $recentArticles = Article::published()
            ->where('category', '!=', 'berita')
            ->latest('published_at')
            ->take(3)
            ->get();

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json(compact(
                'stats',
                'recentBookings',
                'recentNews',
                'recentArticles'
            ));
        }
        return view('app');
    }

    /**
     * User bookings list with auto-heal for pending bookings.
     */
    public function bookings(BookingService $bookingService, MidtransService $midtransService): mixed
    {
        $user = auth()->user();

        // Auto-heal pending bookings (limit to 5 most recent)
        $user->bookings()->where('status', 'pending')->latest()->take(5)->get()->each(function ($booking) use ($bookingService, $midtransService) {
            $bookingService->autoHealBooking($booking, $midtransService);
        });

        $bookings = $user->bookings()
            ->with(['destination.images', 'payment'])
            ->latest()
            ->paginate(10);

        if (request()->expectsJson() || request()->ajax()) {
            return response()->json(compact('bookings'));
        }
        return view('app');
    }

    /**
     * User activity log (paginated).
     */
    public function activityLog(): JsonResponse
    {
        $user = auth()->user();

        $logs = ActivityLog::where('user_id', $user->id)
            ->whereNull('admin_id')
            ->latest()
            ->paginate(20);

        return response()->json($logs);
    }
}
