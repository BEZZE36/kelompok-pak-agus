<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Creates the application.
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

        $this->guardAgainstProductionDatabase();

        return $app;
    }

    /**
     * Safety guard: never allow tests to run against a real (non-SQLite) database.
     *
     * RefreshDatabase runs `migrate:fresh` (DROP ALL TABLES). When the config is
     * cached (php artisan config:cache), env vars from phpunit.xml are ignored
     * and tests would silently target the production Neon PostgreSQL database.
     * Fail fast instead.
     */
    protected function guardAgainstProductionDatabase(): void
    {
        if (config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:') {
            throw new \RuntimeException(
                'ABORTED: tests are about to run against a real database ('.config('database.default').'). '.
                'Run `php artisan config:clear` before running the test suite. '.
                'Tests must only use the isolated SQLite :memory: database defined in phpunit.xml.'
            );
        }
    }
}
