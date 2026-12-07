<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;

use App\Models\Article;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    /**
     * Display the news index page - API-first
     * Optimized with caching and lazy loading for page > 1
     */
    public function index(Request $request)
    {
        $query = Article::published()
            ->where('category', 'berita')
            ->select([
                'id',
                'title',
                'slug',
                'excerpt',
                'category',
                'featured_image',
                'author_name',
                'is_featured',
                'is_pinned',
                'views_count',
                'published_at',
                'created_at',
            ])
            ->orderByDesc('is_pinned')
            ->latest('published_at');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ilike', "%{$search}%")
                    ->orWhere('excerpt', 'ilike', "%{$search}%");
            });
        }

        if ($request->filled('archive')) {
            $parts = explode('-', $request->archive);
            if (count($parts) === 2) {
                $query->whereYear('published_at', $parts[0])
                    ->whereMonth('published_at', $parts[1]);
            }
        }

        $news = $query->paginate(9)->withQueryString();

        $filters = [
            'search' => $request->search,
            'archive' => $request->archive,
        ];

        // Only load metadata/stats on first page (lazy loading for subsequent pages)
        $page = $request->input('page', 1);

        if ($page == 1) {
            $featuredNews = cache()->remember('news_featured', 300, function () {
                return Article::published()
                    ->where('category', 'berita')
                    ->select(['id', 'title', 'slug', 'excerpt', 'category', 'featured_image', 'is_featured', 'published_at', 'views_count'])
                    ->featured()
                    ->latest('published_at')
                    ->take(10)
                    ->get();
            });

            $recentNews = cache()->remember('news_recent', 300, function () {
                return Article::published()
                    ->where('category', 'berita')
                    ->latest('published_at')
                    ->take(5)
                    ->get(['id', 'title', 'slug', 'featured_image', 'published_at', 'updated_at']);
            });

            $archives = cache()->remember('news_archives', 300, function () {
                return Article::published()
                    ->where('category', 'berita')
                    ->selectRaw('EXTRACT(YEAR FROM published_at)::int as year, EXTRACT(MONTH FROM published_at)::int as month, COUNT(*) as count')
                    ->groupBy('year', 'month')
                    ->orderByDesc('year')
                    ->orderByDesc('month')
                    ->take(6)
                    ->get()
                    ->filter(fn($item) => $item->month >= 1 && $item->month <= 12)
                    ->map(function ($item) {
                        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
                        return [
                            'value' => $item->year . '-' . str_pad($item->month, 2, '0', STR_PAD_LEFT),
                            'month_name' => $monthNames[$item->month - 1] ?? 'Unknown',
                            'year' => $item->year,
                            'count' => $item->count,
                        ];
                    })->values();
            });

            $stats = cache()->remember('news_stats', 300, function () {
                return [
                    'totalViews' => Article::published()->where('category', 'berita')->sum('views_count'),
                    'totalComments' => \App\Models\ArticleComment::whereHas('article', function ($q) {
                        $q->published()->where('category', 'berita');
                    })->count(),
                ];
            });
        } else {
            // Skip heavy data on page > 1 - frontend already has them
            $featuredNews = [];
            $recentNews = [];
            $archives = [];
            $stats = null;
        }

        return response()->json(compact('news', 'featuredNews', 'recentNews', 'archives', 'filters', 'stats'));
    }

    /**
     * Display individual news article - API-first
     */
    public function show($slug)
    {
        $article = Article::published()
            ->with(['tags'])
            ->where('category', 'berita')
            ->where('slug', $slug)
            ->firstOrFail();

        $sessionKey = 'viewed_news_' . $article->id;
        if (!session()->has($sessionKey)) {
            $article->incrementViews();
            session()->put($sessionKey, true);
        }

        $relatedNews = Article::published()
            ->select(['id', 'title', 'slug', 'excerpt', 'category', 'featured_image', 'published_at', 'views_count'])
            ->where('id', '!=', $article->id)
            ->where('category', 'berita')
            ->latest('published_at')
            ->take(3)
            ->get();

        // Limit comments to first 30
        $comments = \App\Models\ArticleComment::with(['user', 'admin', 'replies.user', 'replies.admin'])
            ->where('article_id', $article->id)
            ->root()
            ->visible()
            ->orderByDesc('is_pinned')
            ->latest()
            ->take(30)
            ->get()
            ->map(fn($c) => [
                'id' => $c->id,
                'content' => $c->content,
                'created_at' => $c->created_at,
                'is_pinned' => $c->is_pinned,
                'user' => $c->user ? ['id' => $c->user->id, 'name' => $c->user->name] : null,
                'admin' => $c->admin ? ['name' => $c->admin->name] : null,
                'replies' => $c->replies->filter(fn($r) => $r->is_visible)->map(fn($r) => [
                    'id' => $r->id,
                    'content' => $r->content,
                    'created_at' => $r->created_at,
                    'user' => $r->user ? ['id' => $r->user->id, 'name' => $r->user->name] : null,
                    'admin' => $r->admin ? ['name' => $r->admin->name] : null,
                ])->values(),
            ]);

        return response()->json(compact('article', 'relatedNews', 'comments'));
    }
}
