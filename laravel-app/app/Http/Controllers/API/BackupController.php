<?php

namespace App\Http\Controllers\API;

use App\Jobs\CreateBackupJob;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Throwable;

class BackupController extends Controller
{
    private $disk;

    private $folder;

    public function __construct()
    {
        $diskName = config('backup.backup.destination.disks.0');
        $diskName = is_string($diskName) && $diskName !== '' ? $diskName : 'local';
        $this->disk = Storage::disk($diskName);
        $folder = config('backup.backup.name');
        $this->folder = is_string($folder) && $folder !== '' ? $folder : 'laravel-backup';
    }

    public function createBackup()
    {
        CreateBackupJob::dispatch();
        return response([
            'message' => 'Backup process started.'
        ], 202);
    }

    public function getBackups()
    {
        $backups = [];
        $total_backups = 0;
        $total_size = 0;

        try {
            if (!$this->disk->directoryExists($this->folder)) {
                return response([
                    'backups' => [],
                    'total_backups' => 0,
                    'total_size' => 0,
                    'total_size_human' => '0 B',
                ], 200);
            }

            $files = $this->disk->files($this->folder);

            foreach ($files as $file) {
                $filename = basename($file);
                $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                if ($extension !== 'zip') {
                    continue;
                }
                $size = $this->disk->size($file);
                $size_human = $this->formatBytes($size);
                $date = $this->disk->lastModified($file);
                $date_human = date('Y-m-d H:i:s', $date);

                $total_backups++;
                $total_size += $size;

                $backups[] = [
                    'filename' => $filename,
                    'size' => $size,
                    'date' => $date,
                    'size_human' => $size_human,
                    'date_human' => $date_human,
                ];
            }
            usort($backups, fn($a, $b) => $b['date'] <=> $a['date']);
        } catch (Throwable $e) {
            return response([
                'message' => 'Failed to retrieve backups'
            ], 500);
        }

        return response([
            'backups' => $backups,
            'total_backups' => $total_backups,
            'total_size' => $total_size,
            'total_size_human' => $this->formatBytes($total_size),
        ], 200);
    }

    public function downloadBackup($filename)
    {
        $filename = $this->validateZipFilename($filename);
        if ($filename === null) {
            return response([
                'message' => 'Invalid backup file.'
            ], 400);
        }

        $path = $this->folder . '/' . $filename;

        try {
            if (!$this->disk->exists($path)) {
                return response([
                    'message' => 'Backup file not found.'
                ], 404);
            }

            return $this->disk->download($path, $filename);
        } catch (Throwable $e) {
            return response([
                'message' => 'Failed to download backup file.'
            ], 500);
        }
    }

    public function deleteBackup($filename)
    {
        $filename = $this->validateZipFilename($filename);
        if ($filename === null) {
            return response([
                'message' => 'Invalid backup file.'
            ], 400);
        }

        $path = $this->folder . '/' . $filename;

        try {
            if (!$this->disk->exists($path)) {
                return response([
                    'message' => 'Backup file not found.'
                ], 404);
            }

            $this->disk->delete($path);
        } catch (Throwable $e) {
            return response([
                'message' => 'Failed to delete backup file.',
            ], 500);
        }

        return response([
            'message' => 'Backup deleted successfully.'
        ], 200);
    }

    private function validateZipFilename($filename)
    {
        if (!is_string($filename) || $filename === '' || str_contains($filename, '/') || str_contains($filename, '\\')) {
            return null;
        }

        if (strtolower(pathinfo($filename, PATHINFO_EXTENSION)) !== 'zip') {
            return null;
        }

        return $filename;
    }

    private function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $bytes = max((float) $bytes, 0);
        $pow = floor(($bytes > 0 ? log($bytes) : 0) / log(1024));
        $pow = min((int) $pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
