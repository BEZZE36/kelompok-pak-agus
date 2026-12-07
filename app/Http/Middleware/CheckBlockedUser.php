<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckBlockedUser
{
    /**
     * Handle an incoming request.
     * API-first: Always return JSON response
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip admin routes - they use different auth guard
        if ($request->is('admin/*') || $request->is('admin')) {
            return $next($request);
        }

        // Skip API routes
        if ($request->is('api/*')) {
            return $next($request);
        }

        $user = $request->user();

        // If user is logged in and blocked
        if ($user && $user->status === 'blocked') {
            // Allow logout route
            if ($request->is('logout') || $request->is('*/logout')) {
                return $next($request);
            }

            // Allow blocked account page
            if ($request->is('account-blocked')) {
                return $next($request);
            }

            // Always return JSON for SPA
            return response()->json([
                'error' => 'Akun Anda telah diblokir.',
                'blocked' => true,
                'redirect' => '/account-blocked'
            ], 403);
        }

        return $next($request);
    }
}
