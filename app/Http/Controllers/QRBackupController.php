<?php

namespace App\Http\Controllers;

use App\Services\QR\QRBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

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

    /**
     * Restore QR codes, designs, folders, and scan logs from an exported JSON backup file.
     */
    public function restoreJson(Request $request, QRBackupService $backupService): RedirectResponse
    {
        $request->validate([
            'backup_file' => ['required', 'file', 'max:20480'],
        ]);

        try {
            $contents = file_get_contents($request->file('backup_file')->getRealPath());
            $stats = $backupService->restoreFromJson((string) $contents);

            return back()->with('success', sprintf(
                'Restored %d QR codes and %d scan records cleanly (all /r/{code} URLs & counts preserved).',
                $stats['qr_codes'],
                $stats['scans']
            ));
        } catch (Throwable $e) {
            return back()->with('error', 'Backup restore failed: ' . $e->getMessage());
        }
    }
}
