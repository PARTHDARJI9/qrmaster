<?php

namespace App\Http\Controllers;

use App\Models\QRCode as QRCodeModel;
use App\Services\QR\QRExportService;
use App\Services\QR\QRDestinationManager;
use App\Services\QR\QRGeneratorService;
use Illuminate\Http\RedirectResponse;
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
     * Show the complete QR Code Management Library.
     */
    public function library(): View
    {
        return view('qr.library');
    }

    /**
     * Download the specified QR code in requested format (png, svg, jpg, pdf, or eps).
     */
    public function downloadFile(QRCodeModel $qrCode, string $format = 'svg', ?QRExportService $exportService = null): Response|StreamedResponse
    {
        $format = strtolower($format);
        $exportService = $exportService ?? app(QRExportService::class);
        $filename = "{$qrCode->public_id}.{$format}";

        if ($format === 'eps') {
            $epsContent = $this->generatorService->generateEps($qrCode->getEffectivePayload());

            return response($epsContent, 200, [
                'Content-Type' => 'application/postscript',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]);
        }

        $export = $exportService->exportSingle($qrCode, $format);

        return response($export['content'], 200, [
            'Content-Type' => $export['mime'],
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Update the destination URL of a dynamic QR code.
     */
    public function updateDestination(Request $request, QRCodeModel $qrCode, QRDestinationManager $destinationManager): RedirectResponse
    {
        $validated = $request->validate([
            'destination_url' => ['required', 'url', 'max:2048'],
        ]);

        $destinationManager->updateDestination($qrCode, $validated['destination_url']);

        return back()->with('success', 'Destination URL updated successfully.');
    }

    /**
     * Update lifecycle status of a QR code (active, paused, archived).
     */
    public function updateStatus(Request $request, QRCodeModel $qrCode): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,paused,archived'],
        ]);

        $qrCode->update(['status' => $validated['status']]);

        return back()->with('success', "QR code status changed to {$validated['status']}.");
    }
}
