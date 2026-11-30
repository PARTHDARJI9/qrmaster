<?php

namespace App\Http\Controllers;

use App\Services\QR\QRBackupService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QRBackupController extends Controller
{
    /**
     * Download a complete ZIP archive backup of all QR codes, designs, scans, and files.
     */
    public function downloadZip(QRBackupService $backupService): StreamedResponse
    {
        $archive = $backupService->generateBackupArchive();

        return Storage::disk('local')->download($archive['relative_path'], $archive['filename'], [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Download a plain JSON database export.
     */
    public function downloadJson(QRBackupService $backupService): Response
    {
        $json = $backupService->exportJsonDump();
        $filename = 'qrmaster-export-' . now()->format('Y-m-d_His') . '.json';

        return response($json, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
