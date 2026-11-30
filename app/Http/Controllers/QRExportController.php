<?php

namespace App\Http\Controllers;

use App\Models\QRCode as QRCodeModel;
use App\Services\QR\QRExportService;
use App\Services\QR\QRGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class QRExportController extends Controller
{
    public function __construct(
        protected QRExportService $exportService,
        protected QRGeneratorService $generatorService
    ) {}

    /**
     * Display the Download & Print Center studio for a specific QR code.
     */
    public function show(QRCodeModel $qrCode): View
    {
        $qrCode->load(['design', 'folder']);
        $svgPreview = $this->generatorService->generateForModel($qrCode, ['size' => 320]);

        return view('qr.export.index', [
            'qrCode' => $qrCode,
            'svgPreview' => $svgPreview,
            'sizePresets' => QRExportService::SIZE_PRESETS,
            'paperSizes' => QRExportService::PAPER_SIZES,
            'gridLayouts' => QRExportService::GRID_LAYOUTS,
        ]);
    }

    /**
     * Download a single QR code in requested format (PNG, SVG, JPG, PDF).
     */
    public function download(Request $request, QRCodeModel $qrCode): Response
    {
        $validated = $request->validate([
            'format' => ['required', 'string', 'in:png,svg,jpg,jpeg,pdf'],
            'size' => ['nullable'],
            'transparent' => ['nullable', 'boolean'],
            'with_logo' => ['nullable', 'boolean'],
            'with_frame' => ['nullable', 'boolean'],
        ]);

        $export = $this->exportService->exportSingle(
            $qrCode,
            $validated['format'],
            [
                'size' => $validated['size'] ?? 'medium',
                'transparent' => $request->boolean('transparent', false),
                'with_logo' => $request->boolean('with_logo', true),
                'with_frame' => $request->boolean('with_frame', true),
            ]
        );

        return response($export['content'], 200, [
            'Content-Type' => $export['mime'],
            'Content-Disposition' => "attachment; filename=\"{$export['filename']}\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    /**
     * Download multi-QR print sheet PDF for stickers, table stands, badges.
     */
    public function downloadPrintSheet(Request $request, QRCodeModel $qrCode): Response
    {
        $validated = $request->validate([
            'paper_size' => ['nullable', 'string', 'in:a4,letter,a5'],
            'orientation' => ['nullable', 'string', 'in:portrait,landscape'],
            'grid' => ['nullable', 'string', 'in:1x1,2x2,2x3,3x4,4x6'],
            'copies' => ['nullable', 'integer', 'min:1', 'max:96'],
            'cut_lines' => ['nullable', 'boolean'],
            'show_label' => ['nullable', 'boolean'],
            'margin' => ['nullable', 'string', 'in:compact,standard,relaxed'],
            'alignment' => ['nullable', 'string', 'in:center,left,right'],
        ]);

        $pdfContent = $this->exportService->generatePrintSheet($qrCode, [
            'paper_size' => $validated['paper_size'] ?? 'a4',
            'orientation' => $validated['orientation'] ?? 'portrait',
            'grid' => $validated['grid'] ?? '2x3',
            'copies' => (int) ($validated['copies'] ?? 6),
            'cut_lines' => $request->boolean('cut_lines', true),
            'show_label' => $request->boolean('show_label', true),
            'margin' => $validated['margin'] ?? 'standard',
            'alignment' => $validated['alignment'] ?? 'center',
        ]);

        $filename = "print-sheet-{$qrCode->public_id}.pdf";

        return response($pdfContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }
}
