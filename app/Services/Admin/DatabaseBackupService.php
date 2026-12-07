<?php

namespace App\Services\Admin;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\Storage\MediaStorageService;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

/**
 * PostgreSQL database backups stored on Backblaze B2.
 *
 * Backups are created with pg_dump (custom format) against the DIRECT
 * Neon connection — never the pooled endpoint — staged as a temporary
 * file, uploaded to B2 under backups/database/, then removed locally.
 */
class DatabaseBackupService
{
    public const BACKUP_DIR = 'backups/database';

    public function __construct(protected MediaStorageService $media)
    {
    }

    /**
     * List backups from B2, newest first.
     */
    public function getBackups(): array
    {
        $disk = $this->media->disk();
        $backups = [];

        foreach ($disk->files(self::BACKUP_DIR) as $path) {
            $backups[] = [
                'path' => $path,
                'filename' => basename($path),
                'size' => $disk->size($path),
                'size_formatted' => $this->formatBytes($disk->size($path)),
                'date' => date('Y-m-d H:i:s', $disk->lastModified($path)),
            ];
        }

        usort($backups, fn ($a, $b) => strcmp($b['date'], $a['date']));

        return $backups;
    }

    /**
     * Create a backup: pg_dump -Fc -> temp file -> B2 -> unlink -> retention.
     */
    public function create(): array
    {
        $filename = 'tnll_' . now()->format('Ymd_His') . '.dump';
        $key = self::BACKUP_DIR . '/' . $filename;
        $tmp = tempnam(sys_get_temp_dir(), 'tnll_backup_');

        try {
            $this->runPgDump($tmp);

            $stream = fopen($tmp, 'rb');

            try {
                $this->media->disk()->put($key, $stream);
            } finally {
                fclose($stream);
            }
        } finally {
            @unlink($tmp);
        }

        $this->applyRetention();

        ActivityLog::log('backup', 'Membuat backup database: ' . $filename);

        return ['success' => true, 'filename' => $filename, 'path' => $key];
    }

    /**
     * Short-lived signed download URL for a backup in B2.
     */
    public function downloadUrl(string $filename): string
    {
        $key = $this->resolveKey($filename);

        ActivityLog::log('backup', 'Mengunduh backup: ' . basename($key));

        return $this->media->signedUrl($key, 30);
    }

    /**
     * Delete a backup object from B2.
     */
    public function delete(string $filename): bool
    {
        $key = $this->resolveKey($filename);
        $this->media->delete($key);

        ActivityLog::log('backup', 'Menghapus backup: ' . basename($key));

        return true;
    }

    /**
     * Resolve a user-supplied filename to a validated B2 object key.
     */
    public function resolveKey(string $filename): string
    {
        $filename = basename($filename);

        if (! preg_match('/^[\w\.\-]+\.dump$/', $filename)) {
            abort(404, 'Nama file backup tidak valid.');
        }

        $key = self::BACKUP_DIR . '/' . $filename;

        if (! $this->media->exists($key)) {
            abort(404, 'File backup tidak ditemukan.');
        }

        return $key;
    }

    /**
     * Keep at most backup_max_files backups; delete the oldest extras.
     */
    public function applyRetention(): void
    {
        $max = (int) Setting::getValue('backup_max_files', 10);

        if ($max <= 0) {
            return;
        }

        foreach (array_slice($this->getBackups(), $max) as $old) {
            $this->media->delete($old['path']);
        }
    }

    /**
     * Database statistics (PostgreSQL).
     */
    public function getStats(): array
    {
        $tables = DB::selectOne(
            "SELECT COUNT(*) AS c FROM information_schema.tables
             WHERE table_schema = 'public' AND table_type = 'BASE TABLE'"
        );
        $size = DB::selectOne('SELECT pg_database_size(current_database()) AS bytes');

        return [
            'size_mb' => round(($size->bytes ?? 0) / 1024 / 1024, 2),
            'tables_count' => (int) ($tables->c ?? 0),
            'connection' => 'pgsql_direct',
            'name' => $this->connectionConfig()['database'],
        ];
    }

    /**
     * Direct (non-pooled) connection parameters, parsed from
     * DATABASE_URL_DIRECT when present, else from discrete env vars.
     */
    public function connectionConfig(): array
    {
        $url = config('database.connections.pgsql_direct.url');

        if ($url) {
            $parts = parse_url($url);

            return [
                'host' => $parts['host'] ?? '127.0.0.1',
                'port' => (string) ($parts['port'] ?? 5432),
                'database' => ltrim($parts['path'] ?? '', '/'),
                'username' => $parts['user'] ?? '',
                'password' => $parts['pass'] ?? '',
                'sslmode' => config('database.connections.pgsql_direct.sslmode', 'require'),
            ];
        }

        $c = config('database.connections.pgsql_direct');

        return [
            'host' => $c['host'],
            'port' => (string) $c['port'],
            'database' => $c['database'],
            'username' => $c['username'],
            'password' => (string) $c['password'],
            'sslmode' => $c['sslmode'] ?? 'require',
        ];
    }

    protected function runPgDump(string $outPath): void
    {
        $c = $this->connectionConfig();

        $env = [
            'PGPASSWORD' => $c['password'],
            'PGSSLMODE' => $c['sslmode'],
        ];

        if ($option = $this->neonEndpointOption()) {
            $env['PGOPTIONS'] = $option;
        }

        $process = new Process([
            'pg_dump',
            '-Fc', '--no-owner', '--no-acl',
            '-h', $c['host'],
            '-p', $c['port'],
            '-U', $c['username'],
            '-d', $c['database'],
            '-f', $outPath,
        ], null, $env);

        $process->setTimeout(900);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new \RuntimeException('pg_dump gagal: ' . trim($process->getErrorOutput()));
        }
    }

    /**
     * Neon compute-endpoint session option for libpq builds without SNI
     * (e.g. XAMPP). Null for non-Neon hosts; modern libpq accepts it too,
     * so it is safe whenever the host is a Neon endpoint.
     */
    public function neonEndpointOption(): ?string
    {
        $host = $this->connectionConfig()['host'];

        if (! str_ends_with($host, '.neon.tech')) {
            return null;
        }

        $label = strstr($host, '.', true);

        if ($label === false || ! str_starts_with($label, 'ep-')) {
            return null;
        }

        return 'endpoint=' . preg_replace('/-pooler$/', '', $label);
    }

    protected function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }
}
