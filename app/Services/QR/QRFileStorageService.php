<?php

namespace App\Services\QR;

use App\Models\QRCode;
use App\Models\UploadedFile;
use Illuminate\Http\UploadedFile as SymfonyUploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QRFileStorageService
{
    /**
     * Allowed MIME types and their typical extensions.
     *
     * @var array<string, list<string>>
     */
    protected array $allowedMimeTypes = [
        'application/pdf' => ['pdf'],
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'image/svg+xml' => ['svg'],
        'application/msword' => ['doc'],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
        'application/vnd.ms-excel' => ['xls'],
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['xlsx'],
        'text/plain' => ['txt'],
        'text/csv' => ['csv'],
    ];

    /**
     * Store an uploaded file securely for a file-based QR code.
     */
    public function storeFile(SymfonyUploadedFile $file, ?QRCode $qrCode = null, string $disk = 'public'): UploadedFile
    {
        $mime = $file->getMimeType() ?: $file->getClientMimeType();
        $ext = strtolower($file->getClientOriginalExtension());
        $originalName = $file->getClientOriginalName();
        $fileSize = $file->getSize();

        // 1. MIME & extension validation
        if (! $this->isAllowedMimeType($mime, $ext)) {
            throw new InvalidArgumentException("File type '{$mime}' (.{$ext}) is not permitted. Only PDF, Images, and Documents are allowed.");
        }

        // 2. Reject dangerous file extensions
        $dangerousExts = ['php', 'phtml', 'exe', 'bat', 'cmd', 'sh', 'py', 'js', 'html', 'htm', 'cgi', 'pl'];
        if (in_array($ext, $dangerousExts, true)) {
            throw new InvalidArgumentException("Unsafe executable extension '.{$ext}' is strictly prohibited.");
        }

        // 3. Size check (25 MB default)
        $maxBytes = config('qrmaster.files.max_bytes', 26214400); // 25 MB
        if ($fileSize > $maxBytes) {
            throw new InvalidArgumentException('File exceeds maximum allowed size of 25 MB.');
        }

        // 4. Compute SHA-256 digest
        $sha256 = hash_file('sha256', $file->getRealPath());

        // 5. Store file in date-partitioned storage directory
        $safeName = (string) Str::uuid() . '.' . $ext;
        $path = $file->storeAs('qrmaster/files/' . date('Y/m'), $safeName, $disk);

        // 6. Create database record
        return UploadedFile::create([
            'qr_code_id' => $qrCode?->id,
            'original_name' => $originalName,
            'storage_path' => $path,
            'disk' => $disk,
            'mime_type' => $mime,
            'file_size_bytes' => $fileSize,
            'sha256_hash' => $sha256,
            'download_count' => 0,
        ]);
    }

    /**
     * Verify whether a given MIME and extension is authorized.
     */
    public function isAllowedMimeType(string $mime, string $extension): bool
    {
        if (array_key_exists($mime, $this->allowedMimeTypes)) {
            return true;
        }

        // Fallback check against known safe extensions
        $safeExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'svg', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'csv'];

        return in_array(strtolower($extension), $safeExtensions, true);
    }

    /**
     * Stream or download the file to the client with secure headers.
     */
    public function deliverFile(UploadedFile $file, bool $asDownload = false): StreamedResponse
    {
        $disk = Storage::disk($file->disk);

        if (! $disk->exists($file->storage_path)) {
            abort(404, 'File not found on storage.');
        }

        // Atomically increment download counter
        $file->increment('download_count');

        $disposition = $asDownload ? 'attachment' : 'inline';
        $filename = addslashes($file->original_name);

        return response()->stream(function () use ($disk, $file) {
            $stream = $disk->readStream($file->storage_path);
            if ($stream) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $file->mime_type,
            'Content-Length' => $file->file_size_bytes,
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Delete an uploaded file and purge from disk.
     */
    public function deleteFile(UploadedFile $file): bool
    {
        $disk = Storage::disk($file->disk);

        if ($disk->exists($file->storage_path)) {
            $disk->delete($file->storage_path);
        }

        return (bool) $file->delete();
    }
}
