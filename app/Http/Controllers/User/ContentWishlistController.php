<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;

use App\Models\ContentWishlist;
use App\Models\Flora;
use App\Models\Fauna;
use App\Models\Article;
use App\Models\Gallery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ContentWishlistController extends Controller
{
    /**
     * Toggle wishlist for Flora
     */
    public function toggleFlora($slug)
    {
        $flora = Flora::where('slug', $slug)->firstOrFail();
        return $this->toggle('flora', $flora->id, $flora->name);
    }

    /**
     * Toggle wishlist for Fauna
     */
    public function toggleFauna($slug)
    {
        $fauna = Fauna::where('slug', $slug)->firstOrFail();
        return $this->toggle('fauna', $fauna->id, $fauna->name);
    }

    /**
     * Toggle wishlist for Article/Blog
     */
    public function toggleArticle($slug)
    {
        $article = Article::where('slug', $slug)->where('category', '!=', 'berita')->firstOrFail();
        return $this->toggle('article', $article->id, $article->title);
    }

    /**
     * Toggle wishlist for News
     */
    public function toggleNews($slug)
    {
        $news = Article::where('slug', $slug)->where('category', 'berita')->firstOrFail();
        return $this->toggle('news', $news->id, $news->title);
    }

    /**
     * Toggle wishlist for Gallery
     */
    public function toggleGallery($id)
    {
        $gallery = Gallery::findOrFail($id);
        return $this->toggle('gallery', $gallery->id, $gallery->title);
    }

    /**
     * Core toggle logic
     */
    private function toggle(string $type, int $contentId, string $name)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $existing = ContentWishlist::where('user_id', $user->id)
            ->where('content_type', $type)
            ->where('content_id', $contentId)
            ->first();

        if ($existing) {
            $existing->delete();
            return response()->json([
                'status' => 'success',
                'action' => 'removed',
                'message' => "$name dihapus dari favorit."
            ]);
        } else {
            ContentWishlist::create([
                'user_id' => $user->id,
                'content_type' => $type,
                'content_id' => $contentId,
            ]);
            return response()->json([
                'status' => 'success',
                'action' => 'added',
                'message' => "$name ditambahkan ke favorit."
            ]);
        }
    }

    /**
     * Get all wishlisted content for current user
     */
    public function index()
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $wishlists = ContentWishlist::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get()
            ->groupBy('content_type');

        return response()->json([
            'flora' => $wishlists->get('flora', collect())->pluck('content_id'),
            'fauna' => $wishlists->get('fauna', collect())->pluck('content_id'),
            'article' => $wishlists->get('article', collect())->pluck('content_id'),
            'news' => $wishlists->get('news', collect())->pluck('content_id'),
            'gallery' => $wishlists->get('gallery', collect())->pluck('content_id'),
        ]);
    }

    /**
     * Check if specific content is wishlisted
     */
    public function check(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json(['wishlisted' => false]);
        }

        $type = $request->query('type');
        $id = $request->query('id');

        $exists = ContentWishlist::where('user_id', $user->id)
            ->where('content_type', $type)
            ->where('content_id', $id)
            ->exists();

        return response()->json(['wishlisted' => $exists]);
    }
}
