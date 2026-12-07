<?php

namespace App\Http\Controllers\External;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class EventController extends Controller
{
    /**
     * List published events with filters.
     */
    public function index(Request $request)
    {
        $query = Event::published()->latest('start_date');

        // Category filter
        if ($request->category && $request->category !== 'all') {
            $query->byCategory($request->category);
        }

        // Time filter
        if ($request->time === 'upcoming') {
            $query->upcoming();
        }
        elseif ($request->time === 'past') {
            $query->past();
        }

        // Search
        if ($request->search) {
            $query->search($request->search);
        }

        $events = $query->paginate(12);

        // Stats — cached 5 minutes to avoid 3 COUNT queries per request
        $stats = Cache::remember('events:public_stats', 300, function () {
            return [
            'total' => Event::published()->count(),
            'upcoming' => Event::published()->upcoming()->count(),
            'ongoing' => Event::published()->ongoing()->count(),
            'categories' => Event::CATEGORIES,
            ];
        });

        return response()->json([
            'events' => $events,
            'stats' => $stats,
        ]);
    }

    /**
     * Show single event detail.
     */
    public function show($slug)
    {
        $event = Event::published()
            ->where('slug', $slug)
            ->firstOrFail();

        // Related events — cached per category, 10 minutes
        $relatedEvents = Cache::remember("events:related:{$event->category}:{$event->id}", 600, function () use ($event) {
            return Event::published()
            ->where('category', $event->category)
            ->where('id', '!=', $event->id)
            ->latest('start_date')
            ->take(4)
            ->get();
        });

        return response()->json([
            'event' => $event,
            'relatedEvents' => $relatedEvents,
        ]);
    }
}
