<?php

namespace App\Http\Controllers;

use App\Models\UploadedFile;
use App\Services\QR\QRFileStorageService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QRFileDeliveryController extends Controller
{
    public function __construct(protected QRFileStorageService $fileStorageService)
    {
    }

    /**
     * Serve or view the uploaded file inline (e.g. PDF viewer, Image preview).
     */
    public function serve(Request $request, string $uuid): StreamedResponse
    {
        $file = UploadedFile::where('uuid', $uuid)->firstOrFail();
        $asDownload = $request->boolean('download', false);

        return $this->fileStorageService->deliverFile($file, $asDownload);
    }

    /**
     * Force download the uploaded file attachment.
     */
    public function download(string $uuid): StreamedResponse
    {
        $file = UploadedFile::where('uuid', $uuid)->firstOrFail();

        return $this->fileStorageService->deliverFile($file, true);
    }
}
