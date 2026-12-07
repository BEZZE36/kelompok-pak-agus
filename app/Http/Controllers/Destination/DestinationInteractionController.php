<?php

namespace App\Http\Controllers\Destination;

use App\Http\Controllers\Controller;

use App\Models\Destination;
use App\Models\DestinationComment;
use App\Models\CommentLike;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DestinationInteractionController extends Controller
{
    /**
     * Store a new comment on a destination.
     */
    public function storeComment(Request $request, Destination $destination)
    {
        $rules = [
            'content' => 'required|string|min:3|max:1000',
            'parent_id' => 'nullable|exists:destination_comments,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
        ];

        // Rating only for main comments, not replies
        if (!$request->input('parent_id')) {
            $rules['rating'] = 'nullable|integer|min:1|max:5';
        }

        $request->validate($rules, [
            'content.required' => 'Komentar tidak boleh kosong.',
            'content.min' => 'Komentar minimal 3 karakter.',
            'content.max' => 'Komentar maksimal 1000 karakter.',
            'rating.integer' => 'Rating harus berupa angka.',
            'rating.min' => 'Rating minimal 1.',
            'rating.max' => 'Rating maksimal 5.',
            'image.image' => 'File harus berupa gambar.',
            'image.max' => 'Ukuran gambar maksimal 5MB.',
        ]);

        $commentData = [
            'user_id' => Auth::id(),
            'content' => $request->input('content'),
            'parent_id' => $request->input('parent_id'),
            'is_visible' => true,
        ];

        // Handle image upload
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $path = app(MediaStorageService::class)->putFile('comments', $file);
            $commentData['image'] = $path;
        }

        // Add rating only for main comments
        if (!$request->input('parent_id') && $request->input('rating')) {
            $commentData['rating'] = $request->input('rating');
        }

        $comment = $destination->comments()->create($commentData);

        // Auto-update destination rating if this is a rated comment
        if (!$request->input('parent_id') && $request->input('rating')) {
            $this->updateDestinationRating($destination);
        }

        $comment->load('user');

        return response()->json([
            'success' => true,
            'message' => $request->parent_id ? 'Balasan berhasil ditambahkan.' : 'Komentar berhasil ditambahkan.',
            'comment' => $this->formatComment($comment),
        ]);
    }

    /**
     * Auto-update destination rating based on all comments
     */
    private function updateDestinationRating(Destination $destination): void
    {
        $avgRating = DestinationComment::where('destination_id', $destination->id)
            ->whereNull('parent_id')
            ->whereNotNull('rating')
            ->where('is_visible', true)
            ->avg('rating');

        $reviewCount = DestinationComment::where('destination_id', $destination->id)
            ->whereNull('parent_id')
            ->whereNotNull('rating')
            ->where('is_visible', true)
            ->count();

        $destination->update([
            'rating' => $avgRating ? round($avgRating, 1) : null,
            'review_count' => $reviewCount
        ]);
    }

    /**
     * Get comments for a destination (paginated).
     */
    public function getComments(Destination $destination, Request $request)
    {
        $userId = Auth::id();

        $comments = $destination->comments()
            ->visible()
            ->root()
            ->with([
                'user',
                'admin',
                'replies' => function ($q) {
                    $q->visible()->with(['user', 'admin']);
                }
            ])
            ->orderByDesc('is_pinned')
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'comments' => $comments->map(function ($comment) use ($userId) {
                return $this->formatComment($comment, $userId);
            }),
            'has_more' => $comments->hasMorePages(),
            'total' => $comments->total(),
        ]);
    }

    /**
     * Toggle like on a comment.
     */
    public function toggleLike(Request $request, DestinationComment $comment)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Login terlebih dahulu.'], 401);
        }

        $userId = Auth::id();

        // Remove dislike if exists
        CommentLike::where('user_id', $userId)
            ->where('comment_id', $comment->id)
            ->where('comment_type', 'destination')
            ->where('type', 'dislike')
            ->delete();

        // Recalculate dislikes
        $comment->dislikes_count = CommentLike::where('comment_id', $comment->id)
            ->where('comment_type', 'destination')
            ->where('type', 'dislike')
            ->count();

        // Toggle like
        $existing = CommentLike::where('user_id', $userId)
            ->where('comment_id', $comment->id)
            ->where('comment_type', 'destination')
            ->where('type', 'like')
            ->first();

        if ($existing) {
            $existing->delete();
            $liked = false;
        } else {
            CommentLike::create([
                'user_id' => $userId,
                'comment_id' => $comment->id,
                'comment_type' => 'destination',
                'type' => 'like',
            ]);
            $liked = true;
        }

        // Update likes_count
        $comment->likes_count = CommentLike::where('comment_id', $comment->id)
            ->where('comment_type', 'destination')
            ->where('type', 'like')
            ->count();
        $comment->save();

        return response()->json([
            'success' => true,
            'liked' => $liked,
            'likes_count' => $comment->likes_count,
            'dislikes_count' => $comment->dislikes_count,
        ]);
    }

    /**
     * Toggle dislike on a comment.
     */
    public function toggleDislike(Request $request, DestinationComment $comment)
    {
        if (!Auth::check()) {
            return response()->json(['success' => false, 'message' => 'Login terlebih dahulu.'], 401);
        }

        $userId = Auth::id();

        // Remove like if exists
        CommentLike::where('user_id', $userId)
            ->where('comment_id', $comment->id)
            ->where('comment_type', 'destination')
            ->where('type', 'like')
            ->delete();

        // Recalculate likes
        $comment->likes_count = CommentLike::where('comment_id', $comment->id)
            ->where('comment_type', 'destination')
            ->where('type', 'like')
            ->count();

        // Toggle dislike
        $existing = CommentLike::where('user_id', $userId)
            ->where('comment_id', $comment->id)
            ->where('comment_type', 'destination')
            ->where('type', 'dislike')
            ->first();

        if ($existing) {
            $existing->delete();
            $disliked = false;
        } else {
            CommentLike::create([
                'user_id' => $userId,
                'comment_id' => $comment->id,
                'comment_type' => 'destination',
                'type' => 'dislike',
            ]);
            $disliked = true;
        }

        // Update dislikes_count
        $comment->dislikes_count = CommentLike::where('comment_id', $comment->id)
            ->where('comment_type', 'destination')
            ->where('type', 'dislike')
            ->count();
        $comment->save();

        return response()->json([
            'success' => true,
            'disliked' => $disliked,
            'likes_count' => $comment->likes_count,
            'dislikes_count' => $comment->dislikes_count,
        ]);
    }

    /**
     * Format comment for JSON response
     */
    private function formatComment($comment, $userId = null)
    {
        $userId = $userId ?? Auth::id();
        $isLiked = false;
        $isDisliked = false;

        if ($userId) {
            $isLiked = CommentLike::where('user_id', $userId)
                ->where('comment_id', $comment->id)
                ->where('comment_type', 'destination')
                ->where('type', 'like')
                ->exists();
            $isDisliked = CommentLike::where('user_id', $userId)
                ->where('comment_id', $comment->id)
                ->where('comment_type', 'destination')
                ->where('type', 'dislike')
                ->exists();
        }

        $authorName = $comment->user?->name ?? 'Anonymous';
        $avatarUrl = $comment->user?->avatar_url ?? null;
        $isAdmin = false;

        // Check if from admin
        if ($comment->admin_id && $comment->admin) {
            $authorName = $comment->admin->name . ' (Admin)';
            $avatarUrl = app(MediaStorageService::class)->url($comment->admin->avatar);
            $isAdmin = true;
        }

        $data = [
            'id' => $comment->id,
            'content' => $comment->content,
            'image' => app(MediaStorageService::class)->url($comment->image),
            'rating' => $comment->rating,
            'parent_id' => $comment->parent_id,
            'is_pinned' => $comment->is_pinned,
            'likes_count' => $comment->likes_count ?? 0,
            'dislikes_count' => $comment->dislikes_count ?? 0,
            'is_liked' => $isLiked,
            'is_disliked' => $isDisliked,
            'created_at' => $comment->created_at->diffForHumans(),
            'created_at_formatted' => $comment->created_at->format('d M Y, H:i'),
            'is_owner' => Auth::check() && Auth::id() === $comment->user_id,
            'is_admin' => $isAdmin,
            'user' => [
                'name' => $authorName,
                'avatar_url' => $avatarUrl,
            ],
            'replies' => [],
            'replies_count' => 0,
        ];

        if ($comment->relationLoaded('replies') && $comment->replies->count() > 0) {
            $data['replies'] = $comment->replies->map(function ($reply) use ($userId) {
                return $this->formatComment($reply, $userId);
            });
            $data['replies_count'] = $comment->replies->count();
        }

        return $data;
    }
}
