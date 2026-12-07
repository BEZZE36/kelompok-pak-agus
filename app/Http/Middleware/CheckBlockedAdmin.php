<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckBlockedAdmin
{
    /**
     * Handle an incoming request.
     * Check if the logged in admin is blocked/inactive.
     * API-first: Always return JSON response
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::guard('admin')->check()) {
            return $next($request);
        }

        $admin = Auth::guard('admin')->user();

        if (!$admin->is_active) {
            // Allow logout route
            if ($request->is('admin/logout') || $request->is('*/logout')) {
                return $next($request);
            }

            // Allow blocked account page
            if ($request->is('admin/account-blocked')) {
                return $next($request);
            }

            // Always return JSON for SPA
            return response()->json([
                'error' => 'Akun admin Anda telah dinonaktifkan.',
                'blocked' => true,
                'redirect' => '/admin/account-blocked'
            ], 403);
        }

        return $next($request);
    }
}
