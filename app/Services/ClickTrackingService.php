<?php

namespace App\Services;

use App\Models\Click;
use App\Models\Link;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ClickTrackingService
{
    public function __construct(
        protected VisitorService $visitorService,
        protected DeviceDetectionService $deviceService,
        protected GeoIPService $geoIpService
    ) {
    }

    /**
     * Record a redirect click event and update the cached counter.
     *
     * @return array{
     *     click: Click,
     *     visitor_id: string,
     *     is_new_visitor: bool
     * }
     */
    public function trackClick(Link $link, Request $request): array
    {
        // 1. Visitor and IP identification (HMAC tokens, raw IP is NEVER stored)
        $visitorInfo = $this->visitorService->getOrCreateVisitorId($request);
        $visitorHash = $this->visitorService->hashVisitorId($visitorInfo['visitor_id']);
        $ipHash = $this->visitorService->hashIpAddress($request->ip());

        // 2. User-Agent and device parsing
        $userAgent = $request->header('User-Agent');
        $deviceInfo = $this->deviceService->parse($userAgent);

        // 3. Referrer parsing and query string stripping
        $referrerData = $this->sanitizeReferrer($request->header('Referer'));

        // 4. UTM campaign parameters
        $utmData = $this->extractUtmParameters($request);

        // 5. Local approximate geographical lookup (safe fallback if database absent)
        $geoData = $this->geoIpService->lookup($request->ip());

        // 6. Atomic persistence: record Click, UTM parameters, and increment total_clicks
        $click = DB::transaction(function () use ($link, $visitorHash, $ipHash, $deviceInfo, $referrerData, $utmData, $geoData) {
            /** @var Click $click */
            $click = Click::create([
                'link_id' => $link->id,
                'visitor_hash' => $visitorHash,
                'ip_hash' => $ipHash,
                'country_code' => $geoData['country_code'],
                'country_name' => $geoData['country_name'],
                'region' => $geoData['region'],
                'city' => $geoData['city'],
                'device_type' => $deviceInfo['device_type'],
                'browser' => $deviceInfo['browser'],
                'browser_version' => $deviceInfo['browser_version'],
                'operating_system' => $deviceInfo['operating_system'],
                'referrer_url' => $referrerData['url'],
                'referrer_domain' => $referrerData['domain'],
                'is_bot' => $deviceInfo['is_bot'],
                'clicked_at' => now(),
            ]);

            if ($utmData['has_utm']) {
                $click->utmParameter()->create([
                    'utm_source' => $utmData['utm_source'],
                    'utm_medium' => $utmData['utm_medium'],
                    'utm_campaign' => $utmData['utm_campaign'],
                    'utm_term' => $utmData['utm_term'],
                    'utm_content' => $utmData['utm_content'],
                ]);
            }

            // Increment cached counter on Link
            $link->increment('total_clicks');

            return $click;
        });

        return [
            'click' => $click,
            'visitor_id' => $visitorInfo['visitor_id'],
            'is_new_visitor' => $visitorInfo['is_new'],
        ];
    }

    /**
     * Sanitize referrer URL by stripping sensitive query parameters.
     *
     * @return array{url: ?string, domain: ?string}
     */
    public function sanitizeReferrer(?string $rawReferer): array
    {
        if (empty($rawReferer)) {
            return ['url' => null, 'domain' => null];
        }

        $parsed = parse_url($rawReferer);

        if (! is_array($parsed) || empty($parsed['host'])) {
            return ['url' => null, 'domain' => null];
        }

        $scheme = $parsed['scheme'] ?? 'https';
        $host = strtolower($parsed['host']);
        $path = $parsed['path'] ?? '';

        // Strip query string and fragments for privacy
        $sanitizedUrl = "{$scheme}://{$host}{$path}";

        // Normalize domain (strip leading www.)
        $domain = preg_replace('/^www\./i', '', $host);

        return [
            'url' => $sanitizedUrl,
            'domain' => $domain,
        ];
    }

    /**
     * Extract UTM marketing campaign parameters from the request.
     *
     * @return array{
     *     has_utm: bool,
     *     utm_source: ?string,
     *     utm_medium: ?string,
     *     utm_campaign: ?string,
     *     utm_term: ?string,
     *     utm_content: ?string
     * }
     */
    public function extractUtmParameters(Request $request): array
    {
        $source = $request->query('utm_source');
        $medium = $request->query('utm_medium');
        $campaign = $request->query('utm_campaign');
        $term = $request->query('utm_term');
        $content = $request->query('utm_content');

        $hasUtm = ! empty($source) || ! empty($medium) || ! empty($campaign) || ! empty($term) || ! empty($content);

        return [
            'has_utm' => $hasUtm,
            'utm_source' => is_string($source) ? mb_substr(trim($source), 0, 255) : null,
            'utm_medium' => is_string($medium) ? mb_substr(trim($medium), 0, 255) : null,
            'utm_campaign' => is_string($campaign) ? mb_substr(trim($campaign), 0, 255) : null,
            'utm_term' => is_string($term) ? mb_substr(trim($term), 0, 255) : null,
            'utm_content' => is_string($content) ? mb_substr(trim($content), 0, 255) : null,
        ];
    }

    /**
     * Attach the first-party visitor cookie to response if necessary.
     */
    public function attachVisitorCookie(Response $response, string $visitorId): Response
    {
        return $this->visitorService->attachVisitorCookie($response, $visitorId);
    }
}
