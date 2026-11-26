<?php

namespace Tests\Unit\Services;

use App\Services\VisitorService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class VisitorServiceTest extends TestCase
{
    protected VisitorService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new VisitorService();
    }

    public function test_visitor_id_generation_and_cookie_reading(): void
    {
        $requestWithoutCookie = Request::create('/');
        $resultNew = $this->service->getOrCreateVisitorId($requestWithoutCookie);

        $this->assertTrue($resultNew['is_new']);
        $this->assertSame(32, strlen($resultNew['visitor_id']));

        // With existing cookie
        $existingCookie = bin2hex(random_bytes(16));
        $requestWithCookie = Request::create('/', 'GET', [], [VisitorService::COOKIE_NAME => $existingCookie]);
        $resultExisting = $this->service->getOrCreateVisitorId($requestWithCookie);

        $this->assertFalse($resultExisting['is_new']);
        $this->assertSame($existingCookie, $resultExisting['visitor_id']);
    }

    public function test_hash_visitor_id_and_ip_produces_consistent_hmac(): void
    {
        $visitorId = 'abcdef1234567890abcdef1234567890';
        $hash1 = $this->service->hashVisitorId($visitorId);
        $hash2 = $this->service->hashVisitorId($visitorId);

        $this->assertSame($hash1, $hash2);
        $this->assertSame(64, strlen($hash1));

        $ip = '192.168.1.100';
        $ipHash1 = $this->service->hashIpAddress($ip);
        $ipHash2 = $this->service->hashIpAddress($ip);

        $this->assertSame($ipHash1, $ipHash2);
        $this->assertSame(64, strlen($ipHash1));
        $this->assertNotEquals($ip, $ipHash1); // Raw IP must never equal the hash
    }

    public function test_attach_visitor_cookie_sets_http_only_and_same_site(): void
    {
        $response = new Response();
        $visitorId = bin2hex(random_bytes(16));

        $this->service->attachVisitorCookie($response, $visitorId);

        $cookies = $response->headers->getCookies();
        $this->assertCount(1, $cookies);

        $cookie = $cookies[0];
        $this->assertSame(VisitorService::COOKIE_NAME, $cookie->getName());
        $this->assertSame($visitorId, $cookie->getValue());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
    }
}
