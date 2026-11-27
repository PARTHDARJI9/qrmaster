<?php

namespace App\Http\Controllers;

use App\Models\QRCode as QRCodeModel;
use App\Services\QR\QRGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QRStudioController extends Controller
{
    public function __construct(protected QRGeneratorService $generatorService)
    {
    }

    /**
     * Show the 5-step QR Code creation wizard.
     */
    public function create(): View
    {
        return view('qr.create');
    }

    /**
     * Download the specified QR code in requested format (svg or eps).
     */
    public function downloadFile(QRCodeModel $qrCode, string $format = 'svg'): Response|StreamedResponse
    {
        $filename = "{$qrCode->public_id}.{$format}";

        if ($format === 'eps') {
            $epsContent = $this->generatorService->generateEps($qrCode->getEffectivePayload());

            return response($epsContent, 200, [
                'Content-Type' => 'application/postscript',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        // Default: Vector SVG
        $svgContent = $this->generatorService->generateForModel($qrCode);

        return response($svgContent, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
