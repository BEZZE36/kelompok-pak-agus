<?php

namespace App\Console\Commands;

use App\Services\Admin\DatabaseBackupService;
use App\Services\Admin\DatabaseImportService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class RestoreDatabaseCommand extends Command
{
    protected $signature = 'database:restore {backup? : Nama file backup di B2, contoh tnll_20260101_120000.dump}
                            {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Restore database PostgreSQL dari backup custom-format (.dump) di Backblaze B2';

    public function handle(DatabaseBackupService $backupService, DatabaseImportService $importService): int
    {
        $filename = $this->argument('backup');

        if (! $filename) {
            $this->error('Nama file backup wajib diisi.');
            $this->line('');
            $this->line('Backup yang tersedia di B2:');

            $backups = $backupService->getBackups();

            if (empty($backups)) {
                $this->warn('  Tidak ada file backup.');
            } else {
                foreach ($backups as $backup) {
                    $this->line("  • {$backup['filename']} ({$backup['size_formatted']}, {$backup['date']})");
                }
            }

            return self::FAILURE;
        }

        $database = $backupService->connectionConfig()['database'];

        if (! $this->option('force')) {
            $this->warn("⚠️  PERHATIAN: Operasi ini akan MENIMPA semua data di database '{$database}'!");
            $this->line("  File: {$filename}");
            $this->line('  Safety backup otomatis akan dibuat ke B2 sebelum restore.');
            $this->line('');

            if (! $this->confirm('Apakah Anda yakin ingin melanjutkan?')) {
                $this->info('Restore dibatalkan.');

                return self::SUCCESS;
            }
        }

        $this->info("Memulai restore dari {$filename}...");

        try {
            $result = $importService->restoreFromBackup($filename);

            $this->info('✅ Database berhasil di-restore via pg_restore!');
            $this->info("   Safety backup: {$result['safety_backup']}");
            Log::info("[Backup] Database restored dari {$filename}");

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error("❌ Restore gagal: {$e->getMessage()}");
            Log::error("[Backup] Restore gagal: {$e->getMessage()}");

            return self::FAILURE;
        }
    }
}
