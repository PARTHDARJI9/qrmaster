<?php

namespace Tests\Unit\Services;

use App\Services\GeoIPService;
use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use GeoIp2\Model\City;
use Mockery;
use Tests\TestCase;

class GeoIPServiceTest extends TestCase
{
    protected GeoIPService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new GeoIPService();
    }

    /**
     * Test detection of private, loopback, and reserved IP addresses.
     */
    public function test_private_and_reserved_ips_are_detected(): void
    {
        // Private / Loopback IPv4
        $this->assertTrue($this->service->isPrivateOrReservedIp('127.0.0.1'));
        $this->assertTrue($this->service->isPrivateOrReservedIp('10.0.0.1'));
        $this->assertTrue($this->service->isPrivateOrReservedIp('192.168.1.100'));
        $this->assertTrue($this->service->isPrivateOrReservedIp('172.16.0.1'));
        $this->assertTrue($this->service->isPrivateOrReservedIp('169.254.1.1'));

        // Loopback IPv6
        $this->assertTrue($this->service->isPrivateOrReservedIp('::1'));

        // Invalid or empty strings
        $this->assertTrue($this->service->isPrivateOrReservedIp(''));
        $this->assertTrue($this->service->isPrivateOrReservedIp(null));
        $this->assertTrue($this->service->isPrivateOrReservedIp('invalid-ip-address'));

        // Public routable IP addresses
        $this->assertFalse($this->service->isPrivateOrReservedIp('8.8.8.8'));
        $this->assertFalse($this->service->isPrivateOrReservedIp('1.1.1.1'));
        $this->assertFalse($this->service->isPrivateOrReservedIp('142.250.190.46'));
    }

    /**
     * Test lookup returns graceful nulls when database file is not configured or missing.
     */
    public function test_lookup_returns_graceful_nulls_when_database_is_missing(): void
    {
        $this->service->setDatabasePath('/non/existent/path/to/GeoLite2-City.mmdb');

        $this->assertFalse($this->service->isConfigured());

        $result = $this->service->lookup('8.8.8.8');

        $this->assertNull($result['country_code']);
        $this->assertNull($result['country_name']);
        $this->assertNull($result['region']);
        $this->assertNull($result['city']);
        $this->assertTrue($result['is_approximate']);
    }

    /**
     * Test lookup returns nulls immediately for private IP addresses without querying reader.
     */
    public function test_lookup_returns_nulls_for_private_ips(): void
    {
        $result = $this->service->lookup('127.0.0.1');

        $this->assertNull($result['country_code']);
        $this->assertNull($result['country_name']);
        $this->assertNull($result['region']);
        $this->assertNull($result['city']);
    }

    /**
     * Test mock reader resolves approximate geographic data.
     */
    public function test_lookup_with_mock_reader_returns_approximate_geography(): void
    {
        $mockCityModel = new City([
            'country' => [
                'iso_code' => 'US',
                'names' => ['en' => 'United States'],
            ],
            'subdivisions' => [
                [
                    'iso_code' => 'CA',
                    'names' => ['en' => 'California'],
                ],
            ],
            'city' => [
                'names' => ['en' => 'Mountain View'],
            ],
        ]);

        $mockReader = Mockery::mock(Reader::class);
        $mockReader->shouldReceive('city')
            ->with('8.8.8.8')
            ->once()
            ->andReturn($mockCityModel);

        $this->service->setReader($mockReader);

        $result = $this->service->lookup('8.8.8.8');

        $this->assertSame('US', $result['country_code']);
        $this->assertSame('United States', $result['country_name']);
        $this->assertSame('California', $result['region']);
        $this->assertSame('Mountain View', $result['city']);
        $this->assertTrue($result['is_approximate']);
    }

    /**
     * Test lookup handles AddressNotFoundException gracefully.
     */
    public function test_lookup_handles_address_not_found_exception_gracefully(): void
    {
        $mockReader = Mockery::mock(Reader::class);
        $mockReader->shouldReceive('city')
            ->with('8.8.8.8')
            ->once()
            ->andThrow(new AddressNotFoundException('The address 8.8.8.8 is not in the database.'));

        $this->service->setReader($mockReader);

        $result = $this->service->lookup('8.8.8.8');

        $this->assertNull($result['country_code']);
        $this->assertNull($result['country_name']);
        $this->assertNull($result['region']);
        $this->assertNull($result['city']);
    }
}
