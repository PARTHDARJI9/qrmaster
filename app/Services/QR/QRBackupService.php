<?php

namespace App\Services\QR;

use App\Models\QRCategory;
use App\Models\QRCode as QRCodeModel;
use App\Models\QRDesign;
use App\Models\QRFolder;
use App\Models\QRRedirectHistory;
use App\Models\QRScan;
use App\Models\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use ZipArchive;

class QRBackupService
{
    /**
     * Generate a complete, standalone backup ZIP archive of all QR codes, designs, analytics, and uploaded files.
     *
     * @return array{path: string, filename: string, size: int, relative_path: string}
     */
    public function generateBackupArchive(): array
    {
        $disk = Storage::disk('local');
        $backupDir = 'backups';
        $disk->makeDirectory($backupDir);

        $timestamp = now()->format('Y-m-d_His');
        $filename = "qrmaster-backup-{$timestamp}.zip";
        $relativePath = "{$backupDir}/{$filename}";
        $fullPath = $disk->path($relativePath);
        $dir = dirname($fullPath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        // Build data payloads
        $data = $this->collectBackupData();

        $zip = new ZipArchive();
        if ($zip->open($fullPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Unable to create backup archive at: {$fullPath}");
        }

        // Add Manifest & Metadata
        $manifest = [
            'app' => 'QRMASTER Personal Studio',
            'version' => '1.0.0',
            'exported_at' => now()->toIso8601String(),
            'counts' => [
                'qr_codes' => count($data['qr_codes']),
                'designs' => count($data['designs']),
                'folders' => count($data['folders']),
                'categories' => count($data['categories']),
                'scans' => count($data['scans']),
                'redirect_histories' => count($data['redirect_histories']),
                'uploaded_files' => count($data['uploaded_files']),
            ],
        ];
        $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // Add Data Tables JSON
        $zip->addFromString('data/qr_codes.json', json_encode($data['qr_codes'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->addFromString('data/designs.json', json_encode($data['designs'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->addFromString('data/folders.json', json_encode($data['folders'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->addFromString('data/categories.json', json_encode($data['categories'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->addFromString('data/scans.json', json_encode($data['scans'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->addFromString('data/redirect_histories.json', json_encode($data['redirect_histories'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->addFromString('data/uploaded_files.json', json_encode($data['uploaded_files'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        // Add physical uploaded files
        foreach ($data['uploaded_files'] as $fileMeta) {
            $storagePath = $fileMeta['file_path'] ?? null;
            if ($storagePath && Storage::disk('local')->exists($storagePath)) {
                $fileContents = Storage::disk('local')->get($storagePath);
                $zip->addFromString('files/' . basename($storagePath), $fileContents);
            }
        }

        $zip->close();

        return [
            'path' => $fullPath,
            'relative_path' => $relativePath,
            'filename' => $filename,
            'size' => (int) @filesize($fullPath),
        ];
    }

    /**
     * Export complete database contents as a formatted JSON document.
     */
    public function exportJsonDump(): string
    {
        $data = $this->collectBackupData();
        $data['manifest'] = [
            'app' => 'QRMASTER',
            'exported_at' => now()->toIso8601String(),
        ];

        return (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Collect all database records across QRMASTER modules.
     *
     * @return array<string, mixed>
     */
    protected function collectBackupData(): array
    {
        return [
            'qr_codes' => QRCodeModel::withTrashed()->with(['design', 'folder', 'category'])->get()->toArray(),
            'designs' => QRDesign::all()->toArray(),
            'folders' => QRFolder::all()->toArray(),
            'categories' => QRCategory::all()->toArray(),
            'scans' => QRScan::all()->toArray(),
            'redirect_histories' => QRRedirectHistory::all()->toArray(),
            'uploaded_files' => UploadedFile::all()->toArray(),
        ];
    }
}
