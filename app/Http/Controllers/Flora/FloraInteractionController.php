<?php

namespace App\Http\Controllers\Flora;

use App\Http\Controllers\Controller;

use App\Models\Flora;
use App\Models\FloraComment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FloraInteractionController extends Controller
{
    /**
     * Store a new comment on a flora item.
     */
    public function storeComment(Request $request, Flora $flora)
    {
        $request->validate([
            'content' => 'required|string|min:3|max:1000',
            'parent_id' => 'nullable|exists:flora_comments,id',
        ], [
            'content.required' => 'Komentar tidak boleh kosong.',
            'content.min' => 'Komentar minimal 3 karakter.',
            'content.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        $comment = $flora->comments()->create([
            'user_id' => Auth::id(),
            'content' => $request->input('content'),
            'parent_id' => $request->input('parent_id'),
            'is_approved' => true,
        ]);

        $comment->load('user');

        return response()->json([
            'success' => true,
            'message' => $request->parent_id ? 'Balasan berhasil ditambahkan.' : 'Komentar berhasil ditambahkan.',
            'comment' => $this->formatComment($comment),
        ]);
    }

    /**
     * Get comments for a flora (paginated).
     */
    public function getComments(Flora $flora, Request $request)
    {
        $comments = $flora->comments()
            ->whereNull('parent_id')
            ->where('is_approved', true)
            ->with(['user', 'replies.user'])
            ->latest()
            ->paginate(10);

        $userId = Auth::id();

        return response()->json([
            'success' => true,
            'comments' => $comments->map(function ($comment) use ($userId) {
                return $this->formatComment($comment, $userId);
            }),
            'has_more' => $comments->hasMorePages(),
            'total' => $flora->comments()->where('is_approved', true)->count(),
        ]);
    }

    /**
     * Toggle like on a comment.
     */
    public function toggleLike(Request $request, FloraComment $comment)
    {
        $userId = Auth::id();

        $existingLike = \DB::table('flora_comment_likes')
            ->where('flora_comment_id', $comment->id)
            ->where('user_id', $userId)
            ->first();

        if ($existingLike) {
            if ($existingLike->is_like) {
                \DB::table('flora_comment_likes')
                    ->where('flora_comment_id', $comment->id)
                    ->where('user_id', $userId)
                    ->delete();
                $isLiked = false;
            } else {
                \DB::table('flora_comment_likes')
                    ->where('flora_comment_id', $comment->id)
                    ->where('user_id', $userId)
                    ->update(['is_like' => true]);
                $isLiked = true;
            }
        } else {
            \DB::table('flora_comment_likes')->insert([
                'flora_comment_id' => $comment->id,
                'user_id' => $userId,
                'is_like' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $isLiked = true;
        }

        return response()->json([
            'success' => true,
            'is_liked' => $isLiked,
            'likes_count' => \DB::table('flora_comment_likes')->where('flora_comment_id', $comment->id)->where('is_like', true)->count(),
            'dislikes_count' => \DB::table('flora_comment_likes')->where('flora_comment_id', $comment->id)->where('is_like', false)->count(),
        ]);
    }

    /**
     * Toggle dislike on a comment.
     */
    public function toggleDislike(Request $request, FloraComment $comment)
    {
        $userId = Auth::id();

        $existingLike = \DB::table('flora_comment_likes')
            ->where('flora_comment_id', $comment->id)
            ->where('user_id', $userId)
            ->first();

        if ($existingLike) {
            if (!$existingLike->is_like) {
                \DB::table('flora_comment_likes')
                    ->where('flora_comment_id', $comment->id)
                    ->where('user_id', $userId)
                    ->delete();
                $isDisliked = false;
            } else {
                \DB::table('flora_comment_likes')
                    ->where('flora_comment_id', $comment->id)
                    ->where('user_id', $userId)
                    ->update(['is_like' => false]);
                $isDisliked = true;
            }
        } else {
            \DB::table('flora_comment_likes')->insert([
                'flora_comment_id' => $comment->id,
                'user_id' => $userId,
                'is_like' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $isDisliked = true;
        }

        return response()->json([
            'success' => true,
            'is_disliked' => $isDisliked,
            'likes_count' => \DB::table('flora_comment_likes')->where('flora_comment_id', $comment->id)->where('is_like', true)->count(),
            'dislikes_count' => \DB::table('flora_comment_likes')->where('flora_comment_id', $comment->id)->where('is_like', false)->count(),
        ]);
    }

    /**
     * Format comment for JSON response
     */
    private function formatComment($comment, $userId = null)
    {
        $likesCount = \DB::table('flora_comment_likes')->where('flora_comment_id', $comment->id)->where('is_like', true)->count();
        $dislikesCount = \DB::table('flora_comment_likes')->where('flora_comment_id', $comment->id)->where('is_like', false)->count();

        $userInteraction = null;
        if ($userId) {
            $userInteraction = \DB::table('flora_comment_likes')
                ->where('flora_comment_id', $comment->id)
                ->where('user_id', $userId)
                ->first();
        }

        $data = [
            'id' => $comment->id,
            'content' => $comment->content,
            'parent_id' => $comment->parent_id,
            'created_at_formatted' => $comment->created_at->diffForHumans(),
            'is_owner' => $userId && $userId === $comment->user_id,
            'likes_count' => $likesCount,
            'dislikes_count' => $dislikesCount,
            'is_liked' => $userInteraction ? (bool) $userInteraction->is_like : false,
            'is_disliked' => $userInteraction ? !$userInteraction->is_like : false,
            'replies_count' => $comment->replies()->where('is_approved', true)->count(),
            'user' => [
                'name' => $comment->user->name ?? 'User',
                'avatar_url' => $comment->user->avatar_url ?? null,
            ],
            'replies' => [],
        ];

        if ($comment->relationLoaded('replies') && $comment->replies->count() > 0) {
            $data['replies'] = $comment->replies->map(function ($reply) use ($userId) {
                return $this->formatComment($reply, $userId);
            });
        }

        return $data;
    }

    /**
     * Delete a comment.
     */
    public function deleteComment(FloraComment $comment)
    {
        // Users cannot delete comments as per new policy
        return response()->json([
            'success' => false,
            'message' => 'Fitur hapus komentar telah dinonaktifkan.',
        ], 403);
    }
}

