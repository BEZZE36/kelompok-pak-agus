<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;

/*
|--------------------------------------------------------------------------
| Admin Routes - Gallery & Media (SPA Compatible)
|--------------------------------------------------------------------------
| GET routes return view('app') for Vue Router
| API endpoints provide data separately
*/

Route::middleware(['auth:admin', 'menu.access'])->group(function () {
    // Gallery View Routes - return app shell for Vue Router
    Route::get('/gallery', fn() => view('app'))->name('gallery.index');
    Route::get('/gallery/create', fn() => view('app'))->name('gallery.create');
    Route::get('/gallery/dashboard', fn() => view('app'))->name('gallery.dashboard');
    Route::get('/gallery/comments', fn() => view('app'))->name('gallery.comments.index');
    Route::get('/gallery/{gallery}/edit', fn() => view('app'))->name('gallery.edit');
    Route::get('/gallery/{gallery}', fn() => view('app'))->name('gallery.show');

    // Gallery API Routes - return JSON data
    Route::get('/gallery/api/list', [AdminGalleryController::class, 'index'])->name('gallery.api.index');
    Route::get('/gallery/{gallery}/show-data', [AdminGalleryController::class, 'showData'])->name('gallery.show-data');
    Route::get('/gallery/api/dashboard', [AdminGalleryController::class, 'dashboard'])->name('gallery.api.dashboard');
    Route::get('/gallery/api/{gallery}', [AdminGalleryController::class, 'show'])->name('gallery.api.show');
    Route::get('/gallery/api/{gallery}/edit', [AdminGalleryController::class, 'edit'])->name('gallery.api.edit');

    // Gallery CRUD Actions (POST/PUT/DELETE stay the same)
    Route::post('/gallery', [AdminGalleryController::class, 'store'])->name('gallery.store');
    Route::put('/gallery/{gallery}', [AdminGalleryController::class, 'update'])->name('gallery.update');
    Route::delete('/gallery/{gallery}', [AdminGalleryController::class, 'destroy'])->name('gallery.destroy');

    // Media Actions
    Route::delete('/gallery-media/{media}', [AdminGalleryController::class, 'destroyMedia'])->name('gallery.destroy-media');
    Route::post('/gallery-media/bulk-delete', [AdminGalleryController::class, 'bulkDeleteMedia'])->name('gallery.media.bulk-delete');
    Route::post('/gallery-media/{media}/crop', [AdminGalleryController::class, 'cropMedia'])->name('gallery.crop-media');

    // Bulk & Reorder
    Route::post('/gallery/bulk-delete', [AdminGalleryController::class, 'bulkDelete'])->name('gallery.bulk-delete');
    Route::post('/gallery/reorder', [AdminGalleryController::class, 'reorder'])->name('gallery.reorder');

    // Statistics & Export
    Route::get('/gallery/statistics', [\App\Http\Controllers\Admin\GalleryStatsController::class, 'index'])->name('gallery.stats');
    Route::get('/gallery/export/{format}', [\App\Http\Controllers\Admin\GalleryStatsController::class, 'export'])->name('gallery.export');

    // Gallery Item Actions
    Route::post('/gallery/{gallery}/toggle-active', [AdminGalleryController::class, 'toggleActive'])->name('gallery.toggle-active');
    Route::post('/gallery/{gallery}/toggle-featured', [AdminGalleryController::class, 'toggleFeatured'])->name('gallery.toggle-featured');
    Route::post('/gallery/{gallery}/duplicate', [AdminGalleryController::class, 'duplicate'])->name('gallery.duplicate');
    Route::get('/gallery/{gallery}/preview', [AdminGalleryController::class, 'preview'])->name('gallery.preview');

    // Comments API
    Route::prefix('gallery/comments')->name('gallery.comments.')->group(function () {
        Route::get('/api/list', [\App\Http\Controllers\Admin\GalleryCommentController::class, 'index'])->name('api.list');
        Route::post('/', [\App\Http\Controllers\Admin\GalleryCommentController::class, 'store'])->name('store');
        Route::post('/{comment}/reply', [\App\Http\Controllers\Admin\GalleryCommentController::class, 'reply'])->name('reply');
        Route::delete('/{comment}', [\App\Http\Controllers\Admin\GalleryCommentController::class, 'destroy'])->name('destroy');
        Route::post('/batch-delete', [\App\Http\Controllers\Admin\GalleryCommentController::class, 'batchDelete'])->name('batch-delete');
        Route::post('/{comment}/toggle-status', [\App\Http\Controllers\Admin\GalleryCommentController::class, 'toggleStatus'])->name('toggle-status');
        Route::post('/{comment}/toggle-pin', [\App\Http\Controllers\Admin\GalleryCommentController::class, 'togglePin'])->name('toggle-pin');
    });

    // Gallery Categories
    Route::get('/gallery-categories', fn() => view('app'))->name('gallery-categories.index');
    Route::get('/gallery-categories/api/list', [\App\Http\Controllers\Admin\GalleryCategoryController::class, 'index'])->name('gallery-categories.api.index');
    Route::post('/gallery-categories', [\App\Http\Controllers\Admin\GalleryCategoryController::class, 'store'])->name('gallery-categories.store');
    Route::put('/gallery-categories/{gallery_category}', [\App\Http\Controllers\Admin\GalleryCategoryController::class, 'update'])->name('gallery-categories.update');
    Route::delete('/gallery-categories/{gallery_category}', [\App\Http\Controllers\Admin\GalleryCategoryController::class, 'destroy'])->name('gallery-categories.destroy');

    // Banners
    Route::get('/banners', fn() => view('app'))->name('banners.index');
    Route::get('/banners/api/list', [\App\Http\Controllers\Admin\BannerController::class, 'index'])->name('banners.api.index');
    Route::post('/banners', [\App\Http\Controllers\Admin\BannerController::class, 'store'])->name('banners.store');
    Route::put('/banners/{banner}', [\App\Http\Controllers\Admin\BannerController::class, 'update'])->name('banners.update');
    Route::delete('/banners/{banner}', [\App\Http\Controllers\Admin\BannerController::class, 'destroy'])->name('banners.destroy');
    Route::post('/banners/reorder', [\App\Http\Controllers\Admin\BannerController::class, 'reorder'])->name('banners.reorder');

    // TinyMCE Image Upload
    Route::post('/upload-image', function (\Illuminate\Http\Request $request) {
        $request->validate(['file' => 'required|image|mimes:jpeg,png,jpg,gif,webp|max:5120']);

        $file = $request->file('file');
        $bytes = app(\App\Services\Image\ImageOptimizationService::class)->optimize($file);
        $hash = \App\Services\Image\ImageService::generateHash(base64_encode($bytes));

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'image/jpeg';
        $extension = match ($mime) {
            'image/webp' => 'webp',
            'image/png' => 'png',
            'image/gif' => 'gif',
            default => 'jpg',
        };

        $mediaStorage = app(\App\Services\Storage\MediaStorageService::class);
        $path = $mediaStorage->put("uploads/{$hash}.{$extension}", $bytes);

        \App\Models\Upload::updateOrCreate(
            ['hash' => $hash],
            [
                'filename' => $file->getClientOriginalName(),
                'image_path' => $path,
                'image_mime' => $mime,
                'size' => strlen($bytes),
            ]
        );

        return response()->json(['location' => $mediaStorage->url($path)]);
    })->name('upload.image');
});

