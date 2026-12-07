<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AnnouncementController as AdminAnnouncementController;
use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Http\Controllers\Admin\NewsletterController as AdminNewsletterController;

/* |-------------------------------------------------------------------------- | Admin Routes - Content Management |-------------------------------------------------------------------------- | Articles, News, Announcements, Feedback, Site Info, Newsletter */

Route::middleware(['auth:admin', 'menu.access'])->group(function () {
    // ============ NEWSLETTER SUBSCRIBERS (SPA Compatible) ============
    // View Routes - return app shell for Vue Router
    Route::get('newsletter', fn() => view('app'))->name('newsletter.index');
    Route::get('newsletter/campaigns', fn() => view('app'))->name('newsletter.campaigns.index');
    Route::get('newsletter/campaigns/create', fn() => view('app'))->name('newsletter.campaigns.create');
    Route::get('newsletter/campaigns/{campaign}/edit', fn() => view('app'))->name('newsletter.campaigns.edit');

    // API Routes - return JSON data
    Route::prefix('newsletter')->name('newsletter.')->group(function () {
            Route::get('/api/list', [AdminNewsletterController::class , 'index'])->name('api.index');
            Route::patch('/{subscriber}/toggle', [AdminNewsletterController::class , 'toggleStatus'])->name('toggle');
            Route::delete('/{subscriber}', [AdminNewsletterController::class , 'destroy'])->name('destroy');
            Route::post('/bulk-delete', [AdminNewsletterController::class , 'bulkDelete'])->name('bulk-delete');
            Route::get('/export', [AdminNewsletterController::class , 'export'])->name('export');

            // Campaigns API
            Route::prefix('campaigns')->name('campaigns.')->group(function () {
                    Route::get('/api/list', [AdminNewsletterController::class , 'campaigns'])->name('api.index');
                    Route::get('/api/create', [AdminNewsletterController::class , 'createCampaign'])->name('api.create');
                    Route::get('/api/{campaign}/edit', [AdminNewsletterController::class , 'editCampaign'])->name('api.edit');
                    Route::post('/', [AdminNewsletterController::class , 'storeCampaign'])->name('store');
                    Route::put('/{campaign}', [AdminNewsletterController::class , 'updateCampaign'])->name('update');
                    Route::delete('/{campaign}', [AdminNewsletterController::class , 'destroyCampaign'])->name('destroy');
                    Route::get('/{campaign}/preview', [AdminNewsletterController::class , 'previewCampaign'])->name('preview');
                    Route::post('/{campaign}/send', [AdminNewsletterController::class , 'sendCampaign'])->name('send');
                    Route::post('/{campaign}/test-email', [AdminNewsletterController::class , 'sendTestEmail'])->name('test-email');
                    Route::post('/{campaign}/cancel', [AdminNewsletterController::class , 'cancelCampaign'])->name('cancel');
                }
                );
            }
            );


            // ============ ANNOUNCEMENTS (SPA Compatible) ============
            // View Routes - return app shell for Vue Router
            Route::get('announcements', fn() => view('app'))->name('announcements.index');
            Route::get('announcements/create', fn() => view('app'))->name('announcements.create');
            Route::get('announcements/statistics', fn() => view('app'))->name('announcements.statistics.view');
            Route::get('announcements/{announcement}', fn() => view('app'))->name('announcements.show');
            Route::get('announcements/{announcement}/edit', fn() => view('app'))->name('announcements.edit');

            // API Routes - return JSON data
            Route::prefix('announcements')->name('announcements.')->group(function () {
            Route::get('/api/list', [AdminAnnouncementController::class , 'index'])->name('api.index');
            Route::get('/api/create', [AdminAnnouncementController::class , 'create'])->name('api.create');
            Route::get('/api/{announcement}', [AdminAnnouncementController::class , 'show'])->name('api.show');
            Route::get('/api/{announcement}/edit', [AdminAnnouncementController::class , 'edit'])->name('api.edit');
            Route::get('/statistics', [AdminAnnouncementController::class , 'statistics'])->name('statistics');
            Route::get('/export', [AdminAnnouncementController::class , 'export'])->name('export');
            Route::post('/bulk-delete', [AdminAnnouncementController::class , 'bulkDelete'])->name('bulk-delete');
            Route::post('/{announcement}/toggle', [AdminAnnouncementController::class , 'toggleStatus'])->name('toggle');
            Route::post('/{announcement}/duplicate', [AdminAnnouncementController::class , 'duplicate'])->name('duplicate');
            Route::get('/{announcement}/preview', [AdminAnnouncementController::class , 'preview'])->name('preview');
        }
        );

        // CRUD Actions for Announcements
        Route::post('announcements', [AdminAnnouncementController::class , 'store'])->name('announcements.store');
        Route::put('announcements/{announcement}', [AdminAnnouncementController::class , 'update'])->name('announcements.update');
        Route::delete('announcements/{announcement}', [AdminAnnouncementController::class , 'destroy'])->name('announcements.destroy');

        // Announcement Tracking (public access)
        Route::post('announcements/{announcement}/track-view', [AdminAnnouncementController::class , 'trackView'])
            ->name('announcements.track-view')->withoutMiddleware(['auth:admin']);
        Route::post('announcements/{announcement}/track-click', [AdminAnnouncementController::class , 'trackClick'])
            ->name('announcements.track-click')->withoutMiddleware(['auth:admin']);
        Route::post('announcements/{announcement}/track-dismiss', [AdminAnnouncementController::class , 'trackDismiss'])
            ->name('announcements.track-dismiss')->withoutMiddleware(['auth:admin']);


        // ============ ARTICLES (SPA Compatible) ============
        // View Routes - return app shell for Vue Router
        Route::get('articles', fn() => view('app'))->name('articles.index');
        Route::get('articles/create', fn() => view('app'))->name('articles.create');
        Route::get('articles/dashboard', fn() => view('app'))->name('articles.dashboard');
        Route::get('articles/comments', fn() => view('app'))->name('articles.comments.index');
        Route::get('articles/{article}/edit', fn() => view('app'))->name('articles.edit');

        // API Routes - return JSON data
        Route::get('articles/api/list', [\App\Http\Controllers\Admin\ArticleController::class , 'index'])->name('articles.api.index');
        Route::get('articles/api/dashboard', [\App\Http\Controllers\Admin\ArticleDashboardController::class , 'index'])->name('articles.api.dashboard');
        Route::get('articles/api/create', [\App\Http\Controllers\Admin\ArticleController::class , 'create'])->name('articles.api.create');
        Route::get('articles/api/{article}/edit', [\App\Http\Controllers\Admin\ArticleController::class , 'edit'])->name('articles.api.edit');
        Route::get('articles/api/{article}', [\App\Http\Controllers\Admin\ArticleController::class , 'show'])->name('articles.api.show');

        // CRUD Actions (POST/PUT/DELETE stay the same)
        Route::post('articles', [\App\Http\Controllers\Admin\ArticleController::class , 'store'])->name('articles.store');
        Route::put('articles/{article}', [\App\Http\Controllers\Admin\ArticleController::class , 'update'])->name('articles.update');
        Route::delete('articles/{article}', [\App\Http\Controllers\Admin\ArticleController::class , 'destroy'])->name('articles.destroy');

        // Articles Additional Routes
        Route::post('articles/bulk-delete', [\App\Http\Controllers\Admin\ArticleController::class , 'bulkDelete'])->name('articles.bulk-delete');
        Route::post('articles/{article}/toggle-published', [\App\Http\Controllers\Admin\ArticleController::class , 'togglePublished'])->name('articles.toggle-published');
        Route::post('articles/{article}/toggle-featured', [\App\Http\Controllers\Admin\ArticleController::class , 'toggleFeatured'])->name('articles.toggle-featured');
        Route::post('articles/{article}/toggle-pinned', [\App\Http\Controllers\Admin\ArticleController::class , 'togglePinned'])->name('articles.toggle-pinned');
        Route::post('articles/{article}/archive', [\App\Http\Controllers\Admin\ArticleController::class , 'archive'])->name('articles.archive');
        Route::post('articles/{article}/unarchive', [\App\Http\Controllers\Admin\ArticleController::class , 'unarchive'])->name('articles.unarchive');
        Route::post('articles/{article}/duplicate', [\App\Http\Controllers\Admin\ArticleController::class , 'duplicate'])->name('articles.duplicate');
        Route::post('articles/bulk-publish', [\App\Http\Controllers\Admin\ArticleController::class , 'bulkPublish'])->name('articles.bulk-publish');
        Route::post('articles/bulk-archive', [\App\Http\Controllers\Admin\ArticleController::class , 'bulkArchive'])->name('articles.bulk-archive');
        Route::post('articles/{article}/auto-save', [\App\Http\Controllers\Admin\ArticleController::class , 'autoSave'])->name('articles.auto-save');
        Route::get('articles/{article}/revisions', [\App\Http\Controllers\Admin\ArticleController::class , 'revisions'])->name('articles.revisions');
        Route::post('articles/{article}/restore-revision/{revision}', [\App\Http\Controllers\Admin\ArticleController::class , 'restoreRevision'])->name('articles.restore-revision');

        // Article Tags
        Route::get('articles/tags', [\App\Http\Controllers\Admin\ArticleTagController::class , 'index'])->name('articles.tags.index');
        Route::post('articles/tags', [\App\Http\Controllers\Admin\ArticleTagController::class , 'store'])->name('articles.tags.store');
        Route::put('articles/tags/{tag}', [\App\Http\Controllers\Admin\ArticleTagController::class , 'update'])->name('articles.tags.update');
        Route::delete('articles/tags/{tag}', [\App\Http\Controllers\Admin\ArticleTagController::class , 'destroy'])->name('articles.tags.destroy');
        Route::post('articles/tags/bulk-delete', [\App\Http\Controllers\Admin\ArticleTagController::class , 'bulkDelete'])->name('articles.tags.bulk-delete');
        Route::post('articles/tags/suggest', [\App\Http\Controllers\Admin\ArticleTagController::class , 'suggest'])->name('articles.tags.suggest');
        Route::get('articles/tags/search', [\App\Http\Controllers\Admin\ArticleTagController::class , 'search'])->name('articles.tags.search');

        // Article Comments API
        Route::prefix('articles/comments')->name('articles.comments.')->group(function () {
            Route::get('/api/list', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'index'])->name('api.list');
            Route::post('/', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'store'])->name('store');
            Route::post('/batch-delete', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'batchDelete'])->name('batch-delete');
            Route::post('/batch-approve', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'batchApprove'])->name('batch-approve');
            Route::post('/batch-reject', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'batchReject'])->name('batch-reject');
            Route::post('/block-user', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'blockUser'])->name('block-user');
            Route::post('/unblock-user/{userId}', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'unblockUser'])->name('unblock-user');
            Route::post('/{comment}/reply', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'reply'])->name('reply');
            Route::delete('/{comment}', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'destroy'])->name('destroy');
            Route::post('/{comment}/toggle-status', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'toggleStatus'])->name('toggle-status');
            Route::post('/{comment}/toggle-pin', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'togglePin'])->name('toggle-pin');
            Route::post('/{comment}/approve', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'approve'])->name('approve');
            Route::post('/{comment}/reject', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'reject'])->name('reject');
            Route::post('/{comment}/clear-report', [\App\Http\Controllers\Admin\ArticleCommentController::class , 'clearReport'])->name('clear-report');
        }
        );

        // ============ NEWS (SPA Compatible) ============
        // View Routes - return app shell for Vue Router
        Route::get('news', fn() => view('app'))->name('news.index');
        Route::get('news/create', fn() => view('app'))->name('news.create');
        Route::get('news/dashboard', fn() => view('app'))->name('news.dashboard');
        Route::get('news/comments', fn() => view('app'))->name('news.comments.index');
        Route::get('news/{news}/edit', fn() => view('app'))->name('news.edit');

        // API Routes - return JSON data
        Route::get('news/api/list', [\App\Http\Controllers\Admin\NewsController::class , 'index'])->name('news.api.index');
        Route::get('news/api/dashboard', [\App\Http\Controllers\Admin\NewsDashboardController::class , 'index'])->name('news.api.dashboard');
        Route::get('news/api/create', [\App\Http\Controllers\Admin\NewsController::class , 'create'])->name('news.api.create');
        Route::get('news/api/{news}/edit', [\App\Http\Controllers\Admin\NewsController::class , 'edit'])->name('news.api.edit');
        Route::get('news/api/{news}', [\App\Http\Controllers\Admin\NewsController::class , 'show'])->name('news.api.show');

        // CRUD Actions (POST/PUT/DELETE stay the same)
        Route::post('news', [\App\Http\Controllers\Admin\NewsController::class , 'store'])->name('news.store');
        Route::put('news/{news}', [\App\Http\Controllers\Admin\NewsController::class , 'update'])->name('news.update');
        Route::delete('news/{news}', [\App\Http\Controllers\Admin\NewsController::class , 'destroy'])->name('news.destroy');

        // News Additional Routes
        Route::post('news/bulk-delete', [\App\Http\Controllers\Admin\NewsController::class , 'bulkDelete'])->name('news.bulk-delete');
        Route::post('news/{news}/toggle-published', [\App\Http\Controllers\Admin\NewsController::class , 'togglePublished'])->name('news.toggle-published');
        Route::post('news/{news}/toggle-featured', [\App\Http\Controllers\Admin\NewsController::class , 'toggleFeatured'])->name('news.toggle-featured');
        Route::post('news/{news}/toggle-pinned', [\App\Http\Controllers\Admin\NewsController::class , 'togglePinned'])->name('news.toggle-pinned');
        Route::post('news/{news}/archive', [\App\Http\Controllers\Admin\NewsController::class , 'archive'])->name('news.archive');
        Route::post('news/{news}/unarchive', [\App\Http\Controllers\Admin\NewsController::class , 'unarchive'])->name('news.unarchive');
        Route::post('news/{news}/duplicate', [\App\Http\Controllers\Admin\NewsController::class , 'duplicate'])->name('news.duplicate');
        Route::post('news/bulk-publish', [\App\Http\Controllers\Admin\NewsController::class , 'bulkPublish'])->name('news.bulk-publish');
        Route::post('news/bulk-archive', [\App\Http\Controllers\Admin\NewsController::class , 'bulkArchive'])->name('news.bulk-archive');
        Route::post('news/{news}/auto-save', [\App\Http\Controllers\Admin\NewsController::class , 'autoSave'])->name('news.auto-save');
        Route::get('news/{news}/revisions', [\App\Http\Controllers\Admin\NewsController::class , 'revisions'])->name('news.revisions');
        Route::post('news/{news}/restore-revision/{revision}', [\App\Http\Controllers\Admin\NewsController::class , 'restoreRevision'])->name('news.restore-revision');

        // News Tags
        Route::get('news/tags', [\App\Http\Controllers\Admin\NewsTagController::class , 'index'])->name('news.tags.index');
        Route::post('news/tags', [\App\Http\Controllers\Admin\NewsTagController::class , 'store'])->name('news.tags.store');
        Route::put('news/tags/{tag}', [\App\Http\Controllers\Admin\NewsTagController::class , 'update'])->name('news.tags.update');
        Route::delete('news/tags/{tag}', [\App\Http\Controllers\Admin\NewsTagController::class , 'destroy'])->name('news.tags.destroy');
        Route::post('news/tags/bulk-delete', [\App\Http\Controllers\Admin\NewsTagController::class , 'bulkDelete'])->name('news.tags.bulk-delete');
        Route::get('news/tags/search', [\App\Http\Controllers\Admin\NewsTagController::class , 'search'])->name('news.tags.search');

        // News Comments API
        Route::prefix('news/comments')->name('news.comments.')->group(function () {
            Route::get('/api/list', [\App\Http\Controllers\Admin\NewsCommentController::class , 'index'])->name('api.list');
            Route::post('/', [\App\Http\Controllers\Admin\NewsCommentController::class , 'store'])->name('store');
            Route::post('/batch-delete', [\App\Http\Controllers\Admin\NewsCommentController::class , 'batchDelete'])->name('batch-delete');
            Route::post('/batch-approve', [\App\Http\Controllers\Admin\NewsCommentController::class , 'batchApprove'])->name('batch-approve');
            Route::post('/batch-reject', [\App\Http\Controllers\Admin\NewsCommentController::class , 'batchReject'])->name('batch-reject');
            Route::post('/block-user', [\App\Http\Controllers\Admin\NewsCommentController::class , 'blockUser'])->name('block-user');
            Route::post('/unblock-user/{userId}', [\App\Http\Controllers\Admin\NewsCommentController::class , 'unblockUser'])->name('unblock-user');
            Route::post('/{comment}/reply', [\App\Http\Controllers\Admin\NewsCommentController::class , 'reply'])->name('reply');
            Route::delete('/{comment}', [\App\Http\Controllers\Admin\NewsCommentController::class , 'destroy'])->name('destroy');
            Route::post('/{comment}/toggle-status', [\App\Http\Controllers\Admin\NewsCommentController::class , 'toggleStatus'])->name('toggle-status');
            Route::post('/{comment}/toggle-pin', [\App\Http\Controllers\Admin\NewsCommentController::class , 'togglePin'])->name('toggle-pin');
            Route::post('/{comment}/approve', [\App\Http\Controllers\Admin\NewsCommentController::class , 'approve'])->name('approve');
            Route::post('/{comment}/reject', [\App\Http\Controllers\Admin\NewsCommentController::class , 'reject'])->name('reject');
            Route::post('/{comment}/clear-report', [\App\Http\Controllers\Admin\NewsCommentController::class , 'clearReport'])->name('clear-report');
        }
        );



        // ============ TESTIMONIAL (SPA Compatible) ============
        // View Routes - return app shell for Vue Router
        Route::get('testimonial', fn() => view('app'))->name('testimonial.index');
        Route::get('testimonial/create', fn() => view('app'))->name('testimonial.create');
        Route::get('testimonial/{feedback}', fn() => view('app'))->name('testimonial.show');
        Route::get('testimonial/{feedback}/edit', fn() => view('app'))->name('testimonial.edit');

        // API Routes - return JSON data
        Route::prefix('testimonial')->name('testimonial.')->group(function () {
            Route::get('/api/list', [AdminFeedbackController::class , 'index'])->name('api.index');
            Route::get('/api/create', [AdminFeedbackController::class , 'create'])->name('api.create');
            Route::get('/api/{feedback}', [AdminFeedbackController::class , 'show'])->name('api.show');
            Route::get('/api/{feedback}/edit', [AdminFeedbackController::class , 'edit'])->name('api.edit');
            Route::post('/', [AdminFeedbackController::class , 'store'])->name('store');
            Route::put('/{feedback}', [AdminFeedbackController::class , 'update'])->name('update');
            Route::post('/{feedback}/reply', [AdminFeedbackController::class , 'reply'])->name('reply');
            Route::patch('/{feedback}/status', [AdminFeedbackController::class , 'updateStatus'])->name('update-status');
            Route::delete('/{feedback}', [AdminFeedbackController::class , 'destroy'])->name('destroy');
            Route::delete('/reply/{reply}', [AdminFeedbackController::class , 'deleteReply'])->name('reply.destroy');
            Route::put('/reply/{reply}', [AdminFeedbackController::class , 'updateReply'])->name('reply.update');
        }
        );

        // ============ SITE INFO (SPA Compatible) ============
        // View Routes - return app shell for Vue Router
        Route::get('site-info/privacy', fn() => view('app'))->name('site-info.privacy');
        Route::get('site-info/terms', fn() => view('app'))->name('site-info.terms');
        Route::get('site-info/about', fn() => view('app'))->name('site-info.about');
        Route::get('site-info/contact', fn() => view('app'))->name('site-info.contact');
        Route::get('site-info/faq', fn() => view('app'))->name('site-info.faq');
        Route::get('site-info/social', fn() => view('app'))->name('site-info.social');
        Route::get('site-info/detail-web', fn() => view('app'))->name('site-info.detail-web');
        Route::get('site-info/general', fn() => view('app'))->name('site-info.general');
        Route::get('site-info/setting/create', fn() => view('app'))->name('site-info.setting.create');

        // API Routes - return JSON data
        Route::prefix('site-info')->name('site-info.')->group(function () {
            Route::get('/api/privacy', [\App\Http\Controllers\Admin\SiteInfoController::class , 'privacy'])->name('api.privacy');
            Route::put('/privacy', [\App\Http\Controllers\Admin\SiteInfoController::class , 'updatePrivacy'])->name('privacy.update');
            Route::get('/api/terms', [\App\Http\Controllers\Admin\SiteInfoController::class , 'terms'])->name('api.terms');
            Route::put('/terms', [\App\Http\Controllers\Admin\SiteInfoController::class , 'updateTerms'])->name('terms.update');
            Route::get('/api/about', [\App\Http\Controllers\Admin\SiteInfoController::class , 'about'])->name('api.about');
            Route::put('/about', [\App\Http\Controllers\Admin\SiteInfoController::class , 'updateAbout'])->name('about.update');
            Route::get('/api/contact', [\App\Http\Controllers\Admin\SiteInfoController::class , 'contact'])->name('api.contact');
            Route::put('/contact', [\App\Http\Controllers\Admin\SiteInfoController::class , 'updateContact'])->name('contact.update');
            Route::get('/api/faq', [\App\Http\Controllers\Admin\SiteInfoController::class , 'faq'])->name('api.faq');
            Route::put('/faq', [\App\Http\Controllers\Admin\SiteInfoController::class , 'updateFaq'])->name('faq.update');
            Route::get('/api/social', [\App\Http\Controllers\Admin\SiteInfoController::class , 'social'])->name('api.social');
            Route::put('/social', [\App\Http\Controllers\Admin\SiteInfoController::class , 'updateSocial'])->name('social.update');
            Route::get('/api/detail-web', [\App\Http\Controllers\Admin\SiteInfoController::class , 'detailWeb'])->name('api.detail-web');
            Route::put('/detail-web', [\App\Http\Controllers\Admin\SiteInfoController::class , 'updateDetailWeb'])->name('detail-web.update');
            Route::get('/geocode/reverse', [\App\Http\Controllers\Admin\SiteInfoController::class , 'reverseGeocode'])->name('geocode.reverse');
            Route::get('/api/general', [\App\Http\Controllers\Admin\SiteInfoController::class , 'general'])->name('api.general');
            Route::put('/general', [\App\Http\Controllers\Admin\SiteInfoController::class , 'updateGeneral'])->name('general.update');
            Route::get('/api/ai-settings', [\App\Http\Controllers\Admin\SiteInfoController::class , 'aiSettings'])->name('api.ai-settings');
            Route::put('/ai-settings', [\App\Http\Controllers\Admin\SiteInfoController::class , 'updateAiSettings'])->name('ai-settings.update');
            Route::post('/ai-test', [\App\Http\Controllers\Admin\SiteInfoController::class , 'testAiConnection'])->name('ai-test');
            Route::get('/api/setting/create', [\App\Http\Controllers\Admin\SiteInfoController::class , 'createSetting'])->name('api.setting.create');
            Route::post('/setting', [\App\Http\Controllers\Admin\SiteInfoController::class , 'storeSetting'])->name('setting.store');
            Route::delete('/setting/{setting}', [\App\Http\Controllers\Admin\SiteInfoController::class , 'destroySetting'])->name('setting.destroy');
            Route::post('/setting/clear-cache', [\App\Http\Controllers\Admin\SiteInfoController::class , 'clearCache'])->name('setting.clear-cache');
        }
        );

        // ============ EVENTS / CALENDAR (SPA Compatible) ============
        // View Routes - return app shell for Vue Router
        Route::get('events', fn() => view('app'))->name('events.index');
        Route::get('events/create', fn() => view('app'))->name('events.create');
        Route::get('events/{event}/edit', fn() => view('app'))->name('events.edit');

        // API Routes - return JSON data
        Route::prefix('events')->name('events.')->group(function () {
            Route::get('/api/list', [\App\Http\Controllers\Admin\EventController::class , 'index'])->name('api.index');
            Route::get('/api/create', [\App\Http\Controllers\Admin\EventController::class , 'create'])->name('api.create');
            Route::get('/api/{event}', [\App\Http\Controllers\Admin\EventController::class , 'show'])->name('api.show');
            Route::get('/api/{event}/edit', [\App\Http\Controllers\Admin\EventController::class , 'edit'])->name('api.edit');
            Route::post('/', [\App\Http\Controllers\Admin\EventController::class , 'store'])->name('store');
            Route::put('/{event}', [\App\Http\Controllers\Admin\EventController::class , 'update'])->name('update');
            Route::delete('/{event}', [\App\Http\Controllers\Admin\EventController::class , 'destroy'])->name('destroy');
        }
        );    });
