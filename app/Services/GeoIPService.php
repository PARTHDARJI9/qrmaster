<?php

namespace App\Services;

use GeoIp2\Database\Reader;
use GeoIp2\Exception\AddressNotFoundException;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeoIPService
{
    protected ?Reader $reader = null;
    protected ?string $customDatabasePath = null;

    /**
     * Set a custom database path (useful for testing or overrides).
     */
    public function setDatabasePath(?string $path): self
    {
        $this->customDatabasePath = $path;
        $this->reader = null; // Reset reader instance

        return $this;
    }

    /**
     * Get the configured path to the GeoLite2-City.mmdb file.
     */
    public function getDatabasePath(): string
    {
        if ($this->customDatabasePath !== null) {
            return $this->customDatabasePath;
        }

        return (string) config('linkscope.geoip_database_path', storage_path('app/geoip/GeoLite2-City.mmdb'));
    }

    /**
     * Determine if a local GeoLite2 database file is available and readable.
     */
    public function isConfigured(): bool
    {
        if ($this->reader !== null) {
            return true;
        }

        $path = $this->getDatabasePath();

        return ! empty($path) && file_exists($path) && is_readable($path);
    }

    /**
     * Determine if an IP address belongs to a private, loopback, or reserved range.
     */
    public function isPrivateOrReservedIp(?string $ip): bool
    {
        if (empty($ip)) {
            return true;
        }

        // Validate basic IP format
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return true;
        }

        // Check if IP is in private or reserved network ranges
        $isPublic = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        return $isPublic === false;
    }

    /**
     * Lookup approximate geographical location for a public IP address.
     * Never sends data to external third-party services.
     *
     * @return array{
     *     country_code: ?string,
     *     country_name: ?string,
     *     region: ?string,
     *     city: ?string,
     *     is_approximate: bool
     * }
     */
    public function lookup(?string $ip): array
    {
        $default = [
            'country_code' => null,
            'country_name' => null,
            'region' => null,
            'city' => null,
            'is_approximate' => true,
        ];

        // 1. Return immediately for empty or private/reserved IP addresses
        if ($this->isPrivateOrReservedIp($ip)) {
            return $default;
        }

        // 2. Return gracefully if local database is not configured
        if (! $this->isConfigured()) {
            return $default;
        }

        // 3. Query local reader
        try {
            $reader = $this->getReader();
            $record = $reader->city($ip);

            return [
                'country_code' => $record->country->isoCode ? strtoupper($record->country->isoCode) : null,
                'country_name' => $record->country->name ?: null,
                'region' => $record->mostSpecificSubdivision->name ?: null,
                'city' => $record->city->name ?: null,
                'is_approximate' => true,
            ];
        } catch (AddressNotFoundException) {
            // IP address was not present in the GeoLite2 database
            return $default;
        } catch (Throwable $e) {
            // Handle corrupted database or read error gracefully without crashing redirect
            if (config('app.debug')) {
                Log::warning('GeoIP lookup encountered error: ' . $e->getMessage());
            }

            return $default;
        }
    }

    /**
     * Get or initialize the local GeoIP Reader instance.
     */
    protected function getReader(): Reader
    {
        if ($this->reader === null) {
            $this->reader = new Reader($this->getDatabasePath());
        }

        return $this->reader;
    }

    /**
     * Inject a mock or custom reader instance for testing.
     */
    public function setReader(?Reader $reader): self
    {
        $this->reader = $reader;

        return $this;
    }
}
