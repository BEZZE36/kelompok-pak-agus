<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Common\HomeApiController;
use App\Http\Controllers\Destination\DestinationController;
use App\Http\Controllers\Flora\FloraController;
use App\Http\Controllers\Fauna\FaunaController;
use App\Http\Controllers\Gallery\GalleryController;
use App\Http\Controllers\Content\NewsController;
use App\Http\Controllers\Content\ArticleController;
use App\Http\Controllers\External\EventController;
use App\Http\Controllers\Content\ExploreController;
use App\Http\Controllers\Common\PageController;
use App\Http\Controllers\Common\FeedbackController;
use App\Http\Controllers\Common\SearchController;
use App\Http\Controllers\Destination\DestinationInteractionController;
use App\Http\Controllers\Gallery\GalleryInteractionController;
use App\Models\Setting;
use App\Models\Destination;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| Stateless Public API Routes
|--------------------------------------------------------------------------
| High-performance read-only endpoints. Executed without session database locks.
*/

// Home Page API
Route::get('/home', [HomeApiController::class, 'index'])->name('home');

// Site Info
Route::get('/site-info', [HomeApiController::class, 'siteInfo'])->name('site-info');

// Destinations API
Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');
Route::get('/destinations/{slug}', [DestinationController::class, 'show'])->name('destinations.show');
Route::get('/destinations/compare', function (Request $request) {
    $ids = explode(',', $request->get('ids', ''));
    $destinations = Destination::whereIn('id', $ids)
        ->active()
        ->with(['primaryImage', 'category', 'prices'])
        ->get()
        ->map(function ($d) {
            return [
                'id' => $d->id,
                'name' => $d->name,
                'slug' => $d->slug,
                'city' => $d->city,
                'image' => $d->primary_image_url,
                'rating' => number_format($d->rating ?? 4.8, 1),
                'price' => $d->formatted_adult_price ?? 'Gratis',
                'category' => $d->category?->name ?? 'Alam',
            ];
        });
    return response()->json(['destinations' => $destinations]);
})->name('destinations.compare');

// Destination Comments (public read)
Route::get('/destinations/{destination}/comments', [DestinationInteractionController::class, 'getComments'])
    ->name('destinations.comments');

// Flora & Fauna
Route::get('/flora', [FloraController::class, 'index'])->name('flora.list');
Route::get('/flora/{flora:slug}', [FloraController::class, 'show'])->name('flora.detail');
Route::get('/fauna', [FaunaController::class, 'index'])->name('fauna.list');
Route::get('/fauna/{fauna:slug}', [FaunaController::class, 'show'])->name('fauna.detail');

// Gallery
Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery.list');
Route::get('/gallery/{gallery:slug}', [GalleryController::class, 'show'])->name('gallery.detail');
Route::get('/gallery/{gallery}/comments', [GalleryInteractionController::class, 'getComments'])
    ->name('gallery.comments.get');

// News & Articles
Route::get('/news', [NewsController::class, 'index'])->name('news.list');
Route::get('/news/{news:slug}', [NewsController::class, 'show'])->name('news.detail');
Route::get('/blog', [ArticleController::class, 'index'])->name('blog.list');
Route::get('/blog/{article:slug}', [ArticleController::class, 'show'])->name('blog.detail');

// Events
Route::get('/events', [EventController::class, 'index'])->name('events.list');
Route::get('/events/{slug}', [EventController::class, 'show'])->name('events.detail');

// Explore Map
Route::get('/explore/map', [ExploreController::class, 'index'])->name('explore.map.data');

// Static / Informational Pages
Route::get('/privacy', function () {
    $content = Setting::getSetting('privacy_policy', '');
    return response()->json(['content' => $content]);
})->name('privacy.data');

Route::get('/terms', function () {
    $content = Setting::getSetting('terms_conditions', '');
    return response()->json(['content' => $content]);
})->name('terms.data');

Route::get('/contact', [PageController::class, 'contact'])->name('contact.data');
Route::get('/faq', [PageController::class, 'faq'])->name('faq.data');

// Testimonials
Route::get('/testimonials', [FeedbackController::class, 'index'])->name('testimonials.data');
Route::get('/testimonials/create', [FeedbackController::class, 'create'])->name('testimonials.create.data');

// Public Search Query
Route::get('/search', [SearchController::class, 'search'])->name('search');
