<?php

namespace App\Console\Commands;

use App\Services\Image\ImageOptimizationService;
use App\Services\Storage\MediaStorageService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ConvertExistingMediaToWebp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'media:convert-existing-to-webp
                            {--dry-run : Simulate the migration without modifying B2 or database}
                            {--limit= : Limit the number of records to process per table}
                            {--chunk=50 : Number of records to process per chunk}
                            {--resume : Skip records that already reference .webp files}
                            {--table= : Only process a specific table}
                            {--keep-original : Do not delete the old image from B2 after successful conversion}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Safely convert all existing JPEG/JPG/PNG images in Backblaze B2 and database to WebP';

    protected array $stats = [
        'scanned' => 0,
        'converted' => 0,
        'skipped' => 0,
        'failed' => 0,
        'original_bytes' => 0,
        'webp_bytes' => 0,
    ];

    /**
     * Execute the console command.
     */
    public function handle(MediaStorageService $storage, ImageOptimizationService $optimizer): int
    {
        $isDryRun = (bool) $this->option('dry-run');
        $limit = $this->option('limit') ? (int) $this->option('limit') : null;
        $chunkSize = (int) ($this->option('chunk') ?: 50);
        $resume = (bool) $this->option('resume');
        $targetTable = $this->option('table');
        $keepOriginal = (bool) $this->option('keep-original');

        $this->info('===========================================================');
        $this->info('  TNLL Explore — Existing Media WebP Migration Engine');
        $this->info('===========================================================');

        if ($isDryRun) {
            $this->warn('DRY RUN MODE: No files will be uploaded, deleted, or DB records updated.');
        }

        $targets = $this->getTargetConfigurations();

        if ($targetTable) {
            if (!isset($targets[$targetTable])) {
                $this->error("Target table '{$targetTable}' is not in configured migration targets.");
                return 1;
            }
            $targets = [$targetTable => $targets[$targetTable]];
        }

        foreach ($targets as $tableName => $config) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $this->line("\n<fg=cyan;options=bold>Scanning table: {$tableName}</>");
            $this->processTable($tableName, $config, $storage, $optimizer, $isDryRun, $limit, $chunkSize, $resume, $keepOriginal);
        }

        // Display Final Summary
        $this->info("\n===========================================================");
        $this->info('  MIGRATION SUMMARY');
        $this->info('===========================================================');

        $origMB = round($this->stats['original_bytes'] / 1024 / 1024, 2);
        $webpMB = round($this->stats['webp_bytes'] / 1024 / 1024, 2);
        $savedMB = round($origMB - $webpMB, 2);
        $savingsPct = $this->stats['original_bytes'] > 0
            ? round((($this->stats['original_bytes'] - $this->stats['webp_bytes']) / $this->stats['original_bytes']) * 100, 1)
            : 0;

        $this->table(
            ['Metric', 'Value'],
            [
                ['Total Images Scanned', $this->stats['scanned']],
                ['Successfully Converted', $this->stats['converted']],
                ['Skipped (Already WebP / External)', $this->stats['skipped']],
                ['Failed / Unreachable', $this->stats['failed']],
                ['Original Size', "{$origMB} MB"],
                ['Optimized WebP Size', "{$webpMB} MB"],
                ['Total Bandwidth/Storage Saved', "{$savedMB} MB ({$savingsPct}%)"],
            ]
        );

        return 0;
    }

    protected function getTargetConfigurations(): array
    {
        return [
            'destination_images' => ['column' => 'image_path', 'type' => 'path'],
            'flora' => ['column' => 'image_path', 'type' => 'path'],
            'flora_images' => ['column' => 'image_path', 'type' => 'path'],
            'fauna' => ['column' => 'image_path', 'type' => 'path'],
            'fauna_images' => ['column' => 'image_path', 'type' => 'path'],
            'galleries' => ['column' => 'image_path', 'type' => 'path'],
            'gallery_media' => ['column' => 'image_path', 'type' => 'path'],
            'articles' => ['column' => 'featured_image', 'type' => 'path'],
            'banners' => ['column' => 'image_path', 'type' => 'path'],
            'events' => ['column' => 'image', 'type' => 'path'],
            'announcements' => ['column' => 'image_path', 'type' => 'path'],
            'destination_comments' => ['column' => 'image', 'type' => 'path'],
            'feedbacks' => ['column' => 'images', 'type' => 'json'],
            'users' => ['column' => 'avatar', 'type' => 'path'],
            'settings' => ['column' => 'value', 'type' => 'settings'],
        ];
    }

    protected function processTable(
        string $table,
        array $config,
        MediaStorageService $storage,
        ImageOptimizationService $optimizer,
        bool $isDryRun,
        ?int $limit,
        int $chunkSize,
        bool $resume,
        bool $keepOriginal
    ): void {
        $column = $config['column'];
        $type = $config['type'];

        $query = DB::table($table)->whereNotNull($column);

        if ($type === 'path') {
            $query->where($column, '!=', '');
        }

        if ($limit) {
            $query->limit($limit);
        }

        $records = $query->get();
        $bar = $this->output->createProgressBar($records->count());
        $bar->start();

        foreach ($records as $record) {
            $bar->advance();
            $this->stats['scanned']++;

            $val = $record->{$column};

            if ($type === 'path') {
                $this->processSinglePath($table, $record->id, $column, $val, $storage, $optimizer, $isDryRun, $resume, $keepOriginal);
            } elseif ($type === 'json') {
                $this->processJsonPaths($table, $record->id, $column, $val, $storage, $optimizer, $isDryRun, $resume, $keepOriginal);
            }
        }

        $bar->finish();
        $this->line('');
    }

    protected function processSinglePath(
        string $table,
        int $id,
        string $column,
        ?string $path,
        MediaStorageService $storage,
        ImageOptimizationService $optimizer,
        bool $isDryRun,
        bool $resume,
        bool $keepOriginal
    ): void {
        if (empty($path) || str_starts_with($path, 'http') || str_starts_with($path, 'assets/')) {
            $this->stats['skipped']++;
            return;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        // If already WebP, skip
        if ($ext === 'webp') {
            $this->stats['skipped']++;
            return;
        }

        // Only convert raster images (jpg, jpeg, png, bmp)
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'bmp'], true)) {
            $this->stats['skipped']++;
            return;
        }

        try {
            if ($isDryRun) {
                $this->stats['converted']++;
                return;
            }

            // 1. Download original from B2
            if (!$storage->exists($path)) {
                $this->stats['failed']++;
                return;
            }

            $originalBytes = $storage->get($path);
            $origSize = strlen($originalBytes);
            $this->stats['original_bytes'] += $origSize;

            // 2. Convert to WebP
            $optimized = $optimizer->optimize($originalBytes);
            if (!$optimized['is_converted']) {
                $this->stats['failed']++;
                return;
            }

            $webpBytes = $optimized['data'];
            $webpSize = strlen($webpBytes);
            $this->stats['webp_bytes'] += $webpSize;

            // 3. Upload new WebP file to B2
            $newPath = preg_replace('/\.(jpg|jpeg|png|bmp)$/i', '.webp', $path);
            if ($newPath === $path) {
                $newPath = $path . '.webp';
            }

            $storage->put($newPath, $webpBytes);

            // 4. Verify upload
            if (!$storage->exists($newPath)) {
                $this->stats['failed']++;
                return;
            }

            // 5. Update database record
            DB::table($table)->where('id', $id)->update([$column => $newPath]);

            // 6. Delete old object from B2 if conversion and update were successful
            if (!$keepOriginal && $newPath !== $path) {
                $storage->delete($path);
            }

            $this->stats['converted']++;
        } catch (Throwable $e) {
            $this->stats['failed']++;
            $this->error("\nFailed converting {$path}: " . $e->getMessage());
        }
    }

    protected function processJsonPaths(
        string $table,
        int $id,
        string $column,
        ?string $json,
        MediaStorageService $storage,
        ImageOptimizationService $optimizer,
        bool $isDryRun,
        bool $resume,
        bool $keepOriginal
    ): void {
        if (empty($json)) {
            return;
        }

        $paths = json_decode($json, true);
        if (!is_array($paths)) {
            return;
        }

        $newPaths = [];
        $changed = false;

        foreach ($paths as $path) {
            $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'bmp'], true)) {
                $newPaths[] = $path;
                continue;
            }

            try {
                if ($isDryRun) {
                    $this->stats['converted']++;
                    $newPaths[] = $path;
                    continue;
                }

                if (!$storage->exists($path)) {
                    $newPaths[] = $path;
                    $this->stats['failed']++;
                    continue;
                }

                $originalBytes = $storage->get($path);
                $origSize = strlen($originalBytes);
                $this->stats['original_bytes'] += $origSize;

                $optimized = $optimizer->optimize($originalBytes);
                if (!$optimized['is_converted']) {
                    $newPaths[] = $path;
                    $this->stats['failed']++;
                    continue;
                }

                $webpBytes = $optimized['data'];
                $this->stats['webp_bytes'] += strlen($webpBytes);

                $newPath = preg_replace('/\.(jpg|jpeg|png|bmp)$/i', '.webp', $path);
                $storage->put($newPath, $webpBytes);

                if ($storage->exists($newPath)) {
                    $newPaths[] = $newPath;
                    $changed = true;
                    if (!$keepOriginal) {
                        $storage->delete($path);
                    }
                    $this->stats['converted']++;
                } else {
                    $newPaths[] = $path;
                    $this->stats['failed']++;
                }
            } catch (Throwable) {
                $newPaths[] = $path;
                $this->stats['failed']++;
            }
        }

        if ($changed && !$isDryRun) {
            DB::table($table)->where('id', $id)->update([$column => json_encode($newPaths)]);
        }
    }
}
