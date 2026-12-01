<?php

namespace App\Http\Controllers;

use App\Models\QRCode as QRCodeModel;
use App\Services\QR\QRExportService;
use App\Services\QR\QRDestinationManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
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
     * Open an existing QR Code inside the Studio Wizard for full content & design editing.
     */
    public function edit(QRCodeModel $qrCode): View
    {
        return view('qr.create', ['editingQrCode' => $qrCode]);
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

    /**
     * Update comprehensive lifecycle settings (scan limits, expiration, password protection).
     */
    public function updateLifecycle(Request $request, QRCodeModel $qrCode): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,paused,archived'],
            'scan_limit' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'password' => ['nullable', 'string', 'min:4', 'max:64'],
            'remove_password' => ['nullable', 'boolean'],
        ]);

        $updates = [
            'status' => $validated['status'],
            'scan_limit' => $validated['scan_limit'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
        ];

        if ($request->boolean('remove_password')) {
            $updates['password_hash'] = null;
        } elseif (! empty($validated['password'])) {
            $updates['password_hash'] = Hash::make($validated['password']);
        }

        $qrCode->update($updates);

        return back()->with('success', 'Lifecycle settings updated successfully.');
    }

    /**
     * Retrieve destination URL audit trail history for a QR code.
     */
    public function history(QRCodeModel $qrCode, QRDestinationManager $destinationManager): JsonResponse
    {
        $history = $destinationManager->getHistory($qrCode);

        return response()->json([
            'qr_code' => [
                'id' => $qrCode->id,
                'public_id' => $qrCode->public_id,
                'current_destination' => $qrCode->destination_url,
            ],
            'history' => $history,
        ]);
    }

    /**
     * Rollback QR code destination to a specific audit trail history state.
     */
    public function rollback(Request $request, QRCodeModel $qrCode, int $historyId, QRDestinationManager $destinationManager): RedirectResponse
    {
        $destinationManager->rollbackDestination($qrCode, $historyId);

        return back()->with('success', 'Destination URL rolled back successfully.');
    }
}
