<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Booking;
use App\Models\VisitorLog;
use Carbon\Carbon;

class ReportController extends Controller
{

    public function revenue(Request $request)
    {
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date'))->startOfDay() : now()->subDays(30)->startOfDay();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date'))->endOfDay() : now()->endOfDay();

        $bookings = Booking::whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['paid', 'completed', 'confirmed']);

        $totalRevenue = $bookings->sum('total_amount');
        $totalTransactions = $bookings->count();
        $averageTransaction = $totalTransactions > 0 ? $totalRevenue / $totalTransactions : 0;

        $dailyRevenue = Booking::selectRaw('created_at::date as date, SUM(total_amount) as total')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['paid', 'completed', 'confirmed'])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $revenueByDestination = Booking::selectRaw('destination_id, SUM(total_amount) as total')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->whereIn('status', ['paid', 'completed', 'confirmed'])
            ->with('destination')
            ->groupBy('destination_id')
            ->orderByDesc('total')
            ->limit(5)
            ->get();

        $stats = [
            'total_revenue' => $totalRevenue,
            'total_transactions' => $totalTransactions,
            'average_transaction' => $averageTransaction
        ];

        return response()->json([
            'stats' => $stats,
            'dailyRevenue' => $dailyRevenue,
            'revenueByDestination' => $revenueByDestination->map(fn($r) => ['destination' => $r->destination ? ['name' => $r->destination->name] : null, 'total' => $r->total]),
            'startDate' => $startDate->toISOString(),
            'endDate' => $endDate->toISOString(),
        ]);
    }

    public function visitors(Request $request)
    {
        $startDate = $request->get('start_date') ? Carbon::parse($request->get('start_date'))->startOfDay() : now()->subDays(30)->startOfDay();
        $endDate = $request->get('end_date') ? Carbon::parse($request->get('end_date'))->endOfDay() : now()->endOfDay();

        $totalVisitors = VisitorLog::whereBetween('created_at', [$startDate, $endDate])->count();
        $totalTicketsSold = \App\Models\Ticket::whereBetween('created_at', [$startDate, $endDate])->count();

        $usedTickets = \App\Models\Ticket::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'used')
            ->count();

        $ticketUsageRate = $totalTicketsSold > 0 ? round(($usedTickets / $totalTicketsSold) * 100, 1) : 0;

        $stats = [
            'total_visitors' => $totalVisitors,
            'total_tickets_sold' => $totalTicketsSold,
            'ticket_usage_rate' => $ticketUsageRate
        ];

        $dailyVisitors = VisitorLog::selectRaw('created_at::date as date, COUNT(*) as count')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $visitorsByDestination = \App\Models\Ticket::selectRaw('destination_id, COUNT(*) as count')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with('destination')
            ->groupBy('destination_id')
            ->orderByDesc('count')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return ['destination' => $item->destination, 'count' => $item->count];
            });

        return response()->json([
            'stats' => $stats,
            'dailyVisitors' => $dailyVisitors,
            'visitorsByDestination' => $visitorsByDestination,
            'startDate' => $startDate->toISOString(),
            'endDate' => $endDate->toISOString(),
        ]);
    }

    public function destinations(Request $request)
    {
        $destinations = \App\Models\Destination::withCount(['bookings', 'reviews'])
            ->withCount([
                'bookings as paid_bookings_count' => function ($query) {
                    $query->whereIn('status', ['paid', 'completed', 'confirmed']);
                }
            ])
            ->get()
            ->map(function ($dest) {
                $dest->total_revenue = $dest->bookings()
                    ->whereIn('status', ['paid', 'completed', 'confirmed'])
                    ->sum('total_amount');
                return $dest;
            })
            ->sortByDesc('total_revenue');

        return response()->json([
            'destinations' => $destinations->values()->map(fn($d) => [
                'id' => $d->id,
                'name' => $d->name,
                'image_url' => $d->image_url ?? null,
                'category' => $d->category ? ['name' => $d->category->name] : null,
                'bookings_count' => $d->bookings_count,
                'paid_bookings_count' => $d->paid_bookings_count,
                'reviews_count' => $d->reviews_count,
                'total_revenue' => $d->total_revenue,
            ]),
        ]);
    }
}
