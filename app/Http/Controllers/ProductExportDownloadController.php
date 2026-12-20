<?php

namespace App\Http\Controllers;

use App\Filament\Pages\ManageDataFiles;
use App\Services\ProductTransferService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ProductExportDownloadController extends Controller
{
    public function __invoke(string $file, ProductTransferService $transfers): BinaryFileResponse
    {
        abort_unless(ManageDataFiles::canAccess(), 403);
        $path = $transfers->downloadableExport($file, verify: true);
        abort_if($path === null, 404);

        return response()->download($path, $file, ['Cache-Control' => 'private, no-store']);
    }
}
