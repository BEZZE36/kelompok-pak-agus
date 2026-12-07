<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\FeedbackReply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        $query = Feedback::with(['user', 'destination']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            $query->notArchived();
        }

        if ($request->filled('rating')) {
            $query->where('rating', $request->rating);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('subject', 'ilike', '%' . $request->search . '%')
                    ->orWhere('message', 'ilike', '%' . $request->search . '%')
                    ->orWhere('display_name', 'ilike', '%' . $request->search . '%');
            });
        }

        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);
        $feedbacks = $query->latest()->paginate($perPage)->withQueryString()
            ->through(fn($f) => [
                'id' => $f->id,
                'display_name' => $f->display_name,
                'is_anonymous' => $f->is_anonymous,
                'message' => $f->message,
                'rating' => $f->rating,
                'status' => $f->status,
                'is_published' => $f->is_published,
                'created_at' => $f->created_at,
                'destination' => $f->destination ? ['id' => $f->destination->id, 'name' => $f->destination->name] : null,
            ]);

        $stats = [
            'unread' => Feedback::unread()->count(),
            'total' => Feedback::notArchived()->count(),
            'published' => Feedback::published()->count(),
            'avgRating' => Feedback::published()->withRating()->avg('rating') ?? 0,
        ];

        return response()->json([
            'feedbacks' => $feedbacks,
            'stats' => $stats,
            'filters' => $request->only(['search', 'status', 'rating']),
        ]);
    }

    public function show(Feedback $feedback)
    {
        $feedback->markAsRead();
        $feedback->load(['user', 'destination', 'replies.admin']);

        return response()->json([
            'feedback' => [
                'id' => $feedback->id,
                'display_name' => $feedback->display_name,
                'message' => $feedback->message,
                'rating' => $feedback->rating,
                'status' => $feedback->status,
                'is_published' => $feedback->is_published,
                'created_at' => $feedback->created_at,
                'destination' => $feedback->destination ? ['name' => $feedback->destination->name] : null,
                'replies' => $feedback->replies->map(fn($r) => [
                    'id' => $r->id,
                    'reply_message' => $r->reply_message,
                    'is_public' => $r->is_public,
                    'created_at' => $r->created_at,
                    'admin' => $r->admin ? ['name' => $r->admin->name] : null,
                ]),
            ]
        ]);
    }

    public function reply(Request $request, Feedback $feedback)
    {
        $validated = $request->validate([
            'message' => 'required|string',
            'is_public' => 'boolean',
        ]);

        FeedbackReply::create([
            'feedback_id' => $feedback->id,
            'admin_id' => Auth::guard('admin')->id(),
            'reply_message' => $validated['message'],
            'is_public' => $request->boolean('is_public'),
        ]);

        $feedback->update(['status' => Feedback::STATUS_REPLIED]);

        return response()->json([
            'success' => true,
            'message' => 'Balasan berhasil dikirim.'
        ]);
    }

    public function create()
    {
        $destinations = \App\Models\Destination::select('id', 'name')->get();

        return response()->json(['destinations' => $destinations]);
    }

    public function deleteReply(FeedbackReply $reply)
    {
        $reply->delete();

        return response()->json([
            'success' => true,
            'message' => 'Balasan berhasil dihapus.'
        ]);
    }

    public function updateReply(Request $request, FeedbackReply $reply)
    {
        $validated = $request->validate([
            'reply_message' => 'required|string',
            'is_public' => 'boolean',
        ]);

        $reply->update([
            'reply_message' => $validated['reply_message'],
            'is_public' => $request->boolean('is_public'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Balasan berhasil diperbarui.'
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'display_name' => 'required|string|max:255',
            'destination_id' => 'nullable|exists:destinations,id',
            'message' => 'required|string',
            'rating' => 'required|integer|min:1|max:5',
            'status' => 'required|in:unread,read,replied,archived',
            'is_published' => 'boolean',
        ]);

        $destination = $validated['destination_id']
            ? \App\Models\Destination::find($validated['destination_id'])
            : null;

        $subject = $destination
            ? 'Ulasan untuk ' . $destination->name
            : 'Ulasan Manual dari Admin';

        $feedback = Feedback::create([
            'display_name' => $validated['display_name'],
            'destination_id' => $validated['destination_id'],
            'subject' => $subject,
            'message' => $validated['message'],
            'rating' => $validated['rating'],
            'status' => $validated['status'],
            'is_published' => $request->boolean('is_published'),
            'ip_address' => $request->ip(),
            'is_anonymous' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Testimonial berhasil ditambahkan.',
            'feedback' => $feedback
        ], 201);
    }

    public function edit(Feedback $feedback)
    {
        $destinations = \App\Models\Destination::select('id', 'name')->get();

        return response()->json([
            'feedback' => [
                'id' => $feedback->id,
                'display_name' => $feedback->display_name,
                'destination_id' => $feedback->destination_id,
                'message' => $feedback->message,
                'rating' => $feedback->rating,
                'status' => $feedback->status,
                'is_published' => $feedback->is_published,
            ],
            'destinations' => $destinations,
        ]);
    }

    public function update(Request $request, Feedback $feedback)
    {
        $validated = $request->validate([
            'display_name' => 'required|string|max:255',
            'destination_id' => 'nullable|exists:destinations,id',
            'message' => 'required|string',
            'rating' => 'required|integer|min:1|max:5',
            'status' => 'required|in:unread,read,replied,archived',
            'is_published' => 'boolean',
        ]);

        $feedback->update([
            'display_name' => $validated['display_name'],
            'destination_id' => $validated['destination_id'],
            'message' => $validated['message'],
            'rating' => $validated['rating'],
            'status' => $validated['status'],
            'is_published' => $request->boolean('is_published'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Testimonial berhasil diperbarui.',
            'feedback' => $feedback->fresh()
        ]);
    }

    public function updateStatus(Request $request, Feedback $feedback)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:unread,read,replied,archived',
            'is_published' => 'boolean',
        ]);

        $updateData = [];

        if ($request->has('status')) {
            $updateData['status'] = $validated['status'];
        }

        if ($request->has('is_published')) {
            $updateData['is_published'] = $request->boolean('is_published');
        }

        $feedback->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Status feedback berhasil diperbarui.'
        ]);
    }

    public function destroy(Feedback $feedback)
    {
        // Delete all replies first
        $feedback->replies()->delete();

        // Actually delete the feedback from database
        $feedback->delete();

        return response()->json([
            'success' => true,
            'message' => 'Testimonial berhasil dihapus.'
        ]);
    }
}
