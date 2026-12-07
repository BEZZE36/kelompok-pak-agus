<?php

namespace App\Http\Controllers\Gallery;

use App\Http\Controllers\Controller;

use App\Models\Gallery;
use App\Models\GalleryComment;
use App\Services\Gallery\GalleryCommentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GalleryInteractionController extends Controller
{
    public function __construct(private readonly GalleryCommentService $commentService)
    {
    }

    /**
     * Toggle like on a gallery.
     */
    public function toggleGalleryLike(Gallery $gallery)
    {
        $user = Auth::user();

        if ($user->hasLikedGallery($gallery->id)) {
            $user->galleryLikes()->detach($gallery->id);
            $liked = false;
        } else {
            $user->galleryLikes()->attach($gallery->id);
            $liked = true;
        }

        return response()->json([
            'success' => true,
            'liked' => $liked,
            'likes_count' => $gallery->likes()->count(),
            'formatted_likes' => $gallery->formatted_likes_count,
        ]);
    }

    /**
     * Toggle wishlist on a gallery.
     */
    public function toggleWishlist(Gallery $gallery)
    {
        $user = Auth::user();

        $existing = \App\Models\ContentWishlist::where([
            'user_id' => $user->id,
            'content_type' => 'gallery',
            'content_id' => $gallery->id,
        ])->first();

        if ($existing) {
            $existing->delete();
            $wishlisted = false;
            $message = 'Dihapus dari wishlist';
        } else {
            \App\Models\ContentWishlist::create([
                'user_id' => $user->id,
                'content_type' => 'gallery',
                'content_id' => $gallery->id,
            ]);
            $wishlisted = true;
            $message = 'Ditambahkan ke wishlist';
        }

        return response()->json([
            'success' => true,
            'wishlisted' => $wishlisted,
            'message' => $message,
        ]);
    }

    /**
     * Store a new comment on a gallery.
     */
    public function storeComment(Request $request, Gallery $gallery)
    {
        $request->validate([
            'content' => 'required|string|min:3|max:1000',
            'parent_id' => 'nullable|exists:gallery_comments,id',
        ], [
            'content.required' => 'Komentar tidak boleh kosong.',
            'content.min' => 'Komentar minimal 3 karakter.',
            'content.max' => 'Komentar maksimal 1000 karakter.',
        ]);

        $comment = $gallery->comments()->create([
            'user_id' => Auth::id(),
            'content' => $request->input('content'),
            'parent_id' => $request->input('parent_id'),
            'is_approved' => true,
        ]);

        $comment->load('user');

        return response()->json([
            'success' => true,
            'message' => $request->parent_id ? 'Balasan berhasil ditambahkan.' : 'Komentar berhasil ditambahkan.',
            'comment' => $this->commentService->singlePayload($comment, Auth::id()),
        ]);
    }

    /**
     * Get comments for a gallery (paginated).
     */
    public function getComments(Gallery $gallery, Request $request)
    {
        return response()->json(
            $this->commentService->pagePayload($gallery, (int) $request->integer('page', 1), Auth::id())
        );
    }

    /**
     * Toggle like on a comment.
     */
    public function toggleLike(Request $request, GalleryComment $comment)
    {
        $userId = Auth::id();

        $existingLike = \DB::table('gallery_comment_likes')
            ->where('gallery_comment_id', $comment->id)
            ->where('user_id', $userId)
            ->first();

        if ($existingLike) {
            if ($existingLike->is_like) {
                \DB::table('gallery_comment_likes')
                    ->where('gallery_comment_id', $comment->id)
                    ->where('user_id', $userId)
                    ->delete();
                $isLiked = false;
            } else {
                \DB::table('gallery_comment_likes')
                    ->where('gallery_comment_id', $comment->id)
                    ->where('user_id', $userId)
                    ->update(['is_like' => true]);
                $isLiked = true;
            }
        } else {
            \DB::table('gallery_comment_likes')->insert([
                'gallery_comment_id' => $comment->id,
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
            'likes_count' => \DB::table('gallery_comment_likes')->where('gallery_comment_id', $comment->id)->where('is_like', true)->count(),
            'dislikes_count' => \DB::table('gallery_comment_likes')->where('gallery_comment_id', $comment->id)->where('is_like', false)->count(),
        ]);
    }

    /**
     * Toggle dislike on a comment.
     */
    public function toggleDislike(Request $request, GalleryComment $comment)
    {
        $userId = Auth::id();

        $existingLike = \DB::table('gallery_comment_likes')
            ->where('gallery_comment_id', $comment->id)
            ->where('user_id', $userId)
            ->first();

        if ($existingLike) {
            if (!$existingLike->is_like) {
                \DB::table('gallery_comment_likes')
                    ->where('gallery_comment_id', $comment->id)
                    ->where('user_id', $userId)
                    ->delete();
                $isDisliked = false;
            } else {
                \DB::table('gallery_comment_likes')
                    ->where('gallery_comment_id', $comment->id)
                    ->where('user_id', $userId)
                    ->update(['is_like' => false]);
                $isDisliked = true;
            }
        } else {
            \DB::table('gallery_comment_likes')->insert([
                'gallery_comment_id' => $comment->id,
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
            'likes_count' => \DB::table('gallery_comment_likes')->where('gallery_comment_id', $comment->id)->where('is_like', true)->count(),
            'dislikes_count' => \DB::table('gallery_comment_likes')->where('gallery_comment_id', $comment->id)->where('is_like', false)->count(),
        ]);
    }

    /**
     * Delete a comment.
     */
    public function deleteComment(GalleryComment $comment)
    {
        // Users cannot delete comments as per new policy
        return response()->json([
            'success' => false,
            'message' => 'Fitur hapus komentar telah dinonaktifkan.',
        ], 403);
    }
}

