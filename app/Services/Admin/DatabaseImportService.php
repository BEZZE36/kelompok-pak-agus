<?php

namespace App\Services\Admin;

use App\Models\ActivityLog;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\UploadedFile;
use Symfony\Component\Process\Process;

/**
 * PostgreSQL restore via pg_restore (custom-format dumps only).
 *
 * Before every restore a safety backup is created and uploaded to B2.
 * If the restore fails, the safety backup is kept.
 */
class DatabaseImportService
{
    public function __construct(
        protected DatabaseBackupService $backupService,
        protected MediaStorageService $media,
    ) {
    }

    /**
     * Restore from an uploaded .dump / .backup file.
     */
    public function restoreUploaded(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['dump', 'backup'], true)) {
            throw new \InvalidArgumentException(
                'Format tidak didukung. Gunakan file backup PostgreSQL custom format (.dump atau .backup).'
            );
        }

        $tmp = tempnam(sys_get_temp_dir(), 'tnll_restore_');
        file_put_contents($tmp, file_get_contents($file->getRealPath()));

        return $this->restoreFromFile($tmp, $file->getClientOriginalName());
    }

    /**
     * Restore from a backup object already stored in B2.
     */
    public function restoreFromBackup(string $filename): array
    {
        $key = $this->backupService->resolveKey($filename);

        $tmp = tempnam(sys_get_temp_dir(), 'tnll_restore_');
        file_put_contents($tmp, $this->media->get($key));

        return $this->restoreFromFile($tmp, basename($key));
    }

    /**
     * Safety backup first, then pg_restore. Temp file always removed.
     */
    protected function restoreFromFile(string $dumpPath, string $displayName): array
    {
        try {
            // 1. Safety backup to B2 — kept even if the restore fails.
            $safety = $this->backupService->create();

            // 2. Restore.
            $this->runPgRestore($dumpPath);
        } finally {
            @unlink($dumpPath);
        }

        ActivityLog::log('backup', 'Restore database dari: ' . $displayName);

        return [
            'success' => true,
            'safety_backup' => $safety['filename'],
        ];
    }

    protected function runPgRestore(string $dumpPath): void
    {
        $c = $this->backupService->connectionConfig();

        $env = [
            'PGPASSWORD' => $c['password'],
            'PGSSLMODE' => $c['sslmode'],
        ];

        if ($option = $this->backupService->neonEndpointOption()) {
            $env['PGOPTIONS'] = $option;
        }

        $process = new Process([
            'pg_restore',
            '--clean', '--if-exists', '--no-owner', '--no-acl',
            '--single-transaction', '--exit-on-error',
            '-h', $c['host'],
            '-p', $c['port'],
            '-U', $c['username'],
            '-d', $c['database'],
            $dumpPath,
        ], null, $env);

        $process->setTimeout(1800);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new \RuntimeException(
                'pg_restore gagal: ' . trim($process->getErrorOutput())
                . ' — safety backup tetap tersedia di B2.'
            );
        }
    }
}
