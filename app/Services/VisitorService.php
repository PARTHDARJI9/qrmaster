<?php

namespace App\Services;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

class VisitorService
{
    public const COOKIE_NAME = 'ls_vid';
    public const COOKIE_LIFETIME_MINUTES = 525600; // 1 year (365 days)

    /**
     * Retrieve the HMAC secret key.
     * Uses LINKSCOPE_HMAC_SECRET or falls back to APP_KEY.
     */
    public function getHmacSecret(): string
    {
        $secret = config('linkscope.hmac_secret');

        if (! empty($secret)) {
            return (string) $secret;
        }

        // Secure fallback to application key
        return (string) config('app.key', 'LinkScopeDefaultSecretFallbackKey');
    }

    /**
     * Get or create a privacy-friendly first-party visitor ID.
     *
     * @return array{visitor_id: string, is_new: bool}
     */
    public function getOrCreateVisitorId(Request $request): array
    {
        $existing = $request->cookie(self::COOKIE_NAME);

        if (is_string($existing) && preg_match('/^[a-f0-9]{32,64}$/i', $existing)) {
            return [
                'visitor_id' => $existing,
                'is_new' => false,
            ];
        }

        return [
            'visitor_id' => bin2hex(random_bytes(16)),
            'is_new' => true,
        ];
    }

    /**
     * Compute an HMAC-SHA256 token for the visitor ID.
     */
    public function hashVisitorId(string $visitorId): string
    {
        return hash_hmac('sha256', $visitorId, $this->getHmacSecret());
    }

    /**
     * Compute an HMAC-SHA256 token for the visitor IP address.
     * Raw IP is never stored.
     */
    public function hashIpAddress(?string $ip): ?string
    {
        if (empty($ip)) {
            return null;
        }

        return hash_hmac('sha256', $ip, $this->getHmacSecret());
    }

    /**
     * Attach the first-party visitor ID cookie to the outgoing redirect response.
     */
    public function attachVisitorCookie(Response $response, string $visitorId): Response
    {
        $cookie = new Cookie(
            name: self::COOKIE_NAME,
            value: $visitorId,
            expire: now()->addMinutes(self::COOKIE_LIFETIME_MINUTES),
            path: '/',
            domain: config('session.domain'),
            secure: (bool) config('session.secure', false),
            httpOnly: true,
            raw: false,
            sameSite: 'lax'
        );

        $response->headers->setCookie($cookie);

        return $response;
    }
}
