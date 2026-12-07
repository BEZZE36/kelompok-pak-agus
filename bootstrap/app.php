<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        channels: __DIR__.'/../routes/channels.php',
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('api')->group(base_path('routes/health.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust all proxies (Railway, Cloudflare, etc.)
        $middleware->trustProxies(at: '*');

        // Web middleware stack - API-first (no Inertia)
        $middleware->web(append: [
            \App\Http\Middleware\CheckLocale::class,
            \App\Http\Middleware\TrackVisitors::class,
            \App\Http\Middleware\CheckBlockedUser::class,
        ]);

        $middleware->alias([
            'menu.access' => \App\Http\Middleware\CheckMenuAccess::class,
            'blocked.admin' => \App\Http\Middleware\CheckBlockedAdmin::class,
        ]);


        $middleware->validateCsrfTokens(except: [
            'payment/notification',
            'gallery/*/track-view',
            'articles/views/*/time-spent',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Handle 419 CSRF token mismatch - API-first response
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, $request) {
            return response()->json([
                'message' => 'Token keamanan kadaluarsa. Halaman akan dimuat ulang.',
                'error' => 'csrf_token_mismatch'
            ], 419);
        });
    })->create();
