<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DataExportController extends Controller
{
    /**
     * Export user's personal data (GDPR-style).
     * Returns a JSON download containing all user data.
     */
    public function export(Request $request)
    {
        $user = Auth::user();

        $data = [
            'account' => [
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username ?? null,
                'phone' => $user->phone ?? null,
                'created_at' => $user->created_at->toISOString(),
            ],
            'bookings' => $user->bookings()
                ->with(['destination:id,name,slug', 'payment:id,booking_id,amount,status'])
                ->get()
                ->map(fn($b) => [
                    'order_number' => $b->order_number,
                    'destination' => $b->destination?->name,
                    'status' => $b->status,
                    'visit_date' => $b->visit_date,
                    'total_price' => $b->total_price,
                    'payment_status' => $b->payment?->status,
                    'created_at' => $b->created_at->toISOString(),
                ]),
            'reviews' => $user->reviews()
                ->with('destination:id,name')
                ->get()
                ->map(fn($r) => [
                    'destination' => $r->destination?->name,
                    'rating' => $r->rating,
                    'comment' => $r->comment,
                    'created_at' => $r->created_at->toISOString(),
                ]),
            'wishlist' => $user->wishlist()
                ->get()
                ->map(fn($d) => [
                    'name' => $d->name,
                    'slug' => $d->slug,
                ]),
            'activity_log' => $user->activityLogs()
                ->latest()
                ->take(100)
                ->get()
                ->map(fn($a) => [
                    'action' => $a->action,
                    'description' => $a->description,
                    'created_at' => $a->created_at->toISOString(),
                ]),
            'exported_at' => now()->toISOString(),
        ];

        $filename = 'data-export-' . $user->id . '-' . now()->format('Y-m-d') . '.json';

        return response()->json($data)
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->header('Content-Type', 'application/json');
    }
}