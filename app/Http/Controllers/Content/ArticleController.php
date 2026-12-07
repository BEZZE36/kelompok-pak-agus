<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;

use App\Models\Article;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    /**
     * Display the blog index page - API-first
     * Optimized with caching and lazy loading for page > 1
     */
    public function index(Request $request)
    {
        $query = Article::published()
            ->where('category', '!=', 'berita')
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

        if ($request->filled('category')) {
            $query->byCategory($request->category);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ilike', "%{$search}%")
                    ->orWhere('excerpt', 'ilike', "%{$search}%");
            });
        }

        $articles = $query->paginate(9)->withQueryString();

        $filters = [
            'search' => $request->search,
            'category' => $request->category,
        ];

        // Only load metadata/stats on first page (lazy loading for subsequent pages)
        $page = $request->input('page', 1);

        if ($page == 1) {
            $featuredArticles = cache()->remember('articles_featured', 300, function () {
                return Article::published()
                    ->where('category', '!=', 'berita')
                    ->select(['id', 'title', 'slug', 'excerpt', 'category', 'featured_image', 'is_featured', 'published_at', 'views_count'])
                    ->featured()
                    ->latest('published_at')
                    ->take(10)
                    ->get();
            });

            $categories = collect(Article::CATEGORIES)->except('berita')->toArray();

            $recentArticles = cache()->remember('articles_recent', 300, function () {
                return Article::published()
                    ->where('category', '!=', 'berita')
                    ->latest('published_at')
                    ->take(5)
                    ->get(['id', 'title', 'slug', 'featured_image', 'published_at', 'updated_at']);
            });

            $stats = cache()->remember('articles_stats', 300, function () {
                return [
                    'totalViews' => Article::published()->where('category', '!=', 'berita')->sum('views_count'),
                    'totalComments' => \App\Models\ArticleComment::whereHas('article', function ($q) {
                        $q->published()->where('category', '!=', 'berita');
                    })->count(),
                ];
            });
        } else {
            // Skip heavy data on page > 1 - frontend already has them
            $featuredArticles = [];
            $categories = [];
            $recentArticles = [];
            $stats = null;
        }

        return response()->json(compact('articles', 'featuredArticles', 'categories', 'recentArticles', 'filters', 'stats'));
    }

    /**
     * Display individual article - API-first
     */
    public function show($slug)
    {
        $article = Article::published()
            ->with(['tags'])
            ->where('slug', $slug)
            ->firstOrFail();
            
        $sessionKey = 'viewed_article_' . $article->id;
        if (!session()->has($sessionKey)) {
            $article->incrementViews();
            session()->put($sessionKey, true);
        }

        $relatedArticles = Article::published()
            ->select(['id', 'title', 'slug', 'excerpt', 'category', 'featured_image', 'published_at', 'views_count'])
            ->where('id', '!=', $article->id)
            ->where('category', $article->category)
            ->latest('published_at')
            ->take(3)
            ->get();

        if ($relatedArticles->count() < 3) {
            $moreArticles = Article::published()
                ->select(['id', 'title', 'slug', 'excerpt', 'category', 'featured_image', 'published_at', 'views_count'])
                ->where('id', '!=', $article->id)
                ->whereNotIn('id', $relatedArticles->pluck('id'))
                ->latest('published_at')
                ->take(3 - $relatedArticles->count())
                ->get();
            $relatedArticles = $relatedArticles->merge($moreArticles);
        }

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

        return response()->json(compact('article', 'relatedArticles', 'comments'));
    }
}
