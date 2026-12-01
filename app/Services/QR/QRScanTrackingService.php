<?php

namespace App\Services\QR;

use App\Models\QRCode;
use App\Models\QRScan;
use App\Services\DeviceDetectionService;
use App\Services\GeoIPService;
use App\Services\VisitorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QRScanTrackingService
{
    public function __construct(
        protected VisitorService $visitorService,
        protected DeviceDetectionService $deviceService,
        protected GeoIPService $geoIpService
    ) {
    }

    /**
     * Record a privacy-conscious scan event for a dynamic QR code.
     *
     * @return array{
     *     scan: QRScan,
     *     visitor_id: string,
     *     is_unique: bool
     * }
     */
    public function trackScan(QRCode $qrCode, Request $request): array
    {
        // 1. Visitor identification (HMAC-SHA256, raw IP never stored)
        $visitorInfo = $this->visitorService->getOrCreateVisitorId($request);
        $visitorHash = $this->visitorService->hashVisitorId($visitorInfo['visitor_id']);
        $ipHash = $this->visitorService->hashIpAddress($request->ip());

        // 2. User-Agent parsing
        $userAgent = $request->header('User-Agent');
        $deviceInfo = $this->deviceService->parse($userAgent);

        // 3. Referrer parsing
        $rawReferer = $request->header('Referer');
        $referrerDomain = null;
        if (! empty($rawReferer)) {
            $referrerDomain = parse_url($rawReferer, PHP_URL_HOST);
        }

        // 4. Geo-location lookup (with Cloudflare / Render proxy header fallback)
        $geoData = $this->geoIpService->lookup($request->ip());
        $countryCode = $geoData['country_code'] ?? null;
        if (empty($countryCode)) {
            $cfCountry = strtoupper(trim((string) ($request->header('CF-IPCountry') ?: $request->header('X-Country-Code', ''))));
            if ($cfCountry !== '' && strlen($cfCountry) === 2 && ! in_array($cfCountry, ['XX', 'T1'], true)) {
                $countryCode = $cfCountry;
            }
        }

        // 5. Check if visitor is unique for this QR code
        $isUnique = ! QRScan::where('qr_code_id', $qrCode->id)
            ->where('visitor_hash', $visitorHash)
            ->exists();

        // 6. Persist atomic scan event & increment scan_count
        $scan = DB::transaction(function () use (
            $qrCode,
            $visitorHash,
            $ipHash,
            $deviceInfo,
            $referrerDomain,
            $geoData,
            $countryCode,
            $isUnique
        ) {
            $scan = QRScan::create([
                'qr_code_id' => $qrCode->id,
                'scanned_at' => now(),
                'visitor_hash' => $visitorHash,
                'ip_hash' => $ipHash,
                'device_category' => $deviceInfo['device_type'] ?? 'other',
                'device_family' => $deviceInfo['device_type'] ?? 'other',
                'browser' => $deviceInfo['browser'] ?? 'Unknown',
                'os' => $deviceInfo['operating_system'] ?? 'Unknown',
                'country_code' => $countryCode,
                'city' => $geoData['city'] ?? null,
                'referrer_domain' => $referrerDomain ? substr($referrerDomain, 0, 255) : null,
                'is_unique' => $isUnique,
            ]);

            $qrCode->increment('scan_count');

            return $scan;
        });

        return [
            'scan' => $scan,
            'visitor_id' => $visitorInfo['visitor_id'],
            'is_unique' => $isUnique,
        ];
    }
}
