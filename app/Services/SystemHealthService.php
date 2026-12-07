<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SystemHealthService
{
    /**
     * Simple status check — for uptime monitoring (e.g., UptimeRobot)
     */
    public function getSimpleStatus(): array
    {
        $db = $this->checkDatabase();
        $isHealthy = $db['status'] === 'active';

        return [
            'status' => $isHealthy ? 'ok' : 'error',
            'timestamp' => now()->toIso8601String(),
            'service' => 'tnll-explore',
        ];
    }

    /**
     * Detailed status check — for debugging and admin monitoring
     */
    public function getDetailedStatus(): array
    {
        $startTime = microtime(true);

        $checks = [
            'database' => $this->timedCheck(fn() => $this->checkDatabase()),
            'storage' => $this->timedCheck(fn() => $this->checkStorage()),
            'cache' => $this->timedCheck(fn() => $this->checkCache()),
            'payment' => $this->timedCheck(fn() => $this->checkPaymentGateway()),
            'disk' => $this->timedCheck(fn() => $this->checkDiskSpace()),
            'memory' => $this->timedCheck(fn() => $this->checkMemory()),
        ];

        $allOperational = collect($checks)->every(fn($c) => $c['status'] !== 'error');

        return [
            'status' => $allOperational ? 'operational' : 'degraded',
            'timestamp' => now()->toIso8601String(),
            'service' => 'tnll-explore',
            'version' => config('app.version', '1.0.0'),
            'environment' => app()->environment(),
            'checks' => $checks,
            'response_time_ms' => round((microtime(true) - $startTime) * 1000, 1),
        ];
    }

    /**
     * Get system status (backward compatible with existing admin usage)
     */
    public function getSystemStatus(): array
    {
        $db = $this->checkDatabase();
        $storage = $this->checkStorage();
        $payment = $this->checkPaymentGateway();
        $disk = $this->checkDiskSpace();
        $memory = $this->checkMemory();

        $allOperational = $db['status'] === 'active' && $storage['status'] === 'active';

        return [
            'database' => $db,
            'storage' => $storage,
            'payment' => $payment,
            'disk' => $disk,
            'memory' => $memory,
            'overall' => $allOperational ? 'Operational' : 'Issues Detected',
            'overall_color' => $allOperational ? 'emerald' : 'red',
        ];
    }

    // ── Individual Checks ──

    public function checkDatabase(): array
    {
        try {
            DB::connection()->getPdo();
            return ['status' => 'active', 'message' => 'Connected'];
        }
        catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Connection Failed'];
        }
    }

    public function checkStorage(): array
    {
        try {
            Storage::disk('b2')->put('health_check.txt', 'OK');
            Storage::disk('b2')->delete('health_check.txt');
            return ['status' => 'active', 'message' => 'Writable'];
        }
        catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Not Writable'];
        }
    }

    public function checkCache(): array
    {
        try {
            $key = 'health_check_' . uniqid();
            Cache::put($key, 'ok', 10);
            $value = Cache::get($key);
            Cache::forget($key);

            if ($value === 'ok') {
                return ['status' => 'active', 'message' => 'Working (' . config('cache.default') . ')'];
            }

            return ['status' => 'warning', 'message' => 'Read/Write Mismatch'];
        }
        catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Failed (' . config('cache.default') . ')'];
        }
    }

    public function checkPaymentGateway(): array
    {
        if (config('services.midtrans.server_key')) {
            return ['status' => 'active', 'message' => 'Configured'];
        }
        return ['status' => 'warning', 'message' => 'Not Configured'];
    }

    public function checkDiskSpace(): array
    {
        try {
            $free = disk_free_space(base_path());
            $total = disk_total_space(base_path());
            $percentFree = ($free / $total) * 100;

            return [
                'status' => $percentFree > 10 ? 'active' : 'warning',
                'message' => $this->formatBytes($free) . ' Free (' . round($percentFree, 1) . '%)',
            ];
        }
        catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Unknown'];
        }
    }

    public function checkMemory(): array
    {
        try {
            $used = memory_get_usage(true);
            $peak = memory_get_peak_usage(true);
            $limit = $this->getMemoryLimit();

            return [
                'status' => 'active',
                'message' => $this->formatBytes($used) . ' / ' . $this->formatBytes($limit) . ' (' . $this->formatBytes($peak) . ' peak)',
            ];
        }
        catch (\Exception $e) {
            return ['status' => 'error', 'message' => 'Unknown'];
        }
    }

    // ── Helpers ──

    private function timedCheck(callable $check): array
    {
        $start = microtime(true);
        $result = $check();
        $result['response_time_ms'] = round((microtime(true) - $start) * 1000, 1);
        return $result;
    }

    private function getMemoryLimit(): int
    {
        $limit = ini_get('memory_limit');
        if ($limit === '-1')
            return PHP_INT_MAX;

        $unit = strtoupper(substr($limit, -1));
        $value = (int)$limit;

        return match ($unit) {
                'G' => $value * 1024 * 1024 * 1024,
                'M' => $value * 1024 * 1024,
                'K' => $value * 1024,
                default => $value,
            };
    }

    private function formatBytes($bytes, $precision = 1): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);

        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
