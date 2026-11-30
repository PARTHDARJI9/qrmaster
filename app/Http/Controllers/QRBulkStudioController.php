<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QRBulkStudioController extends Controller
{
    /**
     * Show the Bulk QR Code Generation Studio.
     */
    public function index(): View
    {
        return view('qr.bulk');
    }

    /**
     * Download the packaged ZIP archive of generated QR codes.
     */
    public function downloadZip(Request $request): StreamedResponse
    {
        $filename = basename($request->query('filename', ''));
        $disk = Storage::disk('local');
        $relativePath = 'temp_zips/' . $filename;

        if (empty($filename) || ! $disk->exists($relativePath)) {
            abort(404, 'ZIP archive expired or not found.');
        }

        return $disk->download($relativePath, $filename, [
            'Content-Type' => 'application/zip',
        ]);
    }
}
