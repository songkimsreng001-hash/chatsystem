<?php

namespace Tests\Feature;

use App\Http\Controllers\API\BackupController;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupControllerTest extends TestCase
{
    public function test_it_lists_downloads_and_deletes_backups(): void
    {
        Storage::fake('local');
        config([
            'backup.backup.destination.disks' => ['local'],
            'backup.backup.name' => 'TestBackups',
        ]);

        Storage::disk('local')->put('TestBackups/first.zip', 'backup-data');

        $controller = app(BackupController::class);

        $list = $controller->getBackups();
        $this->assertSame(200, $list->getStatusCode());
        $listData = json_decode($list->getContent(), true);
        $this->assertSame(1, $listData['total_backups']);
        $this->assertSame('first.zip', $listData['backups'][0]['filename']);

        $download = $controller->downloadBackup('first.zip');
        $this->assertSame(200, $download->getStatusCode());

        $delete = $controller->deleteBackup('first.zip');
        $this->assertSame(200, $delete->getStatusCode());
        Storage::disk('local')->assertMissing('TestBackups/first.zip');
    }

    public function test_it_rejects_non_zip_and_missing_backup_files(): void
    {
        Storage::fake('local');
        config(['backup.backup.name' => 'TestBackups']);

        Storage::disk('local')->put('TestBackups/first.txt', 'not-a-backup');
        $controller = app(BackupController::class);

        $nonZip = $controller->downloadBackup('first.txt');
        $this->assertSame(400, $nonZip->getStatusCode());

        $invalid = $controller->downloadBackup('../first.txt');
        $this->assertSame(400, $invalid->getStatusCode());

        $traversal = $controller->deleteBackup('..\\first.zip');
        $this->assertSame(400, $traversal->getStatusCode());

        $missing = $controller->deleteBackup('missing.zip');
        $this->assertSame(404, $missing->getStatusCode());
    }
}
