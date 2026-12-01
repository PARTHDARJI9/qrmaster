<?php

namespace App\Services\QR;

use App\Models\SecureDocument;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecureDocumentStorageService
{
    /**
     * Strictly allowed MIME types mapped to safe extensions.
     *
     * @var array<string, list<string>>
     */
    public const ALLOWED_MIMES = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
        'application/pdf' => ['pdf'],
        'text/plain' => ['txt'],
        'text/csv' => ['csv'],
        'application/msword' => ['doc'],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
        'application/vnd.ms-excel' => ['xls'],
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['xlsx'],
        'application/vnd.ms-powerpoint' => ['ppt'],
        'application/vnd.openxmlformats-officedocument.presentationml.presentation' => ['pptx'],
    ];

    /**
     * Extensions that must always be rejected regardless of reported MIME type.
     *
     * @var list<string>
     */
    public const DANGEROUS_EXTENSIONS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'exe', 'bat', 'cmd',
        'sh', 'bash', 'ps1', 'vbs', 'js', 'mjs', 'html', 'htm', 'xhtml',
        'svg', 'xml', 'cgi', 'pl', 'py', 'rb', 'jar', 'msi', 'dll', 'apk',
    ];

    /**
     * Allowed ports for URL import requests.
     *
     * @var list<int>
     */
    public const ALLOWED_PORTS = [80, 443];

    public function getPrivateDisk(): string
    {
        return (string) config('qrmaster.secure_sharing.disk', 'local');
    }

    public function getMaxUploadBytes(): int
    {
        return (int) config('qrmaster.secure_sharing.max_upload_bytes', 15 * 1024 * 1024);
    }

    /**
     * Option A: Store an uploaded personal image or document strictly in private storage.
     */
    public function storeUpload(UploadedFile $file, ?string $title = null, ?User $owner = null): SecureDocument
    {
        $realPath = $file->getRealPath() ?: $file->getPathname();
        if (empty($realPath) || ! file_exists($realPath)) {
            throw new InvalidArgumentException('Uploaded file could not be read.');
        }

        $fileSize = (int) $file->getSize();
        $this->assertValidSize($fileSize);

        $originalName = $this->sanitizeFilename((string) $file->getClientOriginalName());
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $this->assertSafeExtension($ext);

        $detectedMime = $this->detectRealMime($realPath);
        if (! $this->isMimeCompatibleWithExtension($detectedMime, $ext)) {
            throw new InvalidArgumentException("Unsupported or mismatched file type ('{$detectedMime}' / '.{$ext}').");
        }

        $sha256 = (string) hash_file('sha256', $realPath);
        $storageIdentifier = (string) Str::uuid();
        $disk = $this->getPrivateDisk();
        $directory = trim((string) config('qrmaster.secure_sharing.storage_prefix', 'secure-sharing'), '/') . '/' . date('Y/m');
        $storagePath = $file->storeAs($directory, "{$storageIdentifier}.{$ext}", $disk);

        if (! $storagePath) {
            throw new RuntimeException('Failed to store document into private storage.');
        }

        $cleanTitle = trim((string) $title);
        if ($cleanTitle === '') {
            $cleanTitle = pathinfo($originalName, PATHINFO_FILENAME) ?: 'Confidential Document';
        }

        return SecureDocument::create([
            'user_id' => $owner?->id,
            'public_uuid' => (string) Str::uuid(),
            'title' => mb_substr($cleanTitle, 0, 255),
            'original_filename' => $originalName,
            'storage_identifier' => $storageIdentifier,
            'storage_disk' => $disk,
            'storage_path' => $storagePath,
            'mime_type' => $detectedMime,
            'extension' => $ext,
            'file_size_bytes' => $fileSize,
            'sha256_checksum' => $sha256,
            'source_type' => 'upload',
            'status' => 'active',
            'uploaded_at' => now(),
        ]);
    }

    /**
     * Option B: Securely import a remote document/image URL with strict SSRF, redirect, size, and MIME defense.
     */
    public function importFromUrl(string $url, ?string $title = null, ?User $owner = null): SecureDocument
    {
        $url = trim($url);
        $this->validateRemoteUrl($url);

        $maxRedirects = (int) config('qrmaster.secure_sharing.url_import_max_redirects', 3);
        $timeout = (int) config('qrmaster.secure_sharing.url_import_timeout_seconds', 10);
        $maxBytes = $this->getMaxUploadBytes();

        $currentUrl = $url;
        $response = null;

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            $this->validateRemoteUrl($currentUrl);

            $response = Http::timeout($timeout)
                ->connectTimeout(min(4, $timeout))
                ->withoutRedirecting()
                ->withHeaders([
                    'User-Agent' => 'QRMASTER-SecureImporter/1.0',
                    'Accept' => 'image/jpeg,image/png,image/webp,application/pdf,application/msword,application/vnd.openxmlformats-officedocument.*,text/plain,text/csv,*/*;q=0.5',
                ])
                ->get($currentUrl);

            if (in_array($response->status(), [301, 302, 303, 307, 308], true)) {
                $location = trim((string) $response->header('Location'));
                if ($location === '') {
                    throw new InvalidArgumentException('Remote server returned an empty redirect location.');
                }

                $currentUrl = $this->resolveRedirectUrl($currentUrl, $location);
                if ($hop === $maxRedirects) {
                    throw new InvalidArgumentException('Too many redirects encountered while importing document URL.');
                }

                continue;
            }

            break;
        }

        if (! $response || ! $response->successful()) {
            $statusCode = $response ? $response->status() : 0;
            throw new InvalidArgumentException("Unable to fetch remote file (HTTP status {$statusCode}).");
        }

        $contentLengthHeader = (int) $response->header('Content-Length', 0);
        if ($contentLengthHeader > $maxBytes) {
            throw new InvalidArgumentException('Remote file exceeds maximum allowed size limit.');
        }

        $body = $response->body();
        $fileSize = strlen($body);
        $this->assertValidSize($fileSize);

        // Write to temporary file for accurate finfo magic-byte MIME inspection
        $tmpPath = tempnam(sys_get_temp_dir(), 'qrm_sec_');
        if (! $tmpPath) {
            throw new RuntimeException('Unable to allocate temporary buffer for remote document.');
        }

        try {
            file_put_contents($tmpPath, $body);
            $detectedMime = $this->detectRealMime($tmpPath);

            if (! array_key_exists($detectedMime, self::ALLOWED_MIMES)) {
                throw new InvalidArgumentException("Imported resource MIME type '{$detectedMime}' is not allowed.");
            }

            $urlPath = (string) (parse_url($currentUrl, PHP_URL_PATH) ?? '');
            $urlExt = strtolower(pathinfo($urlPath, PATHINFO_EXTENSION));
            if ($urlExt !== '') {
                $this->assertSafeExtension($urlExt);
            }

            $allowedExtsForMime = self::ALLOWED_MIMES[$detectedMime];
            $ext = ($urlExt !== '' && in_array($urlExt, $allowedExtsForMime, true))
                ? $urlExt
                : $allowedExtsForMime[0];

            $rawFilename = basename($urlPath);
            $originalName = $this->sanitizeFilename($rawFilename !== '' && $rawFilename !== '/' ? $rawFilename : "imported-document.{$ext}");
            if (pathinfo($originalName, PATHINFO_EXTENSION) === '') {
                $originalName .= ".{$ext}";
            }

            $sha256 = (string) hash_file('sha256', $tmpPath);
            $storageIdentifier = (string) Str::uuid();
            $disk = $this->getPrivateDisk();
            $directory = trim((string) config('qrmaster.secure_sharing.storage_prefix', 'secure-sharing'), '/') . '/' . date('Y/m');
            $storagePath = "{$directory}/{$storageIdentifier}.{$ext}";

            if (! Storage::disk($disk)->put($storagePath, $body)) {
                throw new RuntimeException('Failed to write imported document to private storage.');
            }

            $cleanTitle = trim((string) $title);
            if ($cleanTitle === '') {
                $cleanTitle = pathinfo($originalName, PATHINFO_FILENAME) ?: 'Imported Secure Document';
            }

            return SecureDocument::create([
                'user_id' => $owner?->id,
                'public_uuid' => (string) Str::uuid(),
                'title' => mb_substr($cleanTitle, 0, 255),
                'original_filename' => $originalName,
                'storage_identifier' => $storageIdentifier,
                'storage_disk' => $disk,
                'storage_path' => $storagePath,
                'mime_type' => $detectedMime,
                'extension' => $ext,
                'file_size_bytes' => $fileSize,
                'sha256_checksum' => $sha256,
                'source_type' => 'url',
                'source_url_hash' => hash('sha256', $url),
                'status' => 'active',
                'uploaded_at' => now(),
            ]);
        } finally {
            @unlink($tmpPath);
        }
    }

    /**
     * Replace the binary content of an existing SecureDocument while keeping private storage isolation.
     */
    public function replaceDocumentFile(SecureDocument $document, UploadedFile $file): SecureDocument
    {
        $realPath = $file->getRealPath() ?: $file->getPathname();
        if (empty($realPath) || ! file_exists($realPath)) {
            throw new InvalidArgumentException('Replacement file could not be read.');
        }

        $fileSize = (int) $file->getSize();
        $this->assertValidSize($fileSize);

        $originalName = $this->sanitizeFilename((string) $file->getClientOriginalName());
        $ext = strtolower((string) $file->getClientOriginalExtension());
        $this->assertSafeExtension($ext);

        $detectedMime = $this->detectRealMime($realPath);
        if (! $this->isMimeCompatibleWithExtension($detectedMime, $ext)) {
            throw new InvalidArgumentException("Unsupported or mismatched file type ('{$detectedMime}' / '.{$ext}').");
        }

        $oldDisk = $document->storage_disk ?: $this->getPrivateDisk();
        $oldPath = $document->storage_path;

        $disk = $this->getPrivateDisk();
        $storageIdentifier = (string) Str::uuid();
        $directory = trim((string) config('qrmaster.secure_sharing.storage_prefix', 'secure-sharing'), '/') . '/' . date('Y/m');
        $newPath = $file->storeAs($directory, "{$storageIdentifier}.{$ext}", $disk);

        if (! $newPath) {
            throw new RuntimeException('Failed to save replacement document in private storage.');
        }

        $document->update([
            'original_filename' => $originalName,
            'storage_identifier' => $storageIdentifier,
            'storage_disk' => $disk,
            'storage_path' => $newPath,
            'mime_type' => $detectedMime,
            'extension' => $ext,
            'file_size_bytes' => $fileSize,
            'sha256_checksum' => (string) hash_file('sha256', $realPath),
            'source_type' => 'upload',
            'uploaded_at' => now(),
        ]);

        if ($oldPath && $oldPath !== $newPath && Storage::disk($oldDisk)->exists($oldPath)) {
            Storage::disk($oldDisk)->delete($oldPath);
        }

        return $document->fresh();
    }

    /**
     * Delete physical private file from disk safely.
     */
    public function deleteStoredFile(SecureDocument $document): void
    {
        $disk = $document->storage_disk ?: $this->getPrivateDisk();
        if ($document->storage_path && Storage::disk($disk)->exists($document->storage_path)) {
            Storage::disk($disk)->delete($document->storage_path);
        }
    }

    /**
     * Stream private document via authenticated/authorized controller with strict anti-cache & nosniff headers.
     */
    public function streamDocument(SecureDocument $document, bool $asDownload = false): StreamedResponse
    {
        $disk = $document->storage_disk ?: $this->getPrivateDisk();
        if (! $document->storage_path || ! Storage::disk($disk)->exists($document->storage_path)) {
            abort(404, 'Document asset unavailable.');
        }

        $inlineAllowed = ! $asDownload && $document->isInlinePreviewSupported();
        $dispositionType = $inlineAllowed ? 'inline' : 'attachment';
        $safeDownloadName = str_replace(['"', '\\', "\r", "\n"], '_', $document->original_filename ?: ("document.{$document->extension}"));

        $headers = [
            'Content-Type' => $document->mime_type,
            'Content-Disposition' => "{$dispositionType}; filename=\"{$safeDownloadName}\"",
            'Cache-Control' => 'no-store, no-cache, must-revalidate, private',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Cross-Origin-Resource-Policy' => 'same-origin',
            'X-Robots-Tag' => 'noindex, nofollow',
        ];

        return Storage::disk($disk)->response($document->storage_path, $safeDownloadName, $headers, $dispositionType);
    }

    /**
     * Validate remote URL against SSRF vectors (protocol, credentials, port, hostname, private/reserved IPs).
     */
    public function validateRemoteUrl(string $url): void
    {
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('Invalid URL format provided.');
        }

        $parsed = parse_url($url);
        if (! is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            throw new InvalidArgumentException('Malformed remote URL.');
        }

        $scheme = strtolower($parsed['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException('Only HTTP and HTTPS protocols are permitted for document import.');
        }

        if (! empty($parsed['user']) || ! empty($parsed['pass'])) {
            throw new InvalidArgumentException('Embedded URL credentials are prohibited.');
        }

        if (isset($parsed['port']) && ! in_array((int) $parsed['port'], self::ALLOWED_PORTS, true)) {
            throw new InvalidArgumentException('Non-standard destination ports are blocked for SSRF protection.');
        }

        $host = strtolower(trim($parsed['host'], '[]'));
        if (
            $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
            || $host === 'metadata.google.internal'
        ) {
            throw new InvalidArgumentException('Access to internal hostnames is prohibited.');
        }

        // If host is directly an IP literal, validate immediately
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (! $this->isPublicRoutableIp($host)) {
                throw new InvalidArgumentException('Access to private, loopback, or reserved IP addresses is blocked.');
            }

            return;
        }

        $resolvedIps = $this->resolveHostIps($host);
        if (empty($resolvedIps)) {
            throw new InvalidArgumentException('Destination hostname could not be resolved safely.');
        }

        foreach ($resolvedIps as $ip) {
            if (! $this->isPublicRoutableIp($ip)) {
                throw new InvalidArgumentException('Destination resolves to an internal or restricted network address.');
            }
        }
    }

    /**
     * Resolve all A/AAAA IP addresses for a hostname (kept protected for clean testability).
     *
     * @return list<string>
     */
    protected function resolveHostIps(string $host): array
    {
        $ips = [];

        if (function_exists('dns_get_record')) {
            $records = @dns_get_record($host, DNS_A | DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $record) {
                    if (! empty($record['ip'])) {
                        $ips[] = $record['ip'];
                    } elseif (! empty($record['ipv6'])) {
                        $ips[] = $record['ipv6'];
                    }
                }
            }
        }

        if (empty($ips)) {
            $ipv4List = @gethostbynamel($host);
            if (is_array($ipv4List)) {
                $ips = array_merge($ips, $ipv4List);
            }
        }

        return array_values(array_unique($ips));
    }

    /**
     * Verify an IP address is publicly routable (rejects RFC1918, loopback, link-local metadata, CGNAT, reserved).
     */
    public function isPublicRoutableIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        // Block Carrier-Grade NAT 100.64.0.0/10 explicitly
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $long = ip2long($ip);
            if ($long === false) {
                return false;
            }
            $cgnatStart = ip2long('100.64.0.0');
            $cgnatEnd = ip2long('100.127.255.255');
            if ($long >= $cgnatStart && $long <= $cgnatEnd) {
                return false;
            }
        }

        return true;
    }

    protected function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (preg_match('/^https?:\/\//i', $location)) {
            return $location;
        }

        $base = parse_url($baseUrl);
        if (! is_array($base) || empty($base['scheme']) || empty($base['host'])) {
            throw new InvalidArgumentException('Unable to resolve redirect URL safely.');
        }

        $port = isset($base['port']) ? ':' . $base['port'] : '';
        $origin = $base['scheme'] . '://' . $base['host'] . $port;

        if (str_starts_with($location, '//')) {
            return $base['scheme'] . ':' . $location;
        }

        if (str_starts_with($location, '/')) {
            return $origin . $location;
        }

        $dir = rtrim(dirname($base['path'] ?? '/'), '/');
        return $origin . ($dir !== '' ? $dir : '') . '/' . ltrim($location, '/');
    }

    protected function assertValidSize(int $bytes): void
    {
        if ($bytes <= 0) {
            throw new InvalidArgumentException('File cannot be empty.');
        }

        $maxBytes = $this->getMaxUploadBytes();
        if ($bytes > $maxBytes) {
            $maxMb = round($maxBytes / 1048576, 1);
            throw new InvalidArgumentException("File exceeds maximum permitted size ({$maxMb} MB).");
        }
    }

    protected function assertSafeExtension(string $extension): void
    {
        if ($extension === '' || in_array($extension, self::DANGEROUS_EXTENSIONS, true)) {
            throw new InvalidArgumentException("File extension '.{$extension}' is prohibited for security reasons.");
        }
    }

    protected function detectRealMime(string $path): string
    {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? (string) finfo_file($finfo, $path) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        $normalized = strtolower(trim(explode(';', $mime)[0]));

        // Handle Zip-based Office OpenXML packages (docx/xlsx/pptx sometimes probe as application/zip)
        if ($normalized === 'application/zip') {
            return $this->sniffOfficeZipMime($path) ?? $normalized;
        }

        return $normalized;
    }

    protected function sniffOfficeZipMime(string $path): ?string
    {
        if (! class_exists(\ZipArchive::class)) {
            return null;
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            return null;
        }

        $mime = null;
        if ($zip->locateName('word/document.xml') !== false) {
            $mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
        } elseif ($zip->locateName('xl/workbook.xml') !== false) {
            $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
        } elseif ($zip->locateName('ppt/presentation.xml') !== false) {
            $mime = 'application/vnd.openxmlformats-officedocument.presentationml.presentation';
        }
        $zip->close();

        return $mime;
    }

    protected function isMimeCompatibleWithExtension(string $detectedMime, string $extension): bool
    {
        if (! array_key_exists($detectedMime, self::ALLOWED_MIMES)) {
            // Allow plain text/csv edge cases when finfo reports text/plain for csv
            if ($detectedMime === 'text/plain' && in_array($extension, ['txt', 'csv'], true)) {
                return true;
            }

            return false;
        }

        return in_array($extension, self::ALLOWED_MIMES[$detectedMime], true);
    }

    protected function sanitizeFilename(string $filename): string
    {
        $base = basename($filename);
        $cleaned = preg_replace('/[^a-zA-Z0-9._\-\s()]/', '_', $base) ?: 'document';

        return mb_substr(trim($cleaned), 0, 200);
    }
}
