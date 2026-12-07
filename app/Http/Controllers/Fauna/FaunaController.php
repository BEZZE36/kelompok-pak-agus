<?php

namespace App\Http\Controllers\Fauna;

use App\Http\Controllers\Controller;

use App\Models\Fauna;
use Illuminate\Http\Request;

class FaunaController extends Controller
{
    /**
     * Display the Fauna index page - API-first
     * Optimized with caching and lazy loading for page > 1
     */
    public function index(Request $request)
    {
        $query = Fauna::active()
            ->select([
                'id',
                'name',
                'slug',
                'scientific_name',
                'local_name',
                'category',
                'conservation_status',
                'image_path',
                'is_featured',
                'is_active',
                'sort_order',
                'view_count',
                'created_at',
            ])
            ->with('images:id,fauna_id,image_path,is_primary,sort_order')
            ->ordered();

        if ($request->filled('category')) {
            $query->byCategory($request->category);
        }

        if ($request->filled('conservation_status')) {
            $query->where('conservation_status', $request->conservation_status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('local_name', 'ilike', "%{$search}%")
                    ->orWhere('scientific_name', 'ilike', "%{$search}%");
            });
        }

        $sort = $request->get('sort', 'newest');
        match ($sort) {
            'alphabetical' => $query->orderBy('name', 'asc'),
            'popular' => $query->orderBy('view_count', 'desc'),
            default => null,
        };

        $fauna = $query->paginate(12)->withQueryString();

        $filters = [
            'search' => $request->search,
            'category' => $request->category,
            'conservation_status' => $request->conservation_status,
            'sort' => $request->sort ?? 'newest',
        ];

        // Only load metadata/stats on first page (lazy loading for subsequent pages)
        $page = $request->input('page', 1);

        if ($page == 1) {
            $categories = Fauna::CATEGORIES;
            $conservationStatuses = Fauna::CONSERVATION_STATUSES;
            $featuredFauna = cache()->remember('fauna_featured', 300, function () {
                return Fauna::active()
                    ->select(['id', 'name', 'slug', 'scientific_name', 'local_name', 'category', 'conservation_status', 'image_path', 'is_featured'])
                    ->with('images:id,fauna_id,image_path,is_primary,sort_order')
                    ->featured()
                    ->take(10)
                    ->get();
            });

            $stats = cache()->remember('fauna_stats', 300, function () {
                return [
                    'totalFauna' => Fauna::active()->count(),
                    'totalEndemic' => Fauna::active()->where('category', 'endemik')->count(),
                    'totalEndangered' => Fauna::active()->whereNotNull('conservation_status')->count(),
                    'totalViews' => Fauna::active()->sum('view_count'),
                ];
            });
        } else {
            // Skip heavy data on page > 1 - frontend already has them
            $categories = [];
            $conservationStatuses = [];
            $featuredFauna = [];
            $stats = null;
        }

        return response()->json(compact('fauna', 'categories', 'conservationStatuses', 'featuredFauna', 'filters', 'stats'));
    }

    /**
     * Display individual Fauna detail - API-first
     */
    public function show(Fauna $fauna)
    {
        if (!$fauna->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Fauna tidak ditemukan.'
            ], 404);
        }

        $fauna->load(['images']);
        
        $sessionKey = 'viewed_fauna_' . $fauna->id;
        if (!session()->has($sessionKey)) {
            $fauna->increment('view_count');
            session()->put($sessionKey, true);
        }

        // Limit comments to first 20
        $comments = $fauna->comments()
            ->whereNull('parent_id')
            ->where('is_approved', true)
            ->with([
                'user:id,name,avatar',
                'admin:id,name',
                'replies' => function ($q) {
                    $q->where('is_approved', true)->with(['user:id,name,avatar', 'admin:id,name'])->orderBy('created_at', 'asc');
                }
            ])
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->take(20)
            ->get();

        $relatedFauna = Fauna::active()
            ->select(['id', 'name', 'slug', 'scientific_name', 'local_name', 'category', 'conservation_status', 'image_path'])
            ->with('images:id,fauna_id,image_path,is_primary,sort_order')
            ->where('category', $fauna->category)
            ->where('id', '!=', $fauna->id)
            ->take(3)
            ->get();

        return response()->json(compact('fauna', 'relatedFauna', 'comments'));
    }
}
