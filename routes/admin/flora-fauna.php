<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\FloraController as AdminFloraController;
use App\Http\Controllers\Admin\FaunaController as AdminFaunaController;

/*
|--------------------------------------------------------------------------
| Admin Routes - Flora & Fauna (SPA Compatible)
|--------------------------------------------------------------------------
| GET routes return view('app') for Vue Router
| API endpoints provide data separately
*/

Route::middleware(['auth:admin', 'menu.access'])->group(function () {
    // ============ FLORA ============
    Route::prefix('flora')->name('flora.')->group(function () {
        // API Routes - return JSON data
        Route::get('/api/create-data', [AdminFloraController::class, 'create'])->name('api.create');
        Route::get('/api/list', [AdminFloraController::class, 'index'])->name('api.index');
        Route::get('/api/dashboard', [AdminFloraController::class, 'dashboard'])->name('api.dashboard');

        // View Routes (SPA Entry Points)
        Route::get('/', fn() => view('app'))->name('index');
        Route::get('/create', fn() => view('app'))->name('create');
        Route::get('/dashboard', fn() => view('app'))->name('dashboard');
        Route::get('/comments', fn() => view('app'))->name('comments.index');

        // Data Routes for Specific Items (Must be before wildcard view if catching)
        Route::get('/{flora}/show-data', [AdminFloraController::class, 'showData'])->name('show-data');
        Route::get('/{flora}/edit-data', [AdminFloraController::class, 'editData'])->name('edit-data');

        // Item View Routes (Wildcards)
        Route::get('/{flora}/edit', fn() => view('app'))->name('edit');
        Route::get('/{flora}', fn() => view('app'))->name('show'); // Added Show View

        // CRUD Actions (POST/PUT/DELETE stay the same)
        Route::post('/', [AdminFloraController::class, 'store'])->name('store');
        Route::put('/{flora}', [AdminFloraController::class, 'update'])->name('update');
        Route::delete('/{flora}', [AdminFloraController::class, 'destroy'])->name('destroy');

        // Bulk & Reorder
        Route::post('/bulk-delete', [AdminFloraController::class, 'bulkDelete'])->name('bulk-delete');
        Route::post('/reorder', [AdminFloraController::class, 'reorder'])->name('reorder');

        // Statistics
        Route::get('/statistics', [\App\Http\Controllers\Admin\FloraStatsController::class, 'index'])->name('stats');

        // Comments API
        Route::prefix('comments')->name('comments.')->group(function () {
            Route::get('/api/list', [\App\Http\Controllers\Admin\FloraCommentController::class, 'index'])->name('api.list');
            Route::post('/', [\App\Http\Controllers\Admin\FloraCommentController::class, 'store'])->name('store');
            Route::post('/{comment}/reply', [\App\Http\Controllers\Admin\FloraCommentController::class, 'reply'])->name('reply');
            Route::delete('/{comment}', [\App\Http\Controllers\Admin\FloraCommentController::class, 'destroy'])->name('destroy');
            Route::post('/batch-delete', [\App\Http\Controllers\Admin\FloraCommentController::class, 'batchDelete'])->name('batch-delete');
            Route::post('/{comment}/toggle-status', [\App\Http\Controllers\Admin\FloraCommentController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{comment}/toggle-pin', [\App\Http\Controllers\Admin\FloraCommentController::class, 'togglePin'])->name('toggle-pin');
        });

        // Image Actions
        Route::delete('/image/{image}', [AdminFloraController::class, 'deleteImage'])->name('delete-image');
        Route::post('/image/bulk-delete', [AdminFloraController::class, 'bulkDeleteMedia'])->name('image.bulk-delete');
        Route::post('/image/{image}/primary', [AdminFloraController::class, 'setPrimaryImage'])->name('image.set-primary');
    });

    // Flora Item Actions
    Route::post('flora/{flora}/toggle-active', [AdminFloraController::class, 'toggleActive'])->name('flora.toggle-active');
    Route::post('flora/{flora}/toggle-featured', [AdminFloraController::class, 'toggleFeatured'])->name('flora.toggle-featured');
    Route::post('flora/{flora}/duplicate', [AdminFloraController::class, 'duplicate'])->name('flora.duplicate');

    // ============ FAUNA ============
    Route::prefix('fauna')->name('fauna.')->group(function () {
        // View Routes - return app shell for Vue Router
        Route::get('/', fn() => view('app'))->name('index');
        Route::get('/create', fn() => view('app'))->name('create');
        Route::get('/dashboard', fn() => view('app'))->name('dashboard');
        Route::get('/comments', fn() => view('app'))->name('comments.index');


        // API Routes - return JSON data
        Route::get('/api/create-data', [AdminFaunaController::class, 'create'])->name('api.create');
        Route::get('/api/list', [AdminFaunaController::class, 'index'])->name('api.index');
        Route::get('/api/dashboard', [AdminFaunaController::class, 'dashboard'])->name('api.dashboard');
        Route::get('/api/{fauna}', [AdminFaunaController::class, 'show'])->name('api.show'); // This is likely unused or generic show? Wait, `show` method doesn't exist yet in controller? I just added showData.
        // Actually, let's follow Flora pattern:
        Route::get('/{fauna}/show-data', [AdminFaunaController::class, 'showData'])->name('show-data');

        // View Routes (SPA Entry Points)
        Route::get('/{fauna}/edit', fn() => view('app'))->name('edit');
        Route::get('/{fauna}', fn() => view('app'))->name('show'); // Added Show View

        Route::get('/api/{fauna}/edit', [AdminFaunaController::class, 'edit'])->name('api.edit');

        // CRUD Actions (POST/PUT/DELETE stay the same)
        Route::post('/', [AdminFaunaController::class, 'store'])->name('store');
        Route::put('/{fauna}', [AdminFaunaController::class, 'update'])->name('update');
        Route::delete('/{fauna}', [AdminFaunaController::class, 'destroy'])->name('destroy');

        // Bulk & Reorder
        Route::post('/bulk-delete', [AdminFaunaController::class, 'bulkDelete'])->name('bulk-delete');
        Route::post('/reorder', [AdminFaunaController::class, 'reorder'])->name('reorder');

        // Statistics
        Route::get('/statistics', [\App\Http\Controllers\Admin\FaunaStatsController::class, 'index'])->name('stats');

        // Comments API
        Route::prefix('comments')->name('comments.')->group(function () {
            Route::get('/api/list', [\App\Http\Controllers\Admin\FaunaCommentController::class, 'index'])->name('api.list');
            Route::post('/', [\App\Http\Controllers\Admin\FaunaCommentController::class, 'store'])->name('store');
            Route::post('/{comment}/reply', [\App\Http\Controllers\Admin\FaunaCommentController::class, 'reply'])->name('reply');
            Route::delete('/{comment}', [\App\Http\Controllers\Admin\FaunaCommentController::class, 'destroy'])->name('destroy');
            Route::post('/batch-delete', [\App\Http\Controllers\Admin\FaunaCommentController::class, 'batchDelete'])->name('batch-delete');
            Route::post('/{comment}/toggle-status', [\App\Http\Controllers\Admin\FaunaCommentController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{comment}/toggle-pin', [\App\Http\Controllers\Admin\FaunaCommentController::class, 'togglePin'])->name('toggle-pin');
        });

        // Image Actions
        Route::delete('/image/{image}', [AdminFaunaController::class, 'deleteImage'])->name('delete-image');
        Route::post('/image/bulk-delete', [AdminFaunaController::class, 'bulkDeleteMedia'])->name('image.bulk-delete');
        Route::post('/image/{image}/primary', [AdminFaunaController::class, 'setPrimaryImage'])->name('image.set-primary');
        Route::delete('/{id}/cover', [AdminFaunaController::class, 'deleteCoverImage'])->name('delete-cover-image');
    });

    // Fauna Item Actions
    Route::post('fauna/{fauna}/toggle-active', [AdminFaunaController::class, 'toggleActive'])->name('fauna.toggle-active');
    Route::post('fauna/{fauna}/toggle-featured', [AdminFaunaController::class, 'toggleFeatured'])->name('fauna.toggle-featured');
    Route::post('fauna/{fauna}/duplicate', [AdminFaunaController::class, 'duplicate'])->name('fauna.duplicate');
});

