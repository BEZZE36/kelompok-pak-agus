<?php

namespace App\Http\Controllers\Flora;

use App\Http\Controllers\Controller;

use App\Models\Flora;
use Illuminate\Http\Request;

class FloraController extends Controller
{
    /**
     * Display the Flora index page - API-first
     * Optimized with caching and lazy loading for page > 1
     */
    public function index(Request $request)
    {
        $query = Flora::active()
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
            ->with('images:id,flora_id,image_path,is_primary,sort_order')
            ->ordered();

        if ($request->filled('category')) {
            $query->byCategory($request->category);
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

        $flora = $query->paginate(12)->withQueryString();

        $filters = [
            'search' => $request->search,
            'category' => $request->category,
            'sort' => $request->sort ?? 'newest',
        ];

        // Only load metadata/stats on first page (lazy loading for subsequent pages)
        $page = $request->input('page', 1);

        if ($page == 1) {
            $categories = Flora::CATEGORIES;
            $featuredFlora = cache()->remember('flora_featured', 300, function () {
                return Flora::active()
                    ->select(['id', 'name', 'slug', 'scientific_name', 'local_name', 'category', 'image_path', 'is_featured'])
                    ->with('images:id,flora_id,image_path,is_primary,sort_order')
                    ->featured()
                    ->take(10)
                    ->get();
            });

            $stats = cache()->remember('flora_stats', 300, function () {
                return [
                    'totalFlora' => Flora::active()->count(),
                    'totalEndemik' => Flora::active()->where('category', 'endemik')->count(),
                    'totalLangka' => Flora::active()->where('category', 'langka')->count(),
                    'totalViews' => Flora::active()->sum('view_count'),
                ];
            });
        } else {
            // Skip heavy data on page > 1 - frontend already has them
            $categories = [];
            $featuredFlora = [];
            $stats = null;
        }

        return response()->json(compact('flora', 'categories', 'featuredFlora', 'filters', 'stats'));
    }

    /**
     * Display individual Flora detail - API-first
     */
    public function show(Flora $flora)
    {
        if (!$flora->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Flora tidak ditemukan.'
            ], 404);
        }

        $flora->load(['images']);
        
        $sessionKey = 'viewed_flora_' . $flora->id;
        if (!session()->has($sessionKey)) {
            $flora->increment('view_count');
            session()->put($sessionKey, true);
        }

        // Paginate comments instead of loading all
        $comments = $flora->comments()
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

        $relatedFlora = Flora::active()
            ->select(['id', 'name', 'slug', 'scientific_name', 'local_name', 'category', 'image_path'])
            ->with('images:id,flora_id,image_path,is_primary,sort_order')
            ->where('category', $flora->category)
            ->where('id', '!=', $flora->id)
            ->take(3)
            ->get();

        return response()->json(compact('flora', 'relatedFlora', 'comments'));
    }
}
