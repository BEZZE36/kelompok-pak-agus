<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DestinationController as AdminDestinationController;
use App\Models\Destination;

/*
|--------------------------------------------------------------------------
| Admin Routes - Destinations (SPA Compatible)
|--------------------------------------------------------------------------
| GET routes return view('app') for Vue Router
| API endpoints provide data separately
| NOTE: The Destination model uses 'slug' as route key globally,
|       but admin routes use numeric IDs, so we bind explicitly below.
*/

Route::middleware(['auth:admin', 'menu.access'])->group(function () {
    // Explicit binding: admin routes use numeric ID, not slug
    Route::bind('destination', function ($value, $route) {
        // Only for admin routes, find by ID
        if (str_starts_with($route->uri(), 'admin/')) {
            return Destination::withTrashed()->findOrFail($value);
        }
        // Fallback to slug for non-admin routes
        return Destination::where('slug', $value)->firstOrFail();
    });
    // ============ DESTINATIONS (SPA Compatible) ============
    // Static View Routes - return app shell for Vue Router
    Route::get('destinations', fn() => view('app'))->name('destinations.index');
    Route::get('destinations/create', fn() => view('app'))->name('destinations.create');
    Route::get('destinations/dashboard', fn() => view('app'))->name('destinations.dashboard');
    Route::get('destinations/comments', fn() => view('app'))->name('destinations.comments.index');

    // API Routes - return JSON data (MUST be before wildcard routes!)
    Route::get('destinations/api/list', [AdminDestinationController::class, 'index'])->name('destinations.api.index');
    Route::get('destinations/api/dashboard', [AdminDestinationController::class, 'dashboard'])->name('destinations.api.dashboard');
    Route::get('destinations/api/create', [AdminDestinationController::class, 'create'])->name('destinations.api.create');
    Route::get('destinations/api/{destination}', [AdminDestinationController::class, 'show'])->name('destinations.api.show');
    Route::get('destinations/api/{destination}/edit', [AdminDestinationController::class, 'edit'])->name('destinations.api.edit');
    Route::get('destinations/{destination}/show-data', [AdminDestinationController::class, 'showData'])->name('destinations.show-data');
    Route::get('destinations/{destination}/edit-data', [AdminDestinationController::class, 'editData'])->name('destinations.edit-data');

    // Wildcard View Routes - MUST be LAST (catch-all for Vue Router)
    Route::get('destinations/{destination}', fn() => view('app'))->name('destinations.show');
    Route::get('destinations/{destination}/edit', fn() => view('app'))->name('destinations.edit');

    // CRUD Actions (POST/PUT/DELETE stay the same)
    Route::post('destinations', [AdminDestinationController::class, 'store'])->name('destinations.store');
    Route::put('destinations/{destination}', [AdminDestinationController::class, 'update'])->name('destinations.update');
    Route::delete('destinations/{destination}', [AdminDestinationController::class, 'destroy'])->name('destinations.destroy');

    // Statistics & Export
    Route::get('destinations/statistics', [\App\Http\Controllers\Admin\DestinationStatsController::class, 'index'])->name('destinations.stats');
    Route::get('destinations/export/{format}', [\App\Http\Controllers\Admin\DestinationStatsController::class, 'export'])->name('destinations.export');

    // Bulk & Reorder
    Route::post('destinations/bulk-delete', [AdminDestinationController::class, 'bulkDelete'])->name('destinations.bulk-delete');
    Route::post('destinations/reorder', [AdminDestinationController::class, 'reorder'])->name('destinations.reorder');

    // Comments API
    Route::prefix('destinations/comments')->name('destinations.comments.')->group(function () {
        Route::get('/api/list', [\App\Http\Controllers\Admin\DestinationCommentController::class, 'index'])->name('api.list');
        Route::post('/', [\App\Http\Controllers\Admin\DestinationCommentController::class, 'store'])->name('store');
        Route::post('/batch-delete', [\App\Http\Controllers\Admin\DestinationCommentController::class, 'batchDelete'])->name('batch-delete');
        Route::post('/{comment}/reply', [\App\Http\Controllers\Admin\DestinationCommentController::class, 'reply'])->name('reply');
        Route::delete('/{comment}', [\App\Http\Controllers\Admin\DestinationCommentController::class, 'destroy'])->name('destroy');
        Route::post('/{comment}/toggle-status', [\App\Http\Controllers\Admin\DestinationCommentController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('/{comment}/toggle-pin', [\App\Http\Controllers\Admin\DestinationCommentController::class, 'togglePin'])->name('toggle-pin');
    });

    // Destination Categories
    Route::resource('destination-categories', \App\Http\Controllers\Admin\DestinationCategoryController::class)->except(['show', 'create', 'edit']);

    // Additional Actions
    Route::delete('/destinations/image/{image}', [AdminDestinationController::class, 'deleteImage'])->name('destinations.delete-image');
    Route::post('/destinations/image/{image}/primary', [AdminDestinationController::class, 'setPrimaryImage'])->name('destinations.set-primary-image');
    Route::post('destinations/{destination}/toggle-active', [AdminDestinationController::class, 'toggleActive'])->name('destinations.toggle-active');
    Route::post('destinations/{destination}/toggle-featured', [AdminDestinationController::class, 'toggleFeatured'])->name('destinations.toggle-featured');
    Route::post('destinations/{destination}/duplicate', [AdminDestinationController::class, 'duplicate'])->name('destinations.duplicate');
});
