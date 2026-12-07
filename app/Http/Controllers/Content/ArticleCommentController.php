<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;

use App\Models\Article;
use App\Models\ArticleComment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Public controller for article comment submission.
 */
class ArticleCommentController extends Controller
{
    /**
     * Get comments for an article (paginated).
     */
    public function index(Article $article, Request $request): JsonResponse
    {
        $comments = $article->comments()
            ->whereNull('parent_id')
            ->where('is_visible', true)
            ->where('status', 'approved')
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
            'total' => $article->comments()->where('is_visible', true)->where('status', 'approved')->count(),
        ]);
    }

    /**
     * Store a new public comment (root or reply).
     */
    public function store(Request $request, Article $article): JsonResponse
    {
        $validated = $request->validate([
            'content' => 'required|string|max:2000',
            'parent_id' => 'nullable|exists:article_comments,id',
        ]);

        // Check if user is blocked
        $isBlocked = \App\Models\BlockedCommenter::where('user_id', Auth::id())->exists();
        if ($isBlocked) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak diizinkan untuk berkomentar.',
            ], 403);
        }

        $comment = ArticleComment::create([
            'article_id' => $article->id,
            'user_id' => Auth::id(),
            'parent_id' => $validated['parent_id'] ?? null,
            'content' => $validated['content'],
            'is_visible' => true,
            'status' => 'approved',
        ]);

        $comment->load('user');

        return response()->json([
            'success' => true,
            'message' => $validated['parent_id'] ? 'Balasan berhasil ditambahkan.' : 'Komentar berhasil ditambahkan.',
            'comment' => $this->formatComment($comment, Auth::id()),
        ]);
    }

    /**
     * Format comment for JSON response
     */
    private function formatComment($comment, $userId = null)
    {
        $data = [
            'id' => $comment->id,
            'content' => $comment->content,
            'parent_id' => $comment->parent_id,
            'created_at_formatted' => $comment->created_at->diffForHumans(),
            'is_owner' => $userId && $userId === $comment->user_id,
            'likes_count' => 0,
            'dislikes_count' => 0,
            'is_liked' => false,
            'is_disliked' => false,
            'replies_count' => $comment->replies()->where('is_visible', true)->where('status', 'approved')->count(),
            'user' => [
                'name' => $comment->user->name ?? 'User',
                'avatar_url' => $comment->user->avatar_url ?? null,
            ],
            'replies' => [],
        ];

        if ($comment->relationLoaded('replies') && $comment->replies->count() > 0) {
            $data['replies'] = $comment->replies->filter(function ($reply) {
                return $reply->is_visible && $reply->status === 'approved';
            })->map(function ($reply) use ($userId) {
                return $this->formatComment($reply, $userId);
            })->values();
        }

        return $data;
    }
}

