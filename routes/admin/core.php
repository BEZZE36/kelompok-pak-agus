<?php

use Illuminate\Support\Facades\Route;
use App\Services\Storage\MediaStorageService;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\DestinationController as AdminDestinationController;

/* |-------------------------------------------------------------------------- | Admin Routes - Core |-------------------------------------------------------------------------- | Dashboard, auth, and core admin functionality */

// Admin Root Redirect
Route::get('/', function () {
    return auth('admin')->check()
    ? redirect()->route('admin.dashboard')
    : redirect()->route('admin.login');
});

// Admin Guest Routes (Login)
Route::middleware('guest:admin')->group(function () {
    Route::get('/login', [AdminAuthController::class , 'showLoginForm'])->name('login');
    Route::post('/login', [AdminAuthController::class , 'login'])->middleware('throttle:5,1');
});

// 2FA Verify (no auth — admin is not yet logged in during 2FA step)
Route::get('/two-factor/verify', fn() => view('app'))->name('two-factor.verify');
Route::post('/two-factor/verify', [\App\Http\Controllers\Auth\TwoFactorController::class , 'verify'])
    ->name('two-factor.verify.post')->middleware('throttle:5,1');

// 2FA Management (requires admin auth)
Route::middleware('auth:admin')->prefix('two-factor')->name('two-factor.')->group(function () {
    Route::get('/status', [\App\Http\Controllers\Auth\TwoFactorController::class , 'status'])->name('status');
    Route::post('/setup', [\App\Http\Controllers\Auth\TwoFactorController::class , 'setup'])->name('setup');
    Route::post('/confirm', [\App\Http\Controllers\Auth\TwoFactorController::class , 'confirmSetup'])->name('confirm');
    Route::post('/disable', [\App\Http\Controllers\Auth\TwoFactorController::class , 'disable'])->name('disable');
});

// Blocked Admin Page (requires auth but NOT blocked.admin check)
Route::middleware('auth:admin')->group(function () {
    Route::get('/account-blocked', function () {
            // For SPA: return the app shell, Vue Router will handle the component
            return view('app');
        }
        )->name('account.blocked');

        Route::post('/logout', [AdminAuthController::class , 'logout'])->name('logout');

        // API to check admin status
        Route::get('/api/check-status', function () {
            $admin = auth('admin')->user();
            return response()->json([
            'is_active' => $admin ? $admin->is_active : false
            ]);
        }
        )->name('api.check-status');

        // API to get current admin data (for SPA layouts)
        Route::get('/api/me', function () {
            $admin = auth('admin')->user();
            if (!$admin) {
                return response()->json(null, 401);
            }

            // Load permissions from roles
            $admin->load('roles.permissions');
            $permissions = $admin->roles->flatMap(function ($role) {
                    return $role->permissions->pluck('slug');
                }
                )->unique()->values()->toArray();

                return response()->json([
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'username' => $admin->username,
                'role' => $admin->role,
                'is_active' => $admin->is_active,
                'avatar' => app(MediaStorageService::class)->url($admin->avatar),
                'permissions' => $permissions,
                ]);
            }
            )->name('api.me');

            // Session validation for real-time updates (polling endpoint)
            Route::get('/api/session-check', function () {
            $admin = auth('admin')->user();

            if (!$admin) {
                return response()->json([
                'valid' => false,
                'reason' => 'not_authenticated',
                'redirect' => '/admin/login'
                ], 401);
            }

            // Check if password was changed after session started
            $sessionStartedAt = session('auth_time_admin');
            $passwordChangedAt = $admin->password_changed_at;

            // If session doesn't have auth_time (old session before this feature), set it now
            if (!$sessionStartedAt) {
                session(['auth_time_admin' => now()->timestamp]);
                $sessionStartedAt = now()->timestamp;
            }

            // Check if password was changed after session started
            if ($passwordChangedAt && $passwordChangedAt->timestamp > $sessionStartedAt) {
                // Password changed - invalidate session
                \Illuminate\Support\Facades\Auth::guard('admin')->logout();
                session()->invalidate();

                return response()->json([
                'valid' => false,
                'reason' => 'password_changed',
                'message' => 'Password Anda telah diubah. Silakan login kembali.',
                'redirect' => '/admin/login'
                ], 401);
            }

            // Load permissions from roles
            $admin->load('roles.permissions');
            $permissions = $admin->roles->flatMap(function ($role) {
                    return $role->permissions->pluck('slug');
                }
                )->unique()->values()->toArray();

                // Return current admin data for real-time sync
                return response()->json([
                'valid' => true,
                'admin' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'username' => $admin->username,
                'role' => $admin->role,
                'is_active' => $admin->is_active,
                'avatar' => app(MediaStorageService::class)->url($admin->avatar),
                'permissions' => $permissions,
                ]
                ]);
            }
            )->name('api.session-check');        });

// Admin Authenticated Routes (with blocked check)
Route::middleware(['auth:admin', 'blocked.admin', 'menu.access'])->group(function () {
    // Dashboard - return app view (Vue Router handles rendering)
    Route::get('/dashboard', function () {
            return view('app');
        }
        )->name('dashboard');

        // Dashboard API endpoint (for Vue component to fetch data)
        Route::get('/api/dashboard', [AdminDashboardController::class , 'index'])->name('api.dashboard');

        Route::get('/global-search', [\App\Http\Controllers\Admin\GlobalSearchController::class , 'search'])->name('global-search');

        // ============ ANALYTICS & REPORTS (SPA Compatible) ============
        // View Routes - return app shell for Vue Router
        Route::get('/analytics', fn() => view('app'))->name('analytics.index');
        Route::get('/reports/revenue', fn() => view('app'))->name('reports.revenue');
        Route::get('/reports/visitors', fn() => view('app'))->name('reports.visitors');
        Route::get('/reports/destinations', fn() => view('app'))->name('reports.destinations');

        // API Routes - return JSON data
        Route::get('/analytics/api/list', [\App\Http\Controllers\Admin\AnalyticsController::class , 'index'])->name('analytics.api.index');
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/api/revenue', [\App\Http\Controllers\Admin\ReportController::class , 'revenue'])->name('api.revenue');
            Route::get('/api/visitors', [\App\Http\Controllers\Admin\ReportController::class , 'visitors'])->name('api.visitors');
            Route::get('/api/destinations', [\App\Http\Controllers\Admin\ReportController::class , 'destinations'])->name('api.destinations');
        }
        );

        // Profile
        Route::get('/profile', [\App\Http\Controllers\Admin\AdminController::class , 'profile'])->name('profile');
        Route::put('/profile', [\App\Http\Controllers\Admin\AdminController::class , 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [\App\Http\Controllers\Admin\AdminController::class , 'updatePassword'])->name('profile.password');

        // ============ ADMIN MANAGEMENT (SPA Compatible) ============
        // View Routes - return app shell for Vue Router
        Route::get('admins', fn() => view('app'))->name('admins.index');
        Route::get('admins/create', fn() => view('app'))->name('admins.create');
        Route::get('admins/{admin}', fn() => view('app'))->name('admins.show');
        Route::get('admins/{admin}/edit', fn() => view('app'))->name('admins.edit');

        // API Routes - return JSON data
        Route::get('admins/api/list', [\App\Http\Controllers\Admin\AdminController::class , 'index'])->name('admins.api.index');
        Route::get('admins/api/create', [\App\Http\Controllers\Admin\AdminController::class , 'create'])->name('admins.api.create');
        Route::get('admins/api/{admin}', [\App\Http\Controllers\Admin\AdminController::class , 'show'])->name('admins.api.show');
        Route::get('admins/api/{admin}/edit', [\App\Http\Controllers\Admin\AdminController::class , 'edit'])->name('admins.api.edit');

        // CRUD Actions
        Route::post('admins', [\App\Http\Controllers\Admin\AdminController::class , 'store'])->name('admins.store');
        Route::put('admins/{admin}', [\App\Http\Controllers\Admin\AdminController::class , 'update'])->name('admins.update');
        Route::delete('admins/{admin}', [\App\Http\Controllers\Admin\AdminController::class , 'destroy'])->name('admins.destroy');
        Route::patch('/admins/{admin}/toggle', [\App\Http\Controllers\Admin\AdminController::class , 'toggleStatus'])->name('admins.toggle');

        // Admin API for real-time validation
        Route::post('/api/check-admin-email', [\App\Http\Controllers\Admin\AdminController::class , 'checkEmail'])->name('api.admins.check-email');
        Route::post('/api/check-admin-username', [\App\Http\Controllers\Admin\AdminController::class , 'checkUsername'])->name('api.admins.check-username');
        Route::post('/api/generate-username', [\App\Http\Controllers\Admin\AdminController::class , 'generateUsername'])->name('api.admins.generate-username');

        // ============ ROLE MANAGEMENT (SPA Compatible) ============
        // API Routes - return JSON data (MUST be before parameter routes!)
        Route::get('roles/api/list', [\App\Http\Controllers\Admin\RoleController::class , 'index'])->name('roles.api.index');
        Route::get('roles/api/create', [\App\Http\Controllers\Admin\RoleController::class , 'create'])->name('roles.api.create');
        Route::get('roles/api/{role}/edit', [\App\Http\Controllers\Admin\RoleController::class , 'edit'])->name('roles.api.edit');
        Route::get('roles/api/{role}', [\App\Http\Controllers\Admin\RoleController::class , 'show'])->name('roles.api.show');
        Route::get('/roles-admins/api/list', [\App\Http\Controllers\Admin\RoleController::class , 'admins'])->name('roles.api.admins');

        // CRUD Actions
        Route::post('roles', [\App\Http\Controllers\Admin\RoleController::class , 'store'])->name('roles.store');
        Route::put('roles/{role}', [\App\Http\Controllers\Admin\RoleController::class , 'update'])->name('roles.update');
        Route::delete('roles/{role}', [\App\Http\Controllers\Admin\RoleController::class , 'destroy'])->name('roles.destroy');
        Route::post('/roles-admins/{admin}', [\App\Http\Controllers\Admin\RoleController::class , 'assignRole'])->name('roles.assign');

        // View Routes - return app shell for Vue Router (AFTER API routes!)
        Route::get('roles', fn() => view('app'))->name('roles.index');
        Route::get('roles/create', fn() => view('app'))->name('roles.create');
        Route::get('roles-admins', fn() => view('app'))->name('roles.admins');
        Route::get('roles/{role}', fn() => view('app'))->name('roles.show');
        Route::get('roles/{role}/edit', fn() => view('app'))->name('roles.edit');

        // ============ ACTIVITY LOGS (SPA Compatible) ============
        // View Routes - return app shell for Vue Router
        Route::get('activity-logs', fn() => view('app'))->name('activity-logs.index');
        Route::get('activity-logs/{activityLog}', fn() => view('app'))->name('activity-logs.show');

        // API Routes - return JSON data
        Route::prefix('activity-logs')->name('activity-logs.')->group(function () {
            Route::get('/api/list', [\App\Http\Controllers\Admin\ActivityLogController::class , 'index'])->name('api.index');
            Route::get('/export', [\App\Http\Controllers\Admin\ActivityLogController::class , 'export'])->name('export');
            Route::get('/api/{activityLog}', [\App\Http\Controllers\Admin\ActivityLogController::class , 'show'])->name('api.show');
            Route::delete('/{activityLog}', [\App\Http\Controllers\Admin\ActivityLogController::class , 'destroy'])->name('destroy');
            Route::post('/clear', [\App\Http\Controllers\Admin\ActivityLogController::class , 'clear'])->name('clear');
        }
        );

        // ============ NOTIFICATIONS (SPA Compatible) ============
        Route::get('notifications', fn() => view('app'))->name('notifications.index');
        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/api/list', [\App\Http\Controllers\Admin\NotificationController::class , 'index'])->name('api.index');
            Route::get('/api', [\App\Http\Controllers\Admin\NotificationController::class , 'apiIndex'])->name('api');
            Route::post('/api/mark-all-read', [\App\Http\Controllers\Admin\NotificationController::class , 'markAllRead'])->name('mark-all-read');
            Route::post('/{id}/read', [\App\Http\Controllers\Admin\NotificationController::class , 'markAsRead'])->name('read');
            Route::delete('/{id}', [\App\Http\Controllers\Admin\NotificationController::class , 'destroy'])->name('destroy');
            Route::delete('/', [\App\Http\Controllers\Admin\NotificationController::class , 'clearAll'])->name('clear');
        }
        );

        // ============ DATABASE MANAGEMENT (PostgreSQL + Backblaze B2) ============
        Route::get('database', fn() => view('app'))->name('database.index');
        Route::prefix('database')->name('database.')->group(function () {
            Route::get('/api/list', [\App\Http\Controllers\Admin\DatabaseController::class , 'index'])->name('api.index');
            Route::post('/backup', [\App\Http\Controllers\Admin\DatabaseController::class , 'backupCreate'])->name('backup.create');
            Route::get('/backup/{filename}/download', [\App\Http\Controllers\Admin\DatabaseController::class , 'backupDownload'])->name('backup.download');
            Route::delete('/backup/{filename}', [\App\Http\Controllers\Admin\DatabaseController::class , 'backupDestroy'])->name('backup.destroy');
            Route::post('/restore', [\App\Http\Controllers\Admin\DatabaseController::class , 'restoreStore'])->name('restore.store');
            Route::post('/restore/{filename}', [\App\Http\Controllers\Admin\DatabaseController::class , 'restoreFromBackup'])->name('restore.backup');

            // Backup retention settings (manual backup only)
            Route::get('/settings', [\App\Http\Controllers\Admin\DatabaseController::class , 'getSettings'])->name('settings.get');
            Route::post('/settings', [\App\Http\Controllers\Admin\DatabaseController::class , 'updateSettings'])->name('settings.update');

            // API for auto-refresh
            Route::get('/api/backups', [\App\Http\Controllers\Admin\DatabaseController::class , 'getBackupsList'])->name('api.backups');
        }
        );

        // Bulk Actions
        Route::prefix('bulk')->name('bulk.')->group(function () {
            Route::post('/delete', [\App\Http\Controllers\Admin\BulkActionController::class , 'delete'])->name('delete');
            Route::post('/update-status', [\App\Http\Controllers\Admin\BulkActionController::class , 'updateStatus'])->name('update-status');
            Route::get('/export', [\App\Http\Controllers\Admin\BulkActionController::class , 'export'])->name('export');
        }
        );

        // Export Data
        Route::prefix('export')->name('export.')->group(function () {
            Route::get('/bookings', [\App\Http\Controllers\Admin\ExportController::class , 'bookings'])->name('bookings');
            Route::get('/users', [\App\Http\Controllers\Admin\ExportController::class , 'users'])->name('users');
            Route::get('/revenue', [\App\Http\Controllers\Admin\ExportController::class , 'revenue'])->name('revenue');
        }
        );

    });
