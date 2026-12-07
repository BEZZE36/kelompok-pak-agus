<?php

use Illuminate\Support\Facades\Route;

/* |-------------------------------------------------------------------------- | Content Routes (Public) - SPA Mode |-------------------------------------------------------------------------- | All GET routes for pages return the SPA shell (view('app')). | Vue Router handles client-side routing. | Data is fetched via API endpoints in api-web.php. */

// Destinations - SPA shell for Vue Router
Route::get('/destinations', fn() => view('app'))->name('destinations.index');
Route::get('/destinations/{slug}', fn() => view('app'))->name('destinations.show');
// POST/API routes remain for form submissions and data fetching
Route::post('/destinations/{slug}/review', [App\Http\Controllers\Destination\DestinationController::class , 'storeReview'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('destinations.review');
Route::post('/destinations/{destination}/comments', [App\Http\Controllers\Destination\DestinationInteractionController::class , 'storeComment'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('destinations.comments.store');
Route::get('/destinations/{destination}/comments', [App\Http\Controllers\Destination\DestinationInteractionController::class , 'getComments'])
    ->name('destinations.comments.index');
Route::post('/destinations/comments/{comment}/toggle-like', [App\Http\Controllers\Destination\DestinationInteractionController::class , 'toggleLike'])
    ->middleware('auth')
    ->name('destinations.comments.toggle-like');
Route::post('/destinations/comments/{comment}/toggle-dislike', [App\Http\Controllers\Destination\DestinationInteractionController::class , 'toggleDislike'])
    ->middleware('auth')
    ->name('destinations.comments.toggle-dislike');

// Events - SPA shell for Vue Router
Route::get('/events', fn() => view('app'))->name('events.index');
Route::get('/events/{slug}', fn() => view('app'))->name('events.show');

// Explore Map - SPA shell
Route::get('/explore/map', fn() => view('app'))->name('explore.map');

// Flora - Comment routes
Route::post('/flora/{flora}/comments', [App\Http\Controllers\Flora\FloraInteractionController::class , 'storeComment'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('flora.comments.store');
Route::get('/flora/{flora}/comments', [App\Http\Controllers\Flora\FloraInteractionController::class , 'getComments'])
    ->name('flora.comments.index');
Route::post('/flora/comments/{comment}/toggle-like', [App\Http\Controllers\Flora\FloraInteractionController::class , 'toggleLike'])
    ->middleware('auth')
    ->name('flora.comments.toggle-like');
Route::post('/flora/comments/{comment}/toggle-dislike', [App\Http\Controllers\Flora\FloraInteractionController::class , 'toggleDislike'])
    ->middleware('auth')
    ->name('flora.comments.toggle-dislike');

// Fauna - Comment routes
Route::post('/fauna/{fauna}/comments', [App\Http\Controllers\Fauna\FaunaInteractionController::class , 'storeComment'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('fauna.comments.store');
Route::get('/fauna/{fauna}/comments', [App\Http\Controllers\Fauna\FaunaInteractionController::class , 'getComments'])
    ->name('fauna.comments.index');
Route::post('/fauna/comments/{comment}/toggle-like', [App\Http\Controllers\Fauna\FaunaInteractionController::class , 'toggleLike'])
    ->middleware('auth')
    ->name('fauna.comments.toggle-like');
Route::post('/fauna/comments/{comment}/toggle-dislike', [App\Http\Controllers\Fauna\FaunaInteractionController::class , 'toggleDislike'])
    ->middleware('auth')
    ->name('fauna.comments.toggle-dislike');

// Gallery - SPA shell for Vue Router
Route::get('/gallery', fn() => view('app'))->name('gallery.index');
Route::get('/gallery/{slug}', fn(string $slug) => redirect('/gallery?item=' . rawurlencode($slug)))
    ->name('gallery.show')
    ->where('slug', '[a-z0-9\-]+');
Route::post('/gallery/{id}/track-view', [App\Http\Controllers\Gallery\GalleryController::class , 'trackView'])
    ->name('gallery.track-view')
    ->where('id', '[0-9]+');
// Gallery comment routes
Route::post('/gallery/{gallery}/comments', [App\Http\Controllers\Gallery\GalleryInteractionController::class , 'storeComment'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('gallery.comments.store');
Route::get('/gallery/{gallery}/comments', [App\Http\Controllers\Gallery\GalleryInteractionController::class , 'getComments'])
    ->name('gallery.comments.index');
Route::post('/gallery/comments/{comment}/toggle-like', [App\Http\Controllers\Gallery\GalleryInteractionController::class , 'toggleLike'])
    ->middleware('auth')
    ->name('gallery.comments.toggle-like');
Route::post('/gallery/comments/{comment}/toggle-dislike', [App\Http\Controllers\Gallery\GalleryInteractionController::class , 'toggleDislike'])
    ->middleware('auth')
    ->name('gallery.comments.toggle-dislike');

// Blog & Articles - SPA shell for Vue Router
Route::get('/blog', fn() => view('app'))->name('blog');
Route::get('/blog/{slug}', fn() => view('app'))->name('blog.show');
// Blog comment routes
Route::post('/blog/{article}/comments', [App\Http\Controllers\Content\ArticleCommentController::class , 'store'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('blog.comments.store');
Route::get('/blog/{article}/comments', [App\Http\Controllers\Content\ArticleCommentController::class , 'index'])
    ->name('blog.comments.index');

// News - SPA shell for Vue Router
Route::get('/news', fn() => view('app'))->name('news');
Route::get('/news/{slug}', fn() => view('app'))->name('news.show');
// News comment routes
Route::post('/news/{article}/comments', [App\Http\Controllers\Content\ArticleCommentController::class , 'store'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('news.comments.store');
Route::get('/news/{article}/comments', [App\Http\Controllers\Content\ArticleCommentController::class , 'index'])
    ->name('news.comments.index');

// Article Interactions (Public) - Keep as-is for API/actions
Route::post('/articles/{article}/track-view', [App\Http\Controllers\Content\ArticleViewController::class , 'track'])->name('articles.track-view');
Route::post('/articles/views/{view}/time-spent', [App\Http\Controllers\Content\ArticleViewController::class , 'trackTimeSpent'])->name('articles.track-time');
Route::post('/articles/{article}/toggle-like', [App\Http\Controllers\Content\ArticleInteractionController::class , 'toggleLike'])->name('articles.toggle-like');
Route::post('/articles/{article}/toggle-favorite', [App\Http\Controllers\Content\ArticleInteractionController::class , 'toggleFavorite'])->name('articles.toggle-favorite');
Route::get('/articles/{article}/interaction-status', [App\Http\Controllers\Content\ArticleInteractionController::class , 'status'])->name('articles.interaction-status');
Route::post('/articles/{article}/comments', [App\Http\Controllers\Content\ArticleCommentController::class , 'store'])->middleware('auth')->name('articles.comments.store');
Route::get('/my-favorites', [App\Http\Controllers\Content\ArticleInteractionController::class , 'favorites'])->middleware('auth')->name('articles.my-favorites');
Route::get('/my-likes', [App\Http\Controllers\Content\ArticleInteractionController::class , 'likes'])->middleware('auth')->name('articles.my-likes');

// Contact & FAQ - SPA shell for Vue Router
Route::get('/contact', fn() => view('app'))->name('contact');
Route::post('/contact', [App\Http\Controllers\Common\PageController::class , 'contactSubmit'])->name('contact.submit')->middleware('throttle:5,1');
Route::get('/faq', fn() => view('app'))->name('faq');

// Testimonials - SPA shell for Vue Router
Route::get('/testimonials', fn() => view('app'))->name('testimonials');
Route::get('/testimonials/create', fn() => view('app'))->name('testimonials.create');
Route::post('/testimonials', [App\Http\Controllers\Common\FeedbackController::class , 'store'])->name('testimonials.store')->middleware('throttle:5,1');
