<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->configureNeonEndpointOption();
    }

    /**
     * Neon needs the compute endpoint ID passed as a session-level `options`
     * parameter when the client libpq lacks SNI (XAMPP). Derived from the
     * pgsql connection config (not env(), which is empty once config is
     * cached). pg_dump/pg_restore receive the same option through their
     * process environment (see DatabaseBackupService).
     */
    protected function configureNeonEndpointOption(): void
    {
        $config = config('database.connections.pgsql', []);

        $host = ! empty($config['url']) && is_string($config['url'])
            ? parse_url($config['url'], PHP_URL_HOST)
            : ($config['host'] ?? null);

        if (! is_string($host) || ! str_ends_with($host, '.neon.tech')) {
            return;
        }

        $label = strstr($host, '.', true);

        if ($label === false || ! str_starts_with($label, 'ep-')) {
            return;
        }

        $endpoint = preg_replace('/-pooler$/', '', $label);

        // XAMPP's libpq has no SNI, so the endpoint travels through the PDO
        // DSN via a custom connector.
        $this->app->bind('db.connector.pgsql', fn () => new \App\Database\NeonPostgresConnector);

        config([
            'database.connections.pgsql.connection_options' => 'endpoint='.$endpoint,
            'database.connections.pgsql_direct.connection_options' => 'endpoint='.$endpoint,
        ]);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS for all generated URLs when the app URL uses https
        // (Railway TLS termination and local https development).
        if ($this->app->environment('production') || str_starts_with((string) config('app.url'), 'https')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        \App\Models\Destination::observe(\App\Observers\DestinationObserver::class);
        \App\Models\User::observe(\App\Observers\UserObserver::class);

        // Auto-clear home page cache when related content changes
        $cacheObserver = \App\Observers\CacheInvalidationObserver::class;
        \App\Models\Destination::observe($cacheObserver);
        \App\Models\Gallery::observe($cacheObserver);
        \App\Models\Article::observe($cacheObserver);
        \App\Models\Feedback::observe($cacheObserver);
        \App\Models\Setting::observe($cacheObserver);
        \App\Models\Flora::observe($cacheObserver);
        \App\Models\Fauna::observe($cacheObserver);
    }
}
