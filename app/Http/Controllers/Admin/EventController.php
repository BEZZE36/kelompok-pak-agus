<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EventController extends Controller
{
    /**
     * List events (API - JSON)
     */
    public function index(Request $request)
    {
        $query = Event::with('creator')->latest();

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->category) {
            $query->where('category', $request->category);
        }
        if ($request->search) {
            $query->where('title', 'ilike', '%' . $request->search . '%');
        }

        return response()->json($query->paginate(15));
    }

    /**
     * Create form data (API - JSON)
     */
    public function create()
    {
        return response()->json([
            'categories' => Event::CATEGORIES,
            'statuses' => Event::STATUSES,
        ]);
    }

    /**
     * Store a new event
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'content' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'capacity' => 'nullable|integer|min:1',
            'price' => 'nullable|numeric|min:0',
            'status' => 'required|in:draft,published,cancelled,completed',
            'category' => 'required|in:festival,workshop,hiking,conservation,education,other',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = app(MediaStorageService::class)->putFile('events', $request->file('image'));
        }

        $validated['created_by'] = auth('admin')->id();
        $validated['slug'] = Str::slug($validated['title']);

        $event = Event::create($validated);

        \App\Models\ActivityLog::log('create', 'Created event: ' . $event->title, $event);

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil dibuat!',
            'event' => $event,
        ]);
    }

    /**
     * Show single event (API - JSON)
     */
    public function show(Event $event)
    {
        return response()->json($event->load('creator'));
    }

    /**
     * Edit form data (API - JSON)
     */
    public function edit(Event $event)
    {
        return response()->json([
            'event' => $event,
            'categories' => Event::CATEGORIES,
            'statuses' => Event::STATUSES,
        ]);
    }

    /**
     * Update an event
     */
    public function update(Request $request, Event $event)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'content' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'capacity' => 'nullable|integer|min:1',
            'price' => 'nullable|numeric|min:0',
            'status' => 'required|in:draft,published,cancelled,completed',
            'category' => 'required|in:festival,workshop,hiking,conservation,education,other',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if ($request->hasFile('image')) {
            app(MediaStorageService::class)->delete($event->image);
            $validated['image'] = app(MediaStorageService::class)->putFile('events', $request->file('image'));
        }

        $event->update($validated);

        \App\Models\ActivityLog::log('update', 'Updated event: ' . $event->title, $event);

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil diperbarui!',
            'event' => $event->fresh(),
        ]);
    }

    /**
     * Delete an event
     */
    public function destroy(Event $event)
    {
        app(MediaStorageService::class)->delete($event->image);

        $title = $event->title;
        $event->delete();

        \App\Models\ActivityLog::log('delete', 'Deleted event: ' . $title);

        return response()->json([
            'success' => true,
            'message' => 'Event berhasil dihapus!',
        ]);
    }
}
