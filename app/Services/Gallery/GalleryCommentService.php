<?php

namespace App\Services\Gallery;

use App\Models\Gallery;
use App\Models\GalleryComment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GalleryCommentService
{
    public function pagePayload(Gallery $gallery, int $page = 1, ?int $userId = null): array
    {
        $paginator = $gallery->comments()
            ->approved()
            ->topLevel()
            ->with(['user', 'admin', 'replies.user', 'replies.admin'])
            ->latest()
            ->paginate(10, ['*'], 'page', max(1, $page));

        $allComments = $this->flattenComments($paginator->getCollection());
        [$counts, $interactions] = $this->interactionMaps($allComments->pluck('id')->all(), $userId);

        return [
            'success' => true,
            'comments' => $paginator->getCollection()
                ->map(fn (GalleryComment $comment) => $this->formatComment($comment, $userId, $counts, $interactions))
                ->values(),
            'has_more' => $paginator->hasMorePages(),
            'total' => $gallery->comments()->approved()->count(),
            'page' => $paginator->currentPage(),
        ];
    }

    public function singlePayload(GalleryComment $comment, ?int $userId = null): array
    {
        $comment->loadMissing(['user', 'admin', 'replies.user', 'replies.admin']);
        $allComments = $this->flattenComments(collect([$comment]));
        [$counts, $interactions] = $this->interactionMaps($allComments->pluck('id')->all(), $userId);

        return $this->formatComment($comment, $userId, $counts, $interactions);
    }

    private function flattenComments(Collection $comments): Collection
    {
        return $comments->flatMap(function (GalleryComment $comment): Collection {
            $replies = $comment->relationLoaded('replies') ? $this->flattenComments($comment->replies) : collect();
            return collect([$comment])->concat($replies);
        });
    }

    private function interactionMaps(array $commentIds, ?int $userId): array
    {
        if ($commentIds === []) return [[], []];

        $counts = [];
        DB::table('gallery_comment_likes')
            ->selectRaw('gallery_comment_id, is_like, COUNT(*) AS aggregate')
            ->whereIn('gallery_comment_id', $commentIds)
            ->groupBy('gallery_comment_id', 'is_like')
            ->get()
            ->each(function ($row) use (&$counts): void {
                $key = (bool) $row->is_like ? 'likes' : 'dislikes';
                $counts[$row->gallery_comment_id][$key] = (int) $row->aggregate;
            });

        $interactions = $userId
            ? DB::table('gallery_comment_likes')
                ->where('user_id', $userId)
                ->whereIn('gallery_comment_id', $commentIds)
                ->pluck('is_like', 'gallery_comment_id')
                ->all()
            : [];

        return [$counts, $interactions];
    }

    private function formatComment(GalleryComment $comment, ?int $userId, array $counts, array $interactions): array
    {
        $interaction = array_key_exists($comment->id, $interactions)
            ? (bool) $interactions[$comment->id]
            : null;
        $isAdmin = (bool) $comment->admin_id;
        $author = $isAdmin ? $comment->admin : $comment->user;
        $replies = $comment->relationLoaded('replies') ? $comment->replies : collect();

        return [
            'id' => $comment->id,
            'content' => $comment->content,
            'parent_id' => $comment->parent_id,
            'created_at_formatted' => $comment->created_at?->diffForHumans(),
            'is_owner' => (bool) ($userId && $userId === $comment->user_id),
            'is_admin' => $isAdmin,
            'is_pinned' => (bool) $comment->is_pinned,
            'likes_count' => $counts[$comment->id]['likes'] ?? 0,
            'dislikes_count' => $counts[$comment->id]['dislikes'] ?? 0,
            'is_liked' => $interaction === true,
            'is_disliked' => $interaction === false,
            'replies_count' => $replies->count(),
            'user' => [
                'name' => $author?->name ?? 'Pengguna',
                'avatar_url' => $author?->avatar_url ?? null,
            ],
            'replies' => $replies
                ->map(fn (GalleryComment $reply) => $this->formatComment($reply, $userId, $counts, $interactions))
                ->values(),
        ];
    }
}
