<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * True Server-Side Response Cache + HTTP Cache Headers (ETag + Cache-Control).
 * On Cache HIT: returns cached JSON response immediately with 0 DB queries / 0 controller overhead.
 */
class CacheResponse
{
    public function handle(Request $request, Closure $next, int $maxAge = 60): Response
    {
        // Only cache GET requests
        if (!$request->isMethod('GET')) {
            return $next($request);
        }

        // Skip for authenticated requests or personal/session endpoints
        if ($request->user() || $request->is('api/auth/*', 'api/user/*', 'api/newsletter/status', 'api/public/bootstrap')) {
            $response = $next($request);
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Vary', 'Cookie');
            return $response;
        }

        // Server response cache lookup
        $cacheKey = 'resp_cache:' . md5($request->fullUrl());
        $cached = Cache::get($cacheKey);

        if ($cached !== null && is_array($cached) && isset($cached['content'], $cached['etag'])) {
            $etag = $cached['etag'];
            $ifNoneMatch = $request->header('If-None-Match');
            if ($ifNoneMatch === $etag) {
                return response('', 304)
                    ->header('ETag', $etag)
                    ->header('Cache-Control', "public, max-age={$maxAge}")
                    ->header('X-Cache-Status', 'HIT-304');
            }

            return response($cached['content'], 200, [
                'Content-Type' => 'application/json',
                'ETag' => $etag,
                'Cache-Control' => "public, max-age={$maxAge}",
                'Vary' => 'Accept, Accept-Encoding',
                'X-Cache-Status' => 'HIT-200',
            ]);
        }

        // Cache MISS: proceed to controller
        $response = $next($request);

        if ($response->isSuccessful() && !$request->user()) {
            $content = $response->getContent();
            $etag = '"' . md5($content) . '"';

            // Store in cache for maxAge seconds
            Cache::put($cacheKey, [
                'content' => $content,
                'etag' => $etag,
            ], $maxAge);

            $ifNoneMatch = $request->header('If-None-Match');
            if ($ifNoneMatch === $etag) {
                return response('', 304)
                    ->header('ETag', $etag)
                    ->header('Cache-Control', "public, max-age={$maxAge}")
                    ->header('X-Cache-Status', 'MISS-304');
            }

            $response->headers->set('ETag', $etag);
            $response->headers->set('Cache-Control', "public, max-age={$maxAge}");
            $response->headers->set('Vary', 'Accept, Accept-Encoding');
            $response->headers->set('X-Cache-Status', 'MISS-200');
        }

        return $response;
    }
}
