<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Payment;
use App\Models\VisitorLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(\Illuminate\Http\Request $request, \App\Services\SystemHealthService $healthService)
    {
        $period = $request->get('period');
        $reqStart = $request->get('start_date');
        $reqEnd = $request->get('end_date');

        // Handle preset periods
        if ($period === 'today') {
            $startDate = now()->startOfDay();
            $endDate = now()->endOfDay();
            $periodLabel = 'Hari Ini';
        }
        elseif ($period === '7days') {
            $startDate = now()->subDays(6)->startOfDay();
            $endDate = now()->endOfDay();
            $periodLabel = '7 Hari Terakhir';
        }
        elseif ($period === '30days') {
            $startDate = now()->subDays(29)->startOfDay();
            $endDate = now()->endOfDay();
            $periodLabel = '30 Hari Terakhir';
        }
        elseif ($period === 'this_month') {
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfDay();
            $periodLabel = 'Bulan Ini';
        }
        elseif ($period === 'last_month') {
            $startDate = now()->subMonth()->startOfMonth();
            $endDate = now()->subMonth()->endOfMonth();
            $periodLabel = 'Bulan Lalu';
        }
        elseif ($reqStart && $reqEnd) {
            $startDate = Carbon::parse($reqStart)->startOfDay();
            $endDate = Carbon::parse($reqEnd)->endOfDay();
            $periodLabel = $startDate->translatedFormat('d M') . ' - ' . $endDate->translatedFormat('d M');
            if ($startDate->isSameDay($endDate)) {
                $periodLabel = $startDate->translatedFormat('d M Y');
            }
        }
        else {
            $startDate = now()->subDays(6)->startOfDay();
            $endDate = now()->endOfDay();
            $periodLabel = '7 Hari Terakhir';
        }

        $isSingleDay = $startDate->isSameDay($endDate);
        $databaseDriver = DB::connection()->getDriverName();

        // === OPTIMIZED: Batch count queries using conditional aggregation ===
        // Instead of 7+ separate Booking::count() queries, use single query.
        // Keep aggregate filters portable across PostgreSQL and SQLite.
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        // Batch booking stats
        $bookingStats = DB::table('bookings')->selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as period_count,
            SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as today_count,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as total_pending,
            SUM(CASE WHEN status = 'pending' AND created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as period_pending,
            SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END) as monthly_count
        ", [
            $startDate, $endDate,
            $todayStart, $todayEnd,
            $startDate, $endDate,
            now()->startOfMonth(), now()->startOfMonth()->addMonth(),
        ])->first();

        // Batch payment stats
        $paymentStats = DB::table('payments')->where('status', 'success')->selectRaw("
            COALESCE(SUM(gross_amount), 0) as total_revenue,
            COALESCE(SUM(CASE WHEN created_at BETWEEN ? AND ? THEN gross_amount ELSE 0 END), 0) as period_revenue,
            COALESCE(SUM(CASE WHEN created_at >= ? AND created_at < ? THEN gross_amount ELSE 0 END), 0) as month_revenue
        ", [
            $startDate, $endDate,
            now()->startOfMonth(), now()->startOfMonth()->addMonth(),
        ])->first();

        // Batch user stats
        $userStats = DB::table('users')->selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN created_at >= ? AND created_at < ? THEN 1 ELSE 0 END) as new_this_month,
            SUM(CASE WHEN updated_at >= ? THEN 1 ELSE 0 END) as active_30d,
            SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as today_count
        ", [
            now()->startOfMonth(), now()->startOfMonth()->addMonth(),
            now()->subDays(30),
            $todayStart, $todayEnd,
        ])->first();

        // Batch visitor stats
        $visitorStats = DB::table('visitor_logs')->selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) as period_count
        ", [$startDate, $endDate])->first();

        $stats = [
            'totalBookings' => $bookingStats->total ?? 0,
            'periodBookings' => $bookingStats->period_count ?? 0,
            'todayBookings' => $bookingStats->today_count ?? 0,
            'pendingBookings' => $bookingStats->period_pending ?? 0,
            'totalPendingBookings' => $bookingStats->total_pending ?? 0,
            'totalRevenue' => $paymentStats->total_revenue ?? 0,
            'periodRevenue' => $paymentStats->period_revenue ?? 0,
            'monthRevenue' => $paymentStats->month_revenue ?? 0,
            'totalUsers' => $userStats->total ?? 0,
            'newUsersThisMonth' => $userStats->new_this_month ?? 0,
            'activeUsers' => $userStats->active_30d ?? 0,
            'totalDestinations' => Destination::count(),
            'totalFlora' => \App\Models\Flora::count(),
            'totalFauna' => \App\Models\Fauna::count(),
            'totalGallery' => \App\Models\Gallery::count(),
            'totalVisitors' => $visitorStats->total ?? 0,
            'periodVisitors' => $visitorStats->period_count ?? 0,
        ];

        // Content stats - cached for 5 minutes (rarely changes)
        $contentStats = cache()->remember('admin_content_stats', 300, function () use ($stats) {
            return [
            'destinations' => $stats['totalDestinations'],
            'flora' => $stats['totalFlora'],
            'fauna' => $stats['totalFauna'],
            'gallery' => $stats['totalGallery'],
            'articles' => \App\Models\Article::count(),
            'news' => 0,
            'subscribers' => \App\Models\NewsletterSubscriber::where('is_active', true)->count(),
            'testimonials' => \App\Models\Feedback::count(),
            ];
        });

        $labels = [];
        $revenueData = [];
        $visitorData = [];
        $bookingData = [];

        if ($isSingleDay) {
            // Timestamp extraction differs between PostgreSQL and SQLite.
            $hourExpr = match ($databaseDriver) {
                'pgsql' => 'CAST(EXTRACT(HOUR FROM created_at) AS INTEGER)',
                'sqlite' => "CAST(strftime('%H', created_at) AS INTEGER)",
                default => 'HOUR(created_at)',
            };

            $revenueTrendRaw = Payment::where('status', 'success')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw($hourExpr . ' as hour, SUM(gross_amount) as total')
                ->groupBy('hour')
                ->pluck('total', 'hour');

            $visitorTrendRaw = VisitorLog::whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw($hourExpr . ' as hour, COUNT(*) as count')
                ->groupBy('hour')
                ->pluck('count', 'hour');

            $bookingTrendRaw = Booking::whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw($hourExpr . ' as hour, COUNT(*) as count')
                ->groupBy('hour')
                ->pluck('count', 'hour');

            for ($i = 0; $i <= 23; $i++) {
                $labels[] = sprintf('%02d:00', $i);
                $revenueData[] = $revenueTrendRaw[$i] ?? 0;
                $visitorData[] = $visitorTrendRaw[$i] ?? 0;
                $bookingData[] = $bookingTrendRaw[$i] ?? 0;
            }
        }
        else {
            // Date extraction differs between PostgreSQL and SQLite.
            $dateExpr = match ($databaseDriver) {
                'pgsql' => 'CAST(created_at AS DATE)',
                'sqlite' => 'date(created_at)',
                default => 'DATE(created_at)',
            };

            $revenueTrendRaw = Payment::where('status', 'success')

                ->whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw($dateExpr . ' as date, SUM(gross_amount) as total')
                ->groupBy('date')
                ->pluck('total', 'date');

            $visitorTrendRaw = VisitorLog::whereBetween('created_at', [$startDate, $endDate])
                ->selectRaw($dateExpr . ' as date, COUNT(*) as count')
                ->groupBy('date')
                ->pluck('count', 'date');

            // Use visit_date for booking trend - shows actual booking schedule
            $bookingTrendRaw = Booking::whereBetween('visit_date', [$startDate, $endDate])
                ->selectRaw('visit_date as date, COUNT(*) as count')
                ->groupBy('date')
                ->pluck('count', 'date');

            $chartPeriod = \Carbon\CarbonPeriod::create($startDate, $endDate);
            foreach ($chartPeriod as $date) {
                $formattedDate = $date->format('Y-m-d');
                $labels[] = $date->format('d M');
                $revenueData[] = $revenueTrendRaw[$formattedDate] ?? 0;
                $visitorData[] = $visitorTrendRaw[$formattedDate] ?? 0;
                $bookingData[] = $bookingTrendRaw[$formattedDate] ?? 0;
            }
        }

        $bookingStatus = Booking::selectRaw('status, COUNT(*) as count')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status')
            ->toArray();

        $topDestinations = Destination::with([
            'primaryImage',
            'category:id,name',
        ])
            ->select(['id', 'name', 'slug', 'category_id', 'city', 'rating'])
            ->withCount([
                'bookings' => function ($query) use ($startDate, $endDate) {
                    $query->whereBetween('created_at', [$startDate, $endDate]);
                }
            ])
            ->orderByDesc('bookings_count')
            ->take(5)
            ->get();

        $recentBookings = Booking::with(['user', 'destination'])->latest()->take(5)->get();

        $recentActivities = \App\Models\ActivityLog::with(['user', 'admin'])
            ->latest()
            ->take(10)
            ->get()
            ->map(function ($log) {
            return [
            'title' => $log->action_label,
            'description' => $log->description,
            'time' => $log->created_at,
            'color' => explode('-', $log->color_class)[1] ?? 'gray',
            'icon' => $log->icon
            ];
        });

        $monthlyBookingGoal = 100;
        $monthlyRevenueGoal = 5000000;
        $monthlyBookingsCount = $bookingStats->monthly_count ?? 0;

        $goals = [
            'booking_progress' => min(100, round(($monthlyBookingsCount / $monthlyBookingGoal) * 100)),
            'revenue_progress' => min(100, round(($stats['monthRevenue'] / $monthlyRevenueGoal) * 100)),
            'monthly_bookings' => $monthlyBookingsCount,
            'monthly_revenue_goal' => $monthlyRevenueGoal,
            'monthly_booking_goal' => $monthlyBookingGoal
        ];

        $systemStatus = $healthService->getSystemStatus();

        $attention = [
            'pending_bookings' => $stats['pendingBookings'],
            'unread_feedback' => cache()->remember('unread_feedback_count', 60, function () {
            return \App\Models\Feedback::where('status', 'unread')->count();
        }),
            'today_users' => $userStats->today_count ?? 0,
        ];

        // visit_date is already a date column — no cast needed (keeps the SQL
        // valid on both PostgreSQL and SQLite).
        $calendarBookings = Booking::selectRaw('visit_date as date, COUNT(*) as count')
            ->whereMonth('visit_date', now()->month)
            ->whereYear('visit_date', now()->year)
            ->groupBy('date')
            ->pluck('count', 'date');

        return response()->json([
            'stats' => $stats,
            'labels' => $labels,
            'revenueData' => $revenueData,
            'visitorData' => $visitorData,
            'bookingData' => $bookingData,
            'bookingStatus' => $bookingStatus,
            'topDestinations' => $topDestinations,
            'recentBookings' => $recentBookings,
            'recentActivities' => $recentActivities,
            'goals' => $goals,
            'systemStatus' => $systemStatus,
            'attention' => $attention,
            'calendarBookings' => $calendarBookings,
            'contentStats' => $contentStats,
            'periodLabel' => $periodLabel,
            'startDate' => $startDate->format('Y-m-d'),
            'endDate' => $endDate->format('Y-m-d'),
        ]);
    }
}
