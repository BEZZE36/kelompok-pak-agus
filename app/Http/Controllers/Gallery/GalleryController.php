<?php

namespace App\Http\Controllers\Gallery;

use App\Http\Controllers\Controller;

use App\Models\Gallery;
use App\Models\GalleryCategory;
use App\Models\Destination;
use App\Services\Gallery\GalleryCommentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GalleryController extends Controller
{
    public function __construct(private readonly GalleryCommentService $commentService)
    {
    }

    /**
     * Display the Gallery page - API-first
     * Optimized with caching and lazy loading for page > 1
     */
    public function index(Request $request)
    {
        $query = Gallery::active()->with([
            'destination:id,name,slug',
            'category:id,name,slug',
            'media',
        ]);

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        if ($request->filled('type')) {
            $request->type === 'image' ? $query->images() : ($request->type === 'video' ? $query->videos() : null);
        }

        if ($request->filled('category')) {
            $query->whereHas('category', fn($q) => $q->where('slug', $request->category));
        }

        if ($request->filled('destination')) {
            $query->where('destination_id', $request->destination);
        }

        if ($request->filled('tag')) {
            $query->whereJsonContains('tags', $request->tag);
        }

        $sort = $request->get('sort', 'newest');
        match ($sort) {
            'popular' => $query->popular(),
            'most_liked' => $query->orderByDesc('likes_count'),
            'alphabetical' => $query->alphabetical(),
            default => $query->ordered(),
        };

        $galleries = $query->withCount('likes')->paginate(16)->withQueryString();

        $filters = [
            'search' => $request->search,
            'type' => $request->type,
            'category' => $request->category,
            'destination' => $request->destination,
            'sort' => $request->sort ?? 'newest',
        ];

        // Only load metadata/stats on first page (lazy loading for subsequent pages)
        $page = $request->input('page', 1);

        if ($page == 1) {
            $categories = cache()->remember('gallery_categories', 300, function () {
                return GalleryCategory::where('is_active', true)->orderBy('name')->get();
            });

            $destinations = cache()->remember('gallery_destinations', 300, function () {
                return Destination::active()->orderBy('name')->get(['id', 'name', 'slug']);
            });

            $stats = cache()->remember('gallery_stats', 300, function () {
                return [
                    'totalGalleries' => Gallery::active()->count(),
                    'totalPhotos' => Gallery::active()->where('type', 'image')->count(),
                    'totalVideos' => Gallery::active()->where('type', 'video')->count(),
                    'totalViews' => Gallery::active()->sum('view_count'),
                    'totalLikes' => DB::table('gallery_likes')->count(),
                ];
            });
        } else {
            // Skip heavy data on page > 1 - frontend already has them
            $categories = [];
            $destinations = [];
            $stats = null;
        }

        return response()->json(compact('galleries', 'categories', 'destinations', 'filters', 'stats'));
    }


    /**
     * Display individual Gallery detail - API-first
     */
    public function show(string $slug)
    {
        $gallery = Gallery::where('slug', $slug)
            ->active()
            ->with(['destination', 'category', 'media'])
            ->withCount('likes')
            ->firstOrFail();

        $gallery->incrementViewCount();

        $related = Gallery::active()
            ->where('id', '!=', $gallery->id)
            ->where(
                fn($q) => $q
                    ->when($gallery->gallery_category_id, fn($q) => $q->where('gallery_category_id', $gallery->gallery_category_id))
                    ->when($gallery->destination_id, fn($q) => $q->orWhere('destination_id', $gallery->destination_id))
            )
            ->with(['destination', 'category'])
            ->withCount('likes')
            ->take(6)
            ->get();

        $user = auth()->user();

        return response()->json([
            'gallery' => $gallery,
            'related' => $related,
            'interactions' => [
                'liked' => $gallery->isLikedBy($user),
                'saved' => $gallery->isWishlistedBy($user),
            ],
            'comments' => $this->commentService->pagePayload($gallery, 1, $user?->id),
        ]);
    }

    /**
     * Track gallery view count - API-first
     */
    public function trackView(int $id)
    {
        $gallery = Gallery::find($id);

        if (!$gallery) {
            return response()->json(['success' => false, 'message' => 'Gallery not found'], 404);
        }

        $gallery->incrementViewCount();

        return response()->json(['success' => true, 'views' => $gallery->view_count]);
    }
}
