<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrackVisitors
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip if admin or API or resource
        if ($request->is('admin*') || $request->is('api*') || $request->is('storage*')) {
            return $next($request);
        }

        // Skip AJAX/JSON requests (SPA API calls)
        if ($request->expectsJson() || $request->ajax()) {
            return $next($request);
        }

        // Simple bot filter (very basic)
        $userAgent = $request->header('User-Agent');
        if (str_contains(strtolower($userAgent), 'bot') || str_contains(strtolower($userAgent), 'spider')) {
            return $next($request);
        }

        // Throttle: 1 log per 10 minutes per IP+path, using default cache to avoid DB latency
        $cacheKey = 'visitor_' . md5($request->ip() . $request->path());
        if (\Illuminate\Support\Facades\Cache::has($cacheKey)) {
            return $next($request);
        }

        $response = $next($request);

        // Defer the non-critical DB write until the response lifecycle ends so
        // visitor tracking never adds latency to the page response.
        try {
            $visitorData = [
                'ip_address' => $request->ip(),
                'url' => $request->fullUrl(),
                'user_agent' => substr($userAgent ?? '', 0, 500),
                'user_id' => auth()->id(),
            ];

            \Illuminate\Support\Facades\Cache::put($cacheKey, true, 600);

            // Do not dispatch a closure to the queue here. A Request can retain
            // the PDO connection, which cannot be serialized by a queued closure
            // and caused the intermittent 500 on a visitor's first request.
            app()->terminating(static function () use ($visitorData): void {
                try {
                    \App\Models\VisitorLog::create($visitorData);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Visitor tracking failed after the response.', [
                        'exception' => $e->getMessage(),
                    ]);
                }
            });
        } catch (\Throwable $e) {
            // Tracking is non-critical and must never affect the page response.
        }

        return $response;
    }
}
