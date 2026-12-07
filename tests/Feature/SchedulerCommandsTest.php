<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchedulerCommandsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Publish scheduled articles command runs cleanly.
     */
    public function test_articles_publish_scheduled_command_runs(): void
    {
        $this->artisan('articles:publish-scheduled')->assertSuccessful();
    }

    /**
     * Ticket expiration command runs cleanly.
     */
    public function test_tickets_expire_command_runs(): void
    {
        $this->artisan('tickets:expire')->assertSuccessful();
    }

    /**
     * Sitemap generation writes the sitemap file.
     */
    public function test_sitemap_generate_command_runs(): void
    {
        $this->artisan('sitemap:generate')->assertSuccessful();

        $this->assertFileExists(public_path('sitemap.xml'));
    }

    /**
     * RSS feed generation writes the feed files.
     */
    public function test_feed_generate_command_runs(): void
    {
        $this->artisan('feed:generate')->assertSuccessful();

        $this->assertTrue(
            file_exists(public_path('feed-blog.xml')) || file_exists(public_path('feed-news.xml')),
            'At least one feed file must be generated.'
        );
    }

    /**
     * Health check command runs and reports status.
     */
    public function test_health_check_command_runs(): void
    {
        $this->artisan('health:check')->assertSuccessful();
    }

    /**
     * All scheduled tasks are registered.
     */
    public function test_all_scheduler_entries_registered(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('articles:publish-scheduled')
            ->expectsOutputToContain('tickets:expire')
            ->expectsOutputToContain('health:check')
            ->expectsOutputToContain('sitemap:generate')
            ->expectsOutputToContain('feed:generate');
    }
}
