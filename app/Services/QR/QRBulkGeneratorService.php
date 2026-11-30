<?php

namespace App\Services\QR;

use App\Models\QRCode;
use App\Models\QRDesign;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use ZipArchive;

class QRBulkGeneratorService
{
    public function __construct(
        protected QRGeneratorService $generatorService,
        protected QRPayloadBuilder $payloadBuilder
    ) {
    }

    /**
     * Parse raw lines or CSV content into structured and validated rows.
     *
     * @return list<array{
     *     index: int,
     *     name: string,
     *     payload: string,
     *     type: string,
     *     mode: string,
     *     is_valid: bool,
     *     error: ?string
     * }>
     */
    public function parseInput(string $rawInput, string $defaultMode = 'dynamic', string $defaultType = 'url'): array
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($rawInput));
        $parsed = [];
        $index = 1;

        // Check if first line is a CSV header
        $firstLine = strtolower(trim($lines[0] ?? ''));
        $hasHeader = str_contains($firstLine, 'name') || str_contains($firstLine, 'url') || str_contains($firstLine, 'payload');
        $startIdx = $hasHeader ? 1 : 0;

        for ($i = $startIdx; $i < count($lines); $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }

            // CSV or comma separated
            $parts = str_getcsv($line);

            $name = '';
            $payload = '';
            $type = $defaultType;
            $mode = $defaultMode;

            if (count($parts) >= 2) {
                $name = trim($parts[0]);
                $payload = trim($parts[1]);
                $type = isset($parts[2]) && trim($parts[2]) !== '' ? strtolower(trim($parts[2])) : $defaultType;
                $mode = isset($parts[3]) && trim($parts[3]) !== '' ? strtolower(trim($parts[3])) : $defaultMode;
            } else {
                $payload = trim($parts[0]);
                $name = 'QR Code #' . $index;
            }

            // Validation
            $isValid = true;
            $error = null;

            if (empty($payload)) {
                $isValid = false;
                $error = 'Payload or URL cannot be empty.';
            } elseif ($type === 'url') {
                if (! filter_var($payload, FILTER_VALIDATE_URL) || (! str_starts_with($payload, 'http://') && ! str_starts_with($payload, 'https://'))) {
                    if (! str_contains($payload, '.') || ! filter_var('https://' . $payload, FILTER_VALIDATE_URL)) {
                        $isValid = false;
                        $error = 'Invalid destination URL format.';
                    } else {
                        $payload = 'https://' . $payload;
                    }
                }
            }

            if (! in_array($mode, ['static', 'dynamic'], true)) {
                $mode = 'dynamic';
            }

            $parsed[] = [
                'index' => $index++,
                'name' => $name,
                'payload' => $payload,
                'type' => $type,
                'mode' => $mode,
                'is_valid' => $isValid,
                'error' => $error,
            ];
        }

        return $parsed;
    }

    /**
     * Generate batch of QR codes in database with uniform design options.
     *
     * @param  list<array{name: string, payload: string, type: string, mode: string}>  $items
     * @param  array<string, mixed>  $designOptions
     * @return array{
     *     created: Collection<int, QRCode>,
     *     count: int
     * }
     */
    public function generateBatch(
        array $items,
        array $designOptions = [],
        ?int $folderId = null,
        ?int $categoryId = null
    ): array {
        $created = collect();

        foreach ($items as $item) {
            $isDynamic = ($item['mode'] ?? 'dynamic') === 'dynamic';
            $payload = $item['payload'];

            $qrCode = QRCode::create([
                'name' => $item['name'] ?? 'Bulk QR',
                'type' => $item['type'] ?? 'url',
                'mode' => $isDynamic ? 'dynamic' : 'static',
                'destination_url' => $isDynamic ? $payload : null,
                'content_payload' => $isDynamic ? null : $payload,
                'status' => 'active',
                'scan_count' => 0,
                'folder_id' => $folderId,
                'category_id' => $categoryId,
            ]);

            // Save design if custom options are specified
            if (! empty($designOptions)) {
                $design = QRDesign::create(array_merge([
                    'qr_code_id' => $qrCode->id,
                    'foreground_color' => '#1e293b',
                    'background_color' => '#ffffff',
                    'module_shape' => 'square',
                    'eye_shape' => 'square',
                ], $designOptions));

                $qrCode->design_id = $design->id;
                $qrCode->save();
            }

            // Generate SVG and store to public disk
            try {
                $svg = $this->generatorService->generateForModel($qrCode);
                $storagePath = "qrmaster/qrcodes/{$qrCode->public_id}.svg";
                Storage::disk('public')->put($storagePath, $svg);
                $qrCode->update(['file_path' => $storagePath, 'format' => 'svg']);
            } catch (\Throwable) {
                // Ignore storage error
            }

            $created->push($qrCode);
        }

        return [
            'created' => $created,
            'count' => $created->count(),
        ];
    }

    /**
     * Create a ZIP archive containing all generated vector SVGs and an index CSV manifest.
     *
     * @param  Collection<int, QRCode>|list<QRCode>  $qrCodes
     * @return string Absolute file path to the generated ZIP archive.
     */
    public function createZipArchive(iterable $qrCodes): string
    {
        $disk = Storage::disk('local');
        if (! $disk->exists('temp_zips')) {
            $disk->makeDirectory('temp_zips');
        }

        $zipDir = $disk->path('temp_zips');
        $zipFilename = 'qrmaster_batch_' . date('Ymd_His') . '_' . Str::random(6) . '.zip';
        $zipPath = $zipDir . DIRECTORY_SEPARATOR . $zipFilename;

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new InvalidArgumentException("Unable to create ZIP archive at '{$zipPath}'.");
        }

        // CSV Manifest
        $manifestLines = ["Name,Mode,Type,Public ID,Scan URL,Destination URL,Created At"];

        foreach ($qrCodes as $qr) {
            $safeName = Str::slug($qr->name) ?: 'qr';
            $filename = "{$safeName}-{$qr->public_id}.svg";

            try {
                $svg = $this->generatorService->generateForModel($qr);
                $zip->addFromString($filename, $svg);
            } catch (\Throwable) {
                // Fallback basic SVG
                $svg = $this->generatorService->generateSvg($qr->getEffectivePayload());
                $zip->addFromString($filename, $svg);
            }

            $manifestLines[] = sprintf(
                '"%s","%s","%s","%s","%s","%s","%s"',
                addslashes($qr->name),
                $qr->mode,
                $qr->type,
                $qr->public_id,
                $qr->redirect_url,
                $qr->destination_url ?? $qr->content_payload,
                $qr->created_at->toDateTimeString()
            );
        }

        $zip->addFromString('manifest.csv', implode("\n", $manifestLines));
        $zip->close();

        return $zipPath;
    }
}
