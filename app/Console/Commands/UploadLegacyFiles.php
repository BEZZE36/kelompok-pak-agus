<?php

namespace App\Console\Commands;

use App\Services\Storage\MediaStorageService;
use Illuminate\Console\Command;

/**
 * One-shot: unggah file hasil ekspor data lama (storage/app/legacy-export)
 * ke Backblaze B2.
 *
 * Kolom image_path di database sudah menunjuk ke object key yang dibuat
 * oleh perintah ini, jadi setelah upload berhasil gambar langsung tampil
 * tanpa perlu update database lagi.
 *
 *   php artisan storage:upload-legacy           # upload semua
 *   php artisan storage:upload-legacy --clean   # upload lalu hapus folder lokal
 */
class UploadLegacyFiles extends Command
{
    protected $signature = 'storage:upload-legacy {--clean : Hapus folder legacy-export lokal setelah semua upload berhasil}';

    protected $description = 'Unggah file di storage/app/legacy-export ke Backblaze B2 (one-shot migrasi file lama)';

    public function handle(MediaStorageService $media): int
    {
        $base = storage_path('app/legacy-export');

        if (! is_dir($base)) {
            $this->warn('Folder storage/app/legacy-export tidak ada. Tidak ada yang perlu diunggah.');
            return Command::SUCCESS;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS)
        );

        $uploaded = 0;
        $failed = 0;

        foreach ($files as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $key = ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($base))), '/');

            try {
                if ($media->exists($key)) {
                    $this->line("  Lewati (sudah ada): {$key}");
                    continue;
                }

                $media->put($key, file_get_contents($file->getPathname()));
                $this->line("  Upload: {$key} (" . number_format($file->getSize()) . ' bytes)');
                $uploaded++;
            } catch (\Throwable $e) {
                $failed++;
                $this->error("  GAGAL: {$key} — " . $e->getMessage());
            }
        }

        $this->newLine();
        $this->info("Selesai: {$uploaded} file diunggah, {$failed} gagal.");

        if ($failed > 0) {
            $this->error('Ada file yang gagal diunggah. Folder lokal dipertahankan agar bisa dicoba lagi.');
            return Command::FAILURE;
        }

        if ($this->option('clean')) {
            $this->removeDir($base);
            $this->info('Folder storage/app/legacy-export dihapus.');
        }
        else {
            $this->line('Folder lokal storage/app/legacy-export masih ada. Hapus manual atau jalankan ulang dengan --clean.');
        }

        return Command::SUCCESS;
    }

    protected function removeDir(string $dir): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($dir);
    }
}
