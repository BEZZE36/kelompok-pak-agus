<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMenuAccess
{
    /**
     * Permission groups mapped to routes
     */
    private $menuGroups = [
        'dashboard' => '/admin/dashboard',
        'destinations' => '/admin/destinations',
        'flora' => '/admin/flora',
        'fauna' => '/admin/fauna',
        'gallery' => '/admin/gallery',
        'announcements' => '/admin/announcements',
        'articles' => '/admin/articles',
        'news' => '/admin/news',
        'newsletter' => '/admin/newsletter',
        'testimonial' => '/admin/testimonial',
        'site-info' => '/admin/site-info',
        'events' => '/admin/events',
        'bookings' => '/admin/bookings',
        'coupons' => '/admin/coupons',
        'users' => '/admin/users',
        'tickets' => '/admin/tickets',
        'activity-logs' => '/admin/activity-logs',
        'analytics' => '/admin/analytics',
        'admins' => '/admin/admins',
        'roles' => '/admin/roles',
        'database' => '/admin/database',
    ];

    /**
     * Handle permission check for admin routes
     * API-first: Always return JSON response
     */
    public function handle(Request $request, Closure $next, ?string $group = null): Response
    {
        $admin = auth('admin')->user();

        if (!$admin) {
            return response()->json([
                'message' => 'Unauthorized',
                'error' => 'unauthenticated',
                'redirect' => route('admin.login')
            ], 401);
        }

        // Super admin bypasses all checks
        if ($admin->isSuperAdmin()) {
            $request->attributes->set('permissionLevel', 'write');
            return $next($request);
        }

        // Auto-detect group from route if not specified
        if (!$group) {
            $group = $this->detectGroupFromRoute($request);
        }

        if (!$group) {
            return $next($request);
        }

        // Get permission level for this menu
        $hasAccess = $admin->hasPermission("access-{$group}");
        $hasRead = $admin->hasPermission("read-{$group}");
        $hasWrite = $admin->hasPermission("write-{$group}") ||
            $admin->hasPermission("scan-{$group}");

        // Determine permission level
        $permissionLevel = 'none';
        if ($hasWrite) {
            $permissionLevel = 'write';
        }
        elseif ($hasRead) {
            $permissionLevel = 'read';
        }
        elseif ($hasAccess) {
            $permissionLevel = 'access';
        }

        // Store permission level for controllers
        $request->attributes->set('permissionLevel', $permissionLevel);
        $request->attributes->set('menuGroup', $group);

        // LEVEL: NONE - No access at all
        if ($permissionLevel === 'none') {
            return response()->json([
                'message' => 'Anda tidak memiliki akses ke menu ini.',
                'error' => 'access_denied'
            ], 403);
        }

        // LEVEL: ACCESS ONLY - Can see menu but cannot open page
        if ($permissionLevel === 'access') {
            return response()->json([
                'message' => 'Menu ini hanya untuk ditampilkan. Anda tidak memiliki izin untuk membuka halaman ini.',
                'error' => 'access_only'
            ], 403);
        }

        // LEVEL: READ ONLY - Can view but cannot write
        if ($permissionLevel === 'read') {
            $isWriteOperation = in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE']);

            if ($isWriteOperation) {
                return response()->json([
                    'message' => 'Anda hanya memiliki akses Read Only. Tidak dapat melakukan perubahan.',
                    'error' => 'read_only',
                    'read_only' => true
                ], 403);
            }
        }

        // LEVEL: WRITE - Full access
        return $next($request);
    }

    private function detectGroupFromRoute(Request $request): ?string
    {
        $path = '/' . ltrim($request->path(), '/');

        foreach ($this->menuGroups as $group => $routePrefix) {
            if (str_starts_with($path, $routePrefix)) {
                return $group;
            }
        }

        return null;
    }
}
