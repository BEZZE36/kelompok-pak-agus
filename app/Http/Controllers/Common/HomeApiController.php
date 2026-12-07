<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Announcement;
use App\Models\Destination;
use App\Models\Fauna;
use App\Models\Feedback;
use App\Models\Flora;
use App\Models\Gallery;
use App\Models\NewsletterSubscriber;
use App\Models\Setting;
use App\Models\VisitorLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class HomeApiController extends Controller
{
    /**
     * Shared public shell data. Keeping this in one request removes duplicate
     * site-info, auth, newsletter, and announcement requests during startup.
     */
    public function publicBootstrap(): JsonResponse
    {
        $siteInfo = Cache::remember('public_bootstrap_site_info', 600, fn() => [
            'contact_phone' => Setting::getSetting('contact_phone', ''),
            'contact_whatsapp' => Setting::getSetting('contact_whatsapp', ''),
            'contact_email' => Setting::getSetting('contact_email', 'info@tnll.id'),
            'contact_address' => Setting::getSetting('contact_address', 'Sulawesi Tengah, Indonesia'),
            'contact_latitude' => Setting::getSetting('contact_latitude', '-0.8924096'),
            'contact_longitude' => Setting::getSetting('contact_longitude', '119.8295628'),
            'facebook_url' => Setting::getSetting('facebook_url', ''),
            'instagram_url' => Setting::getSetting('instagram_url', ''),
            'youtube_url' => Setting::getSetting('youtube_url', ''),
            'tiktok_url' => Setting::getSetting('tiktok_url', ''),
            'google_maps_embed' => Setting::getSetting('google_maps_embed', ''),
            'site_name' => 'TNLL Explore',
        ]);

        $announcements = Cache::remember('public_bootstrap_announcements', 60, fn() => Announcement::active()
            ->latest('id')
            ->get([
                'id',
                'title',
                'message',
                'type',
                'notification_type',
                'bg_color',
                'text_color',
                'link_url',
                'link_text',
                'is_dismissible',
                'created_at',
            ])
            ->map(fn($item) => [
                'id' => $item->id,
                'title' => $item->title,
                'message' => $item->message,
                'type' => $item->type,
                'notification_type' => $item->notification_type ?? 'info',
                'bg_color' => $item->bg_color,
                'text_color' => $item->text_color,
                'link_url' => $item->link_url,
                'link_text' => $item->link_text,
                'is_dismissible' => $item->is_dismissible,
                'created_at' => $item->created_at->diffForHumans(),
            ])->values());

        $user = auth()->user();
        $userData = null;
        $newsletter = null;

        if ($user) {
            $userData = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatar' => $user->avatar_url,
                'is_admin' => false,
                'wishlisted_destination_ids' => $user->wishlist()->pluck('destinations.id')->all(),
            ];

            $subscription = NewsletterSubscriber::where('user_id', $user->id)->first();
            if ($subscription) {
                $newsletter = [
                    'is_active' => (bool) $subscription->is_active,
                    'disabled_by_admin' => (bool) ($subscription->disabled_by_admin ?? false),
                    'email' => $subscription->email,
                ];
            }
        }

        return $this->noStore(response()->json([
            'site_info' => $siteInfo,
            'announcements' => $announcements,
            'user' => $userData,
            'newsletter_subscription' => $newsletter,
        ]));
    }

    /**
     * Home page data API — all sections in one request.
     * Cached with stampede prevention, auto-invalidated on model updates.
     */
    public function index(): JsonResponse
    {
        $data = Cache::remember('home_page_data', 600, function () {
            $destinations = Destination::with([
                'category:id,name,slug',
                'primaryImage',
                'prices:id,destination_id,category,price,is_active',
            ])
                ->where('is_active', true)
                ->orderByDesc('is_featured')
                ->orderByDesc('rating')
                ->take(6)
                ->get([
                    'id',
                    'slug',
                    'name',
                    'short_description',
                    'category_id',
                    'rating',
                    'city',
                    'address',
                    'is_featured',
                ])
                ->map(fn($dest) => [
                    'id' => $dest->id,
                    'slug' => $dest->slug,
                    'name' => $dest->name,
                    'short_description' => $dest->short_description,
                    'image' => $dest->primary_image_url,
                    'category' => $dest->category,
                    'rating' => $dest->rating ?? '4.8',
                    'city' => $dest->city,
                    'address' => $dest->address,
                    'is_featured' => (bool) $dest->is_featured,
                ]);

            $galleries = Gallery::with(['category:id,name,slug'])
                ->withCount('media')
                ->where('is_active', true)
                ->orderBy('sort_order', 'asc')
                ->take(8)
                ->get()
                ->map(fn($g) => [
                    'id' => $g->id,
                    'slug' => $g->slug,
                    'image' => $g->image_url ?? asset('assets/tnll-logo.png'),
                    'title' => $g->title,
                    'location' => $g->location ?? '',
                    'description' => strip_tags($g->description ?? ''),
                    // Note: the galleries table has BOTH a legacy string
                    // "category" column and the category() relation. The plain
                    // attribute shadows the relation, so read the eager-loaded
                    // relation explicitly (falls back to the legacy string,
                    // then 'Umum').
                    'category' => $g->getRelation('category')?->name ?? ($g->getAttributes()['category'] ?? null) ?: 'Umum',
                    'mediaCount' => ($g->media_count ?? 0) + 1,
                ]);

            $articles = Article::published()
                ->where('category', '!=', 'berita')
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->take(6)
                ->get(['id', 'slug', 'title', 'excerpt', 'featured_image', 'category', 'created_at'])
                ->map(fn($a) => [
                    'id' => $a->id,
                    'slug' => $a->slug,
                    'title' => $a->title,
                    'excerpt' => $a->excerpt ?? '',
                    'image_url' => $a->image_url,
                    'category_label' => $a->category_label ?? 'Artikel',
                    'created_at' => $a->created_at->format('d M Y'),
                ]);

            $news = Article::published()
                ->where('category', 'berita')
                ->orderBy('published_at', 'desc')
                ->orderBy('id', 'desc')
                ->take(4)
                ->get(['id', 'slug', 'title', 'excerpt', 'featured_image', 'category', 'published_at', 'reading_time'])
                ->map(fn($n) => [
                    'id' => $n->id,
                    'slug' => $n->slug,
                    'title' => $n->title,
                    'excerpt' => $n->excerpt ?? '',
                    'image_url' => $n->image_url,
                    'category' => $n->category_label,
                    'created_at' => $n->formatted_date,
                    'read_time' => $n->reading_time,
                ]);

            $faqItems = Setting::getSetting('faq_items', []);
            if (is_string($faqItems)) {
                $faqItems = json_decode($faqItems, true) ?? [];
            }

            $testimonials = Feedback::with(['destination:id,name', 'user:id,name,avatar'])
                ->where('is_published', true)
                ->orderBy('created_at', 'desc')
                ->take(6)
                ->get()
                ->map(fn($t) => [
                    'id' => $t->id,
                    'name' => $t->display_name_text,
                    'rating' => $t->rating,
                    'content' => $t->message,
                    'destination' => $t->destination?->name ?? null,
                    'created_at' => $t->created_at,
                    'is_verified' => true,
                ]);

            $avgRating = Cache::remember('home_avg_rating', 600, fn() => round(Feedback::where('is_published', true)->avg('rating') ?? 4.8, 1));
            $totalReviews = Cache::remember('home_total_reviews', 600, fn() => Feedback::where('is_published', true)->count());

            return [
                'destinations' => $destinations,
                'galleries' => $galleries,
                'articles' => $articles,
                'news' => $news,
                'faqItems' => array_slice($faqItems, 0, 5),
                'testimonials' => $testimonials,
                'avgRating' => $avgRating,
                'totalReviews' => $totalReviews,
            ];
        });

        $stats = Cache::remember('home_stats', 3600, function () {
            return [
                'destinations' => Destination::where('is_active', true)->count(),
                'flora' => Flora::count(),
                'fauna' => Fauna::count(),
                'visitors' => VisitorLog::count(),
            ];
        });

        $data['stats'] = $stats;

        return response()->json($data)->header('Cache-Control', 'public, max-age=60')->header('Vary', 'Accept-Encoding');
    }

    /**
     * Auth endpoints must NEVER be cached (browser/shared cache).
     */
    private function noStore(JsonResponse $response): JsonResponse
    {
        return $response
            ->header('Cache-Control', 'no-store, private')
            ->header('Vary', 'Cookie');
    }

    /**
     * Get current authenticated user data.
     */
    public function authUser(): JsonResponse
    {
        $user = auth()->user();
        if (!$user) {
            return $this->noStore(response()->json(null));
        }

        $wishlistedIds = $user->wishlist()->pluck('destinations.id')->toArray();

        return $this->noStore(response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar_url,
            'is_admin' => false,
            'wishlisted_destination_ids' => $wishlistedIds,
        ]));
    }

    /**
     * Check authentication status.
     */
    public function authCheck(): JsonResponse
    {
        if (!auth()->check()) {
            return $this->noStore(response()->json(['authenticated' => false], 401));
        }

        return $this->noStore(response()->json(['authenticated' => true, 'user' => auth()->user()]));
    }

    /**
     * Session validation for real-time updates (polling endpoint).
     */
    public function sessionCheck(): JsonResponse
    {
        $user = auth()->user();

        if (!$user) {
            return $this->noStore(response()->json([
                'valid' => false,
                'reason' => 'not_authenticated',
                'redirect' => '/login',
            ], 401));
        }

        $sessionStartedAt = session('auth_time_web');
        $passwordChangedAt = $user->password_changed_at;

        if (!$sessionStartedAt) {
            session(['auth_time_web' => now()->timestamp]);
            $sessionStartedAt = now()->timestamp;
        }

        if ($passwordChangedAt && $passwordChangedAt->timestamp > $sessionStartedAt) {
            Auth::guard('web')->logout();
            session()->invalidate();

            return $this->noStore(response()->json([
                'valid' => false,
                'reason' => 'password_changed',
                'message' => 'Password Anda telah diubah. Silakan login kembali.',
                'redirect' => '/login',
            ], 401));
        }

        $wishlistedIds = $user->wishlist()->pluck('destinations.id')->toArray();

        return $this->noStore(response()->json([
            'valid' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'phone' => $user->phone,
                'avatar' => $user->avatar_url,
                'status' => $user->status,
                'is_admin' => false,
                'wishlisted_destination_ids' => $wishlistedIds,
            ],
        ]));
    }

    /**
     * Get site info for layouts.
     */
    public function siteInfo(): JsonResponse
    {
        return response()->json(Cache::remember('site_info_api', 600, function () {
            return [
                'contact_phone' => Setting::getSetting('contact_phone', ''),
                'contact_whatsapp' => Setting::getSetting('contact_whatsapp', ''),
                'contact_email' => Setting::getSetting('contact_email', 'info@tnll.id'),
                'contact_address' => Setting::getSetting('contact_address', 'Sulawesi Tengah, Indonesia'),
                'contact_latitude' => Setting::getSetting('contact_latitude', '-0.8924096'),
                'contact_longitude' => Setting::getSetting('contact_longitude', '119.8295628'),
                'facebook_url' => Setting::getSetting('facebook_url', ''),
                'instagram_url' => Setting::getSetting('instagram_url', ''),
                'youtube_url' => Setting::getSetting('youtube_url', ''),
                'tiktok_url' => Setting::getSetting('tiktok_url', ''),
                'google_maps_embed' => Setting::getSetting('google_maps_embed', ''),
                'site_name' => 'TNLL Explore',
            ];
        }));
    }

    /**
     * Check user status (for blocked account page).
     */
    public function checkUserStatus(): JsonResponse
    {
        $user = auth()->user();

        if (!$user) {
            return response()->json(['status' => 'guest', 'logged_in' => false]);
        }

        return response()->json([
            'status' => $user->status,
            'logged_in' => true,
            'is_blocked' => $user->status === 'blocked',
        ]);
    }

    /**
     * Check email/phone uniqueness for profile validation.
     */
    public function checkUnique(Request $request): JsonResponse
    {
        $user = auth()->user();
        $field = $request->input('field');
        $value = $request->input('value');

        if (!$user || !$field || !$value) {
            return response()->json(['available' => true]);
        }

        $exists = \App\Models\User::where($field, $value)
            ->where('id', '!=', $user->id)
            ->exists();

        return response()->json([
            'available' => !$exists,
            'message' => $exists ? ($field === 'email'
                ? 'Email ini sudah digunakan oleh pengguna lain.'
                : 'Nomor telepon ini sudah digunakan oleh pengguna lain.') : null,
        ]);
    }

    /**
     * Check newsletter email uniqueness.
     */
    public function checkNewsletterEmail(Request $request): JsonResponse
    {
        $email = $request->input('email');
        $currentEmail = $request->input('current_email');

        if (!$email) {
            return response()->json(['available' => true]);
        }

        $query = \App\Models\NewsletterSubscriber::where('email', $email);

        if ($currentEmail) {
            $query->where('email', '!=', $currentEmail);
        }

        $exists = $query->exists();

        return response()->json([
            'available' => !$exists,
            'message' => $exists ? 'Email ini sudah terdaftar untuk newsletter.' : null,
        ]);
    }

    /**
     * Verify current password for real-time validation.
     */
    public function verifyPassword(Request $request): JsonResponse
    {
        $user = auth()->user();
        $password = $request->input('password');

        if (!$user || !$password) {
            return response()->json(['valid' => false]);
        }

        $valid = Hash::check($password, $user->password);

        return response()->json([
            'valid' => $valid,
            'message' => $valid ? null : 'Password saat ini tidak sesuai.',
        ]);
    }
}
