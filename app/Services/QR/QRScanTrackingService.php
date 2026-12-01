<?php

namespace App\Services\QR;

use App\Models\QRCode;
use App\Models\QRScan;
use App\Services\DeviceDetectionService;
use App\Services\GeoIPService;
use App\Services\VisitorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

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

        // 4. Geo-location lookup (GeoLite2 -> Proxy Headers -> Cached IP lookup)
        $geo = $this->resolveGeolocation($request);
        $countryCode = $geo['country_code'];
        $region = $geo['region'];
        $city = $geo['city'];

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
            $countryCode,
            $region,
            $city,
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
                'region' => $region ? substr($region, 0, 100) : null,
                'city' => $city ? substr($city, 0, 100) : null,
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

    /**
     * Resolve country, state/region, and city without storing raw IPs.
     *
     * @return array{country_code: ?string, region: ?string, city: ?string}
     */
    protected function resolveGeolocation(Request $request): array
    {
        $lookupIp = $request->ip();
        if (! $this->isPublicIp($lookupIp)) {
            $forwarded = trim((string) ($request->header('CF-Connecting-IP') ?: $request->header('X-Forwarded-For', '')));
            if ($forwarded !== '') {
                $firstIp = trim(explode(',', $forwarded)[0]);
                if ($this->isPublicIp($firstIp)) {
                    $lookupIp = $firstIp;
                }
            }
        }

        $geoData = $this->geoIpService->lookup($lookupIp);
        $countryCode = ! empty($geoData['country_code']) ? strtoupper(trim((string) $geoData['country_code'])) : null;
        $region = ! empty($geoData['region']) ? trim((string) $geoData['region']) : null;
        $city = ! empty($geoData['city']) ? trim((string) $geoData['city']) : null;

        // CDN / Reverse Proxy header fallbacks (Cloudflare, Render, Vercel)
        if (empty($countryCode)) {
            $cfCountry = strtoupper(trim((string) (
                $request->header('CF-IPCountry')
                ?: $request->header('X-Country-Code')
                ?: $request->header('X-Vercel-IP-Country', '')
            )));
            if ($cfCountry !== '' && strlen($cfCountry) === 2 && ! in_array($cfCountry, ['XX', 'T1'], true)) {
                $countryCode = $cfCountry;
            }
        }

        if (empty($region)) {
            $hdrRegion = trim((string) (
                $request->header('CF-Region')
                ?: $request->header('X-Region-Name')
                ?: $request->header('X-Geo-Region')
                ?: $request->header('X-Vercel-IP-Country-Region', '')
            ));
            if ($hdrRegion !== '') {
                $region = $hdrRegion;
            }
        }

        if (empty($city)) {
            $hdrCity = trim((string) (
                $request->header('CF-IPCity')
                ?: $request->header('X-City-Name')
                ?: $request->header('X-Geo-City')
                ?: $request->header('X-Vercel-IP-City', '')
            ));
            if ($hdrCity !== '') {
                $city = urldecode($hdrCity);
            }
        }

        // Cached external IP geolocation fallback when local DB & headers lack state/city
        if (
            ! app()->runningUnitTests()
            && $this->isPublicIp($lookupIp)
            && (empty($region) || empty($city) || empty($countryCode))
        ) {
            $remote = Cache::remember('qrm_geoip_'.md5((string) $lookupIp), 86400, function () use ($lookupIp) {
                try {
                    $response = Http::timeout(1.2)->get("http://ip-api.com/json/{$lookupIp}?fields=status,countryCode,regionName,city");
                    if ($response->successful()) {
                        $json = $response->json();
                        if (($json['status'] ?? '') === 'success') {
                            return [
                                'country_code' => ! empty($json['countryCode']) ? strtoupper(trim((string) $json['countryCode'])) : null,
                                'region' => ! empty($json['regionName']) ? trim((string) $json['regionName']) : null,
                                'city' => ! empty($json['city']) ? trim((string) $json['city']) : null,
                            ];
                        }
                    }
                } catch (\Throwable) {
                    // Fail silently so QR redirect latency is never impacted
                }

                return null;
            });

            if (is_array($remote)) {
                $countryCode = $countryCode ?: ($remote['country_code'] ?? null);
                $region = $region ?: ($remote['region'] ?? null);
                $city = $city ?: ($remote['city'] ?? null);
            }
        }

        $region = $this->normalizeIndianRegion($region, $countryCode);

        return [
            'country_code' => $countryCode,
            'region' => $region,
            'city' => $city,
        ];
    }

    protected function isPublicIp(?string $ip): bool
    {
        if (empty($ip)) {
            return false;
        }

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    /**
     * Normalize Indian state/UT codes and alternate spellings to match the India SVG map ST_NM names.
     */
    protected function normalizeIndianRegion(?string $region, ?string $countryCode): ?string
    {
        if ($region === null || trim($region) === '') {
            return null;
        }

        $trimmed = trim($region);
        $lower = strtolower($trimmed);

        $indianStates = [
            'andaman & nicobar' => 'Andaman & Nicobar',
            'andhra pradesh' => 'Andhra Pradesh',
            'arunachal pradesh' => 'Arunachal Pradesh',
            'assam' => 'Assam',
            'bihar' => 'Bihar',
            'chandigarh' => 'Chandigarh',
            'chhattisgarh' => 'Chhattisgarh',
            'dadra and nagar haveli and daman and diu' => 'Dadra and Nagar Haveli and Daman and Diu',
            'delhi' => 'Delhi',
            'goa' => 'Goa',
            'gujarat' => 'Gujarat',
            'haryana' => 'Haryana',
            'himachal pradesh' => 'Himachal Pradesh',
            'jammu & kashmir' => 'Jammu & Kashmir',
            'jharkhand' => 'Jharkhand',
            'karnataka' => 'Karnataka',
            'kerala' => 'Kerala',
            'ladakh' => 'Ladakh',
            'lakshadweep' => 'Lakshadweep',
            'madhya pradesh' => 'Madhya Pradesh',
            'maharashtra' => 'Maharashtra',
            'manipur' => 'Manipur',
            'meghalaya' => 'Meghalaya',
            'mizoram' => 'Mizoram',
            'nagaland' => 'Nagaland',
            'odisha' => 'Odisha',
            'puducherry' => 'Puducherry',
            'punjab' => 'Punjab',
            'rajasthan' => 'Rajasthan',
            'sikkim' => 'Sikkim',
            'tamil nadu' => 'Tamil Nadu',
            'telangana' => 'Telangana',
            'tripura' => 'Tripura',
            'uttar pradesh' => 'Uttar Pradesh',
            'uttarakhand' => 'Uttarakhand',
            'west bengal' => 'West Bengal',
        ];

        if (isset($indianStates[$lower])) {
            return $indianStates[$lower];
        }

        $aliases = [
            'an' => 'Andaman & Nicobar',
            'andaman and nicobar' => 'Andaman & Nicobar',
            'andaman and nicobar islands' => 'Andaman & Nicobar',
            'ap' => 'Andhra Pradesh',
            'ar' => 'Arunachal Pradesh',
            'as' => 'Assam',
            'br' => 'Bihar',
            'ch' => 'Chandigarh',
            'cg' => 'Chhattisgarh',
            'ct' => 'Chhattisgarh',
            'dd' => 'Dadra and Nagar Haveli and Daman and Diu',
            'dn' => 'Dadra and Nagar Haveli and Daman and Diu',
            'dh' => 'Dadra and Nagar Haveli and Daman and Diu',
            'daman and diu' => 'Dadra and Nagar Haveli and Daman and Diu',
            'daman & diu' => 'Dadra and Nagar Haveli and Daman and Diu',
            'dadra and nagar haveli' => 'Dadra and Nagar Haveli and Daman and Diu',
            'dadra & nagar haveli' => 'Dadra and Nagar Haveli and Daman and Diu',
            'dl' => 'Delhi',
            'nct' => 'Delhi',
            'nct of delhi' => 'Delhi',
            'national capital territory of delhi' => 'Delhi',
            'new delhi' => 'Delhi',
            'ga' => 'Goa',
            'gj' => 'Gujarat',
            'hr' => 'Haryana',
            'hp' => 'Himachal Pradesh',
            'jk' => 'Jammu & Kashmir',
            'jammu and kashmir' => 'Jammu & Kashmir',
            'jh' => 'Jharkhand',
            'ka' => 'Karnataka',
            'kl' => 'Kerala',
            'la' => 'Ladakh',
            'ld' => 'Lakshadweep',
            'mp' => 'Madhya Pradesh',
            'mh' => 'Maharashtra',
            'mn' => 'Manipur',
            'ml' => 'Meghalaya',
            'mz' => 'Mizoram',
            'nl' => 'Nagaland',
            'od' => 'Odisha',
            'or' => 'Odisha',
            'orissa' => 'Odisha',
            'py' => 'Puducherry',
            'pondicherry' => 'Puducherry',
            'pb' => 'Punjab',
            'rj' => 'Rajasthan',
            'sk' => 'Sikkim',
            'tn' => 'Tamil Nadu',
            'tg' => 'Telangana',
            'ts' => 'Telangana',
            'tr' => 'Tripura',
            'up' => 'Uttar Pradesh',
            'uk' => 'Uttarakhand',
            'ut' => 'Uttarakhand',
            'uttaranchal' => 'Uttarakhand',
            'wb' => 'West Bengal',
        ];

        // Only expand 2-letter codes when country is IN or unspecified
        if (strlen($lower) === 2 && ! in_array($countryCode, ['IN', null, ''], true)) {
            return $trimmed;
        }

        return $aliases[$lower] ?? $trimmed;
    }
}
