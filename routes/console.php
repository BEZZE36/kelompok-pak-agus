<?php

use App\Services\SystemHealthService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Health check - logs system status
Artisan::command('health:check', function () {
    $health = app(SystemHealthService::class);
    $status = $health->getDetailedStatus();

    $this->info("System Status: {$status['status']}");

    foreach ($status['checks'] as $name => $check) {
        $icon = match ($check['status']) {
                'active' => '✅',
                'warning' => '⚠️',
                'error' => '❌',
                default => '❓',
            };
        $this->line("  {$icon} {$name}: {$check['message']} ({$check['response_time_ms']}ms)");
    }

    $this->line("  ⏱ Total: {$status['response_time_ms']}ms");

    // Log warning jika ada masalah
    if ($status['status'] !== 'operational') {
        $failed = collect($status['checks'])
            ->filter(fn($c) => $c['status'] === 'error')
            ->keys()
            ->implode(', ');

        Log::warning("[Health Check] Sistem degraded. Masalah: {$failed}", $status['checks']);
    }
    else {
        Log::info("[Health Check] Semua sistem operasional ({$status['response_time_ms']}ms)");
    }
})->purpose('Cek kesehatan sistem dan log hasilnya');

// Publish scheduled articles - runs every minute
Schedule::command('articles:publish-scheduled')->everyMinute()->withoutOverlapping();

// Expire old tickets and bookings - runs daily at midnight
Schedule::command('tickets:expire')->daily()->withoutOverlapping();

// Health check - runs hourly
Schedule::command('health:check')->hourly()->withoutOverlapping();

// Sitemap - regenerate daily at 3 AM
Schedule::command('sitemap:generate')->dailyAt('03:00')->withoutOverlapping();

// RSS Feed - regenerate daily at 3:05 AM
Schedule::command('feed:generate')->dailyAt('03:05')->withoutOverlapping();
