<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryComment;
use App\Models\Gallery;
use App\Services\Notification\NotificationService;
use App\Services\Notification\PushNotificationService;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GalleryCommentController extends Controller
{
    protected NotificationService $notificationService;
    protected PushNotificationService $pushNotificationService;

    public function __construct(
        NotificationService $notificationService,
        PushNotificationService $pushNotificationService
    ) {
        $this->notificationService = $notificationService;
        $this->pushNotificationService = $pushNotificationService;
    }

    public function index(Request $request)
    {
        $query = GalleryComment::with(['user', 'gallery', 'admin', 'replies.user', 'replies.admin'])
            ->topLevel();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('content', 'ilike', "%{$search}%")
                    ->orWhereHas('user', function ($u) use ($search) {
                        $u->where('name', 'ilike', "%{$search}%")
                            ->orWhere('email', 'ilike', "%{$search}%");
                    });
            });
        }

        if ($request->filled('gallery_id')) {
            $query->where('gallery_id', $request->gallery_id);
        }

        $comments = $query->orderBy('is_pinned', 'desc')->latest()->paginate(15)->withQueryString();

        $comments->getCollection()->transform(fn($c) => [
            'id' => $c->id,
            'content' => $c->content,
            'is_visible' => $c->is_approved,
            'is_pinned' => $c->is_pinned,
            'gallery_id' => $c->gallery_id,
            'created_at' => $c->created_at,
            'likes_count' => $c->likes_count ?? 0,
            'dislikes_count' => $c->dislikes_count ?? 0,
            'image' => app(MediaStorageService::class)->url($c->image),
            'user' => $c->user ? ['name' => $c->user->name, 'avatar' => $c->user->avatar_url ?? null] : null,
            'admin' => $c->admin ? ['name' => $c->admin->name] : null,
            'gallery' => $c->gallery ? ['title' => $c->gallery->title, 'name' => $c->gallery->title] : null,
            'replies' => $c->replies->map(fn($r) => [
                'id' => $r->id,
                'content' => $r->content,
                'is_visible' => $r->is_approved,
                'is_pinned' => $r->is_pinned ?? false,
                'created_at' => $r->created_at,
                'likes_count' => $r->likes_count ?? 0,
                'dislikes_count' => $r->dislikes_count ?? 0,
                'image' => app(MediaStorageService::class)->url($r->image),
                'user' => $r->user ? ['name' => $r->user->name, 'avatar' => $r->user->avatar_url] : null,
                'admin' => $r->admin ? ['name' => $r->admin->name] : null,
            ]),
        ]);

        $galleryList = Gallery::orderBy('title')->get()->map(fn($g) => [
            'id' => $g->id,
            'name' => $g->title,
            'image' => $g->cover_url ?? $g->thumbnail_url,
        ]);
        $filters = $request->only(['search', 'gallery_id']);

        return response()->json(compact('comments', 'galleryList', 'filters'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'gallery_id' => 'required|exists:galleries,id',
            'content' => 'required|string|max:2000',
            'parent_id' => 'nullable|exists:gallery_comments,id',
        ]);

        GalleryComment::create([
            'admin_id' => Auth::guard('admin')->id(),
            'gallery_id' => $request->input('gallery_id'),
            'content' => $request->input('content'),
            'parent_id' => $request->input('parent_id'),
            'is_approved' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => $request->parent_id ? 'Balasan berhasil ditambahkan' : 'Komentar berhasil ditambahkan'
        ]);
    }

    public function reply(Request $request, GalleryComment $comment)
    {
        $request->validate([
            'content' => 'required|string|max:2000',
        ]);

        GalleryComment::create([
            'admin_id' => Auth::guard('admin')->id(),
            'gallery_id' => $comment->gallery_id,
            'content' => $request->input('content'),
            'parent_id' => $comment->id,
            'is_approved' => true,
        ]);

        $gallery = $comment->gallery;
        if ($gallery && $comment->user_id) {
            $participantUserIds = GalleryComment::where('gallery_id', $comment->gallery_id)
                ->where(function ($q) use ($comment) {
                    $q->where('id', $comment->id)->orWhere('parent_id', $comment->id);
                })
                ->whereNotNull('user_id')
                ->pluck('user_id')->unique()->toArray();

            $url = route('gallery.show', $gallery->slug);
            $this->notificationService->notifyCommentReply($comment->user_id, $participantUserIds, 'Galeri', $gallery->title, $url);

            foreach (array_unique(array_filter(array_merge([$comment->user_id], $participantUserIds))) as $userId) {
                $this->pushNotificationService->notifyCommentReply($userId, 'Galeri', $gallery->title, $url);
            }
        }

        return response()->json(['success' => true, 'message' => 'Balasan berhasil ditambahkan']);
    }

    public function destroy(GalleryComment $comment)
    {
        $comment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Komentar berhasil dihapus'
        ]);
    }

    public function batchDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:gallery_comments,id'
        ]);

        GalleryComment::whereIn('id', $request->ids)->delete();

        return response()->json([
            'success' => true,
            'message' => count($request->ids) . ' komentar berhasil dihapus'
        ]);
    }

    public function toggleStatus(GalleryComment $comment)
    {
        $comment->update([
            'is_approved' => !$comment->is_approved
        ]);

        return response()->json([
            'success' => true,
            'is_approved' => $comment->is_approved,
            'message' => $comment->is_approved ? 'Komentar disetujui' : 'Komentar disembunyikan'
        ]);
    }

    public function togglePin(GalleryComment $comment)
    {
        $comment->update([
            'is_pinned' => !$comment->is_pinned
        ]);

        return response()->json([
            'success' => true,
            'is_pinned' => $comment->is_pinned,
            'message' => $comment->is_pinned ? 'Komentar disematkan' : 'Komentar tidak lagi disematkan'
        ]);
    }
}
