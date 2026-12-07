<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Admin\DatabaseBackupService;
use App\Services\Admin\DatabaseImportService;
use Illuminate\Http\Request;

/**
 * Database management: PostgreSQL backups stored on Backblaze B2.
 * Manual backup/restore only — there is no automatic backup feature.
 */
class DatabaseController extends Controller
{
    public function __construct(
        protected DatabaseBackupService $backupService,
        protected DatabaseImportService $importService
    ) {
        $this->middleware(function ($request, $next) {
            $admin = \Illuminate\Support\Facades\Auth::guard('admin')->user();

            if ($admin->isSuperAdmin()) {
                return $next($request);
            }

            if (!$admin->hasPermission('manage-backups')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak. Anda tidak memiliki izin untuk mengelola database.'
                ], 403);
            }

            return $next($request);
        });
    }

    public function index()
    {
        $backups = $this->backupService->getBackups();
        $stats = $this->backupService->getStats();

        return response()->json(compact('backups', 'stats'));
    }

    public function getBackupsList()
    {
        return response()->json([
            'backups' => $this->backupService->getBackups(),
            'stats' => $this->backupService->getStats(),
        ]);
    }

    public function backupCreate()
    {
        try {
            $result = $this->backupService->create();

            return response()->json([
                'success' => true,
                'message' => 'Backup berhasil dibuat dan disimpan di Backblaze B2: ' . $result['filename'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat backup: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function backupDownload($filename)
    {
        try {
            return redirect()->away($this->backupService->downloadUrl($filename));
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    public function backupDestroy($filename)
    {
        try {
            $this->backupService->delete($filename);

            return response()->json([
                'success' => true,
                'message' => 'Backup berhasil dihapus dari B2.',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Restore from an uploaded PostgreSQL custom-format dump (.dump/.backup).
     */
    public function restoreStore(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:512000',
        ]);

        try {
            $result = $this->importService->restoreUploaded($request->file('file'));

            return response()->json([
                'success' => true,
                'message' => "Database berhasil di-restore. Safety backup tersimpan di B2: {$result['safety_backup']}",
            ]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal restore database: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Restore directly from a backup object already in B2.
     */
    public function restoreFromBackup($filename)
    {
        try {
            $result = $this->importService->restoreFromBackup($filename);

            return response()->json([
                'success' => true,
                'message' => "Database berhasil di-restore dari {$filename}. Safety backup: {$result['safety_backup']}",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal restore database: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Backup retention settings (manual backup only — no schedule).
     */
    public function getSettings()
    {
        return response()->json([
            'max_files' => (int) Setting::getValue('backup_max_files', 10),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $request->validate([
            'max_files' => 'required|integer|min:1|max:100',
        ]);

        Setting::setValue('backup_max_files', $request->integer('max_files'), 'integer');

        \App\Models\ActivityLog::log('settings', 'Mengubah pengaturan retensi backup');

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan retensi backup berhasil disimpan.',
        ]);
    }
}
