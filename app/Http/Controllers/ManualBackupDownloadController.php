<?php

namespace App\Http\Controllers;

use App\Filament\Pages\ManageDataFiles;
use App\Services\BackupHistory;
use App\Services\ProductTransferService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ManualBackupDownloadController extends Controller
{
    public function __invoke(string $file, BackupHistory $history, ProductTransferService $files): BinaryFileResponse
    {
        abort_unless(ManageDataFiles::canAccess(), 403);
        $record = $history->all()[$file] ?? null;
        $path = $files->privateFile('backup', $file);
        abort_unless($record && $record['status'] === 'completed' && $path && filesize($path) === $record['bytes'], 404);

        return response()->download($path, $file, ['Cache-Control' => 'private, no-store']);
    }
}
