<?php

namespace App\Http\Controllers\Common;

use App\Http\Controllers\Controller;
use App\Services\Storage\MediaStorageService;
use Illuminate\Support\Facades\Cache;

class MediaController extends Controller
{
    /**
     * Allowed public object-key prefixes.
     */
    private const ALLOWED_PREFIXES = [
        'announcements/',
        'articles/',
        'avatars/',
        'banners/',
        'chat/',
        'comments/',
        'destinations/',
        'events/',
        'fauna/',
        'feedbacks/',
        'flora/',
        'galleries/',
        'news/',
        'reviews/',
        'site/',
        'tickets/',
        'uploads/',
    ];

    /**
     * Serve or redirect to short-lived signed B2 URL for media objects.
     */
    public function show(string $path)
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');

        if ($path === '' || str_contains($path, '..') || !$this->isAllowed($path)) {
            abort(404);
        }

        // Cache signedUrl for 50 minutes to avoid AWS signature computation on repeated requests
        $cacheKey = 'media:signed:' . md5($path);
        try {
            $url = Cache::remember($cacheKey, 3000, function () use ($path) {
                return app(MediaStorageService::class)->signedUrl($path, 60);
            });
        } catch (\Throwable) {
            abort(404);
        }

        return redirect()->away($url, 302, [
            'Cache-Control' => 'public, max-age=3000, stale-while-revalidate=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function isAllowed(string $path): bool
    {
        foreach (self::ALLOWED_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
