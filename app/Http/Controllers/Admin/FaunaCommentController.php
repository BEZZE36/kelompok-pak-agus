<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FaunaComment;
use App\Models\Fauna;
use App\Services\Notification\NotificationService;
use App\Services\Notification\PushNotificationService;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FaunaCommentController extends Controller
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
        $query = FaunaComment::with(['user', 'admin', 'fauna', 'replies.user', 'replies.admin'])
            ->topLevel();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('content', 'ilike', "%{$search}%")
                    ->orWhereHas('user', fn($u) => $u->where('name', 'ilike', "%{$search}%")->orWhere('email', 'ilike', "%{$search}%"));
            });
        }

        if ($request->filled('fauna_id')) {
            $query->where('fauna_id', $request->fauna_id);
        }

        $comments = $query->orderBy('is_pinned', 'desc')->latest()->paginate(15)->withQueryString();

        $comments->getCollection()->transform(fn($c) => [
            'id' => $c->id,
            'content' => $c->content,
            'is_visible' => $c->is_approved,
            'is_pinned' => $c->is_pinned,
            'fauna_id' => $c->fauna_id,
            'created_at' => $c->created_at,
            'likes_count' => $c->likes_count ?? 0,
            'dislikes_count' => $c->dislikes_count ?? 0,
            'image' => app(MediaStorageService::class)->url($c->image),
            'user' => $c->user ? ['name' => $c->user->name, 'avatar' => $c->user->avatar_url ?? null] : null,
            'admin' => $c->admin ? ['name' => $c->admin->name] : null,
            'fauna' => $c->fauna ? ['name' => $c->fauna->name] : null,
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

        $faunaList = Fauna::orderBy('name')->get()->map(fn($f) => [
            'id' => $f->id,
            'name' => $f->name,
            'image' => $f->image_url,
        ]);
        $filters = $request->only(['search', 'fauna_id']);

        return response()->json(compact('comments', 'faunaList', 'filters'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'fauna_id' => 'required|exists:fauna,id',
            'content' => 'required|string|max:2000',
            'parent_id' => 'nullable|exists:fauna_comments,id',
        ]);

        FaunaComment::create([
            'admin_id' => Auth::guard('admin')->id(),
            'fauna_id' => $request->input('fauna_id'),
            'content' => $request->input('content'),
            'parent_id' => $request->input('parent_id'),
            'is_approved' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => $request->parent_id ? 'Balasan berhasil ditambahkan' : 'Komentar berhasil ditambahkan'
        ]);
    }

    public function reply(Request $request, FaunaComment $comment)
    {
        $request->validate([
            'content' => 'required|string|max:2000',
        ]);

        FaunaComment::create([
            'admin_id' => Auth::guard('admin')->id(),
            'fauna_id' => $comment->fauna_id,
            'content' => $request->input('content'),
            'parent_id' => $comment->id,
            'is_approved' => true,
        ]);

        $fauna = $comment->fauna;
        if ($fauna && $comment->user_id) {
            $participantUserIds = FaunaComment::where('fauna_id', $comment->fauna_id)
                ->where(function ($q) use ($comment) {
                    $q->where('id', $comment->id)->orWhere('parent_id', $comment->id);
                })
                ->whereNotNull('user_id')
                ->pluck('user_id')->unique()->toArray();

            $url = route('fauna.show', $fauna->slug);
            $this->notificationService->notifyCommentReply($comment->user_id, $participantUserIds, 'Fauna', $fauna->name, $url);

            foreach (array_unique(array_filter(array_merge([$comment->user_id], $participantUserIds))) as $userId) {
                $this->pushNotificationService->notifyCommentReply($userId, 'Fauna', $fauna->name, $url);
            }
        }

        return response()->json(['success' => true, 'message' => 'Balasan berhasil ditambahkan']);
    }

    public function destroy(FaunaComment $comment)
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
            'ids.*' => 'exists:fauna_comments,id'
        ]);

        FaunaComment::whereIn('id', $request->ids)->delete();

        return response()->json([
            'success' => true,
            'message' => count($request->ids) . ' komentar berhasil dihapus'
        ]);
    }

    public function toggleStatus(FaunaComment $comment)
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

    public function togglePin(FaunaComment $comment)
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
