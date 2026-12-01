<?php

namespace App\Services\QR;

use App\Models\QRCategory;
use App\Models\QRCode as QRCodeModel;
use App\Models\QRCodeContent;
use App\Models\QRDesign;
use App\Models\QRFolder;
use App\Models\QRRedirectHistory;
use App\Models\QRScan;
use App\Models\UploadedFile;
use Illuminate\Support\Facades\DB;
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
            'qr_codes' => QRCodeModel::withTrashed()->with(['design', 'folder', 'category', 'content'])->get()->toArray(),
            'designs' => QRDesign::all()->toArray(),
            'folders' => QRFolder::all()->toArray(),
            'categories' => QRCategory::all()->toArray(),
            'scans' => QRScan::all()->toArray(),
            'redirect_histories' => QRRedirectHistory::all()->toArray(),
            'uploaded_files' => UploadedFile::all()->toArray(),
        ];
    }

    /**
     * Restore QR codes, designs, folders, categories, and scan logs from a JSON backup dump,
     * preserving exact public_id (/r/{public_id}) links and scan counts.
     *
     * @return array{qr_codes: int, scans: int, folders: int, categories: int}
     */
    public function restoreFromJson(string $jsonContent): array
    {
        $payload = json_decode($jsonContent, true);
        if (! is_array($payload) || ! isset($payload['qr_codes']) || ! is_array($payload['qr_codes'])) {
            throw new RuntimeException('Invalid QRMASTER backup JSON format.');
        }

        return DB::transaction(function () use ($payload): array {
            $folderIdMap = [];
            foreach ($payload['folders'] ?? [] as $folderData) {
                $oldId = $folderData['id'] ?? null;
                $slug = $folderData['slug'] ?? \Illuminate\Support\Str::slug((string) ($folderData['name'] ?? 'folder'));
                $folder = QRFolder::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $folderData['name'] ?? 'Folder',
                        'color' => $folderData['color'] ?? '#2563eb',
                        'icon' => $folderData['icon'] ?? 'bi-folder',
                    ]
                );
                if ($oldId !== null) {
                    $folderIdMap[(int) $oldId] = $folder->id;
                }
            }

            $categoryIdMap = [];
            foreach ($payload['categories'] ?? [] as $catData) {
                $oldId = $catData['id'] ?? null;
                $slug = $catData['slug'] ?? \Illuminate\Support\Str::slug((string) ($catData['name'] ?? 'category'));
                $category = QRCategory::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $catData['name'] ?? 'Category',
                        'color' => $catData['color'] ?? '#2563eb',
                        'icon' => $catData['icon'] ?? 'bi-tag',
                        'description' => $catData['description'] ?? null,
                    ]
                );
                if ($oldId !== null) {
                    $categoryIdMap[(int) $oldId] = $category->id;
                }
            }

            $designsById = [];
            foreach ($payload['designs'] ?? [] as $designData) {
                if (isset($designData['id'])) {
                    $designsById[(int) $designData['id']] = $designData;
                }
            }

            $qrIdMap = [];
            $restoredQrCount = 0;

            foreach ($payload['qr_codes'] as $qrData) {
                $oldQrId = $qrData['id'] ?? null;
                $publicId = trim((string) ($qrData['public_id'] ?? ''));
                if ($publicId === '') {
                    continue;
                }

                $mappedFolderId = isset($qrData['folder_id']) ? ($folderIdMap[(int) $qrData['folder_id']] ?? null) : null;
                $mappedCategoryId = isset($qrData['category_id']) ? ($categoryIdMap[(int) $qrData['category_id']] ?? null) : null;

                $qr = QRCodeModel::withTrashed()->updateOrCreate(
                    ['public_id' => $publicId],
                    [
                        'uuid' => $qrData['uuid'] ?? (string) \Illuminate\Support\Str::uuid(),
                        'name' => $qrData['name'] ?? 'Restored QR',
                        'type' => $qrData['type'] ?? 'url',
                        'mode' => $qrData['mode'] ?? 'dynamic',
                        'destination_url' => $qrData['destination_url'] ?? null,
                        'content_payload' => $qrData['content_payload'] ?? null,
                        'status' => $qrData['status'] ?? 'active',
                        'scan_count' => (int) ($qrData['scan_count'] ?? 0),
                        'scan_limit' => $qrData['scan_limit'] ?? null,
                        'expires_at' => $qrData['expires_at'] ?? null,
                        'category_id' => $mappedCategoryId,
                        'folder_id' => $mappedFolderId,
                        'is_favorite' => (bool) ($qrData['is_favorite'] ?? false),
                        'format' => $qrData['format'] ?? 'svg',
                    ]
                );

                if (empty($qrData['deleted_at']) && $qr->trashed()) {
                    $qr->restore();
                }

                // Restore visual design
                $designPayload = $qrData['design'] ?? ($designsById[(int) ($qrData['design_id'] ?? 0)] ?? null);
                if (is_array($designPayload)) {
                    $design = QRDesign::updateOrCreate(
                        ['qr_code_id' => $qr->id],
                        [
                            'foreground_color' => $designPayload['foreground_color'] ?? '#1e293b',
                            'background_color' => $designPayload['background_color'] ?? '#ffffff',
                            'transparent_bg' => (bool) ($designPayload['transparent_bg'] ?? false),
                            'gradient_type' => $designPayload['gradient_type'] ?? null,
                            'gradient_start' => $designPayload['gradient_start'] ?? null,
                            'gradient_end' => $designPayload['gradient_end'] ?? null,
                            'module_shape' => $designPayload['module_shape'] ?? 'square',
                            'eye_shape' => $designPayload['eye_shape'] ?? 'square',
                            'eye_color' => $designPayload['eye_color'] ?? null,
                            'logo_size_percent' => (int) ($designPayload['logo_size_percent'] ?? 20),
                            'frame_type' => $designPayload['frame_type'] ?? 'none',
                            'frame_text' => $designPayload['frame_text'] ?? null,
                            'frame_color' => $designPayload['frame_color'] ?? null,
                            'frame_bg_color' => $designPayload['frame_bg_color'] ?? null,
                            'frame_font' => $designPayload['frame_font'] ?? null,
                            'error_correction' => $designPayload['error_correction'] ?? 'M',
                            'margin' => (int) ($designPayload['margin'] ?? 2),
                        ]
                    );
                    if ((int) $qr->design_id !== (int) $design->id) {
                        $qr->update(['design_id' => $design->id]);
                    }
                }

                // Restore structured content fields if exported
                if (! empty($qrData['content']) && is_array($qrData['content'])) {
                    QRCodeContent::updateOrCreate(
                        ['qr_code_id' => $qr->id],
                        [
                            'content_type' => $qrData['content']['content_type'] ?? ($qr->type ?? 'url'),
                            'fields' => $qrData['content']['fields'] ?? [],
                            'formatted_payload' => $qrData['content']['formatted_payload'] ?? $qr->content_payload,
                        ]
                    );
                }

                if ($oldQrId !== null) {
                    $qrIdMap[(int) $oldQrId] = $qr->id;
                }
                ++$restoredQrCount;
            }

            // Restore individual scan events without duplicating existing timestamps+hashes
            $restoredScanCount = 0;
            foreach ($payload['scans'] ?? [] as $scanData) {
                $targetQrId = isset($scanData['qr_code_id']) ? ($qrIdMap[(int) $scanData['qr_code_id']] ?? null) : null;
                if (! $targetQrId || empty($scanData['scanned_at']) || empty($scanData['visitor_hash'])) {
                    continue;
                }

                $exists = QRScan::where('qr_code_id', $targetQrId)
                    ->where('visitor_hash', $scanData['visitor_hash'])
                    ->where('scanned_at', $scanData['scanned_at'])
                    ->exists();

                if (! $exists) {
                    QRScan::create([
                        'qr_code_id' => $targetQrId,
                        'scanned_at' => $scanData['scanned_at'],
                        'visitor_hash' => $scanData['visitor_hash'],
                        'ip_hash' => $scanData['ip_hash'] ?? '',
                        'device_category' => $scanData['device_category'] ?? 'other',
                        'device_family' => $scanData['device_family'] ?? null,
                        'browser' => $scanData['browser'] ?? 'Unknown',
                        'os' => $scanData['os'] ?? 'Unknown',
                        'country_code' => $scanData['country_code'] ?? null,
                        'region' => $scanData['region'] ?? null,
                        'city' => $scanData['city'] ?? null,
                        'referrer_domain' => $scanData['referrer_domain'] ?? null,
                        'is_unique' => (bool) ($scanData['is_unique'] ?? false),
                    ]);
                    ++$restoredScanCount;
                }
            }

            foreach ($payload['redirect_histories'] ?? [] as $histData) {
                $targetQrId = isset($histData['qr_code_id']) ? ($qrIdMap[(int) $histData['qr_code_id']] ?? null) : null;
                if (! $targetQrId) {
                    continue;
                }
                QRRedirectHistory::firstOrCreate(
                    [
                        'qr_code_id' => $targetQrId,
                        'new_url' => $histData['new_url'] ?? '',
                        'created_at' => $histData['created_at'] ?? now(),
                    ],
                    [
                        'old_url' => $histData['old_url'] ?? null,
                        'change_note' => $histData['change_note'] ?? 'Restored from backup',
                    ]
                );
            }

            return [
                'qr_codes' => $restoredQrCount,
                'scans' => $restoredScanCount,
                'folders' => count($folderIdMap),
                'categories' => count($categoryIdMap),
            ];
        });
    }
}
