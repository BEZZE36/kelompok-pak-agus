<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;

use App\Models\Destination;
use App\Models\ArticleFavorite;
use App\Models\ContentWishlist;
use App\Models\Flora;
use App\Models\Fauna;
use App\Models\Gallery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    /**
     * Display a listing of wishlists - API-first
     */
    public function index()
    {
        $user = Auth::user();

        $destinations = $user->wishlist()->with(['images', 'prices'])->latest('wishlists.created_at')->paginate(12);

        // Get content wishlists from new table
        $contentWishlists = ContentWishlist::where('user_id', $user->id)->get();

        // Flora wishlists
        $floraIds = $contentWishlists->where('content_type', 'flora')->pluck('content_id');
        $floraItems = Flora::whereIn('id', $floraIds)->get();

        // Fauna wishlists
        $faunaIds = $contentWishlists->where('content_type', 'fauna')->pluck('content_id');
        $faunaItems = Fauna::whereIn('id', $faunaIds)->get();

        // Gallery wishlists
        $galleryIds = $contentWishlists->where('content_type', 'gallery')->pluck('content_id');
        $galleryItems = Gallery::whereIn('id', $galleryIds)->get();

        // Blog/Article wishlists from ContentWishlist
        $articleIds = $contentWishlists->where('content_type', 'article')->pluck('content_id');
        $blogFromContent = \App\Models\Article::whereIn('id', $articleIds)->get();

        // News wishlists from ContentWishlist
        $newsIds = $contentWishlists->where('content_type', 'news')->pluck('content_id');
        $newsFromContent = \App\Models\Article::whereIn('id', $newsIds)->get();

        // Also check legacy ArticleFavorite table for backwards compatibility
        $articles = ArticleFavorite::with([
            'article' => function ($q) {
                $q->select('id', 'title', 'slug', 'excerpt', 'featured_image', 'category', 'published_at', 'views_count', 'likes_count');
            }
        ])
            ->where('user_id', $user->id)
            ->latest()
            ->get()
            ->map(fn($fav) => $fav->article)
            ->filter();

        $blogFromFavorite = $articles->filter(fn($a) => $a->category !== 'berita');
        $newsFromFavorite = $articles->filter(fn($a) => $a->category === 'berita');

        // Merge both sources and remove duplicates
        $blogArticles = $blogFromContent->merge($blogFromFavorite)->unique('id')->values();
        $newsArticles = $newsFromContent->merge($newsFromFavorite)->unique('id')->values();

        return response()->json([
            'destinations' => $destinations,
            'blogArticles' => $blogArticles,
            'newsArticles' => $newsArticles,
            'floraItems' => $floraItems,
            'faunaItems' => $faunaItems,
            'galleryItems' => $galleryItems,
        ]);
    }

    /**
     * Toggle wishlist status - API-first
     */
    public function toggle(Request $request, $slug)
    {
        $destination = Destination::where('slug', $slug)->firstOrFail();
        $user = Auth::user();

        if ($user->hasWishlist($destination->id)) {
            $user->wishlist()->detach($destination->id);
            $message = 'Destinasi dihapus dari favorit.';
            $status = 'removed';
        } else {
            $user->wishlist()->attach($destination->id);
            $message = 'Destinasi ditambahkan ke favorit.';
            $status = 'added';
        }

        return response()->json([
            'status' => 'success',
            'action' => $status,
            'message' => $message
        ]);
    }
}

