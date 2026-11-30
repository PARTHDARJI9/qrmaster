<?php

namespace App\Services\QR;

use App\Models\QRCode;
use App\Models\QRRedirectHistory;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class QRDestinationManager
{
    /**
     * Validate and sanitize a destination URL to prevent open redirect vulnerabilities.
     */
    public function validateDestinationUrl(string $url): string
    {
        $url = trim($url);

        if (empty($url)) {
            throw new InvalidArgumentException('Destination URL cannot be empty.');
        }

        $parsed = parse_url($url);
        if (! $parsed || empty($parsed['scheme']) || empty($parsed['host'])) {
            throw new InvalidArgumentException('Invalid destination URL format. Scheme and host are required.');
        }

        $allowedSchemes = ['http', 'https'];
        $scheme = strtolower($parsed['scheme']);

        if (! in_array($scheme, $allowedSchemes, true)) {
            throw new InvalidArgumentException("Unsafe URL scheme '{$scheme}'. Only http and https destinations are permitted.");
        }

        return $url;
    }

    /**
     * Update the destination URL of a dynamic QR code and record an audit log in redirect history.
     */
    public function updateDestination(QRCode $qrCode, string $newDestination): QRCode
    {
        $validatedUrl = $this->validateDestinationUrl($newDestination);
        $previousDestination = $qrCode->destination_url;

        if ($previousDestination === $validatedUrl) {
            return $qrCode;
        }

        DB::transaction(function () use ($qrCode, $previousDestination, $validatedUrl) {
            QRRedirectHistory::create([
                'qr_code_id' => $qrCode->id,
                'previous_destination' => $previousDestination,
                'new_destination' => $validatedUrl,
                'changed_at' => now(),
            ]);

            $qrCode->update([
                'destination_url' => $validatedUrl,
            ]);
        });

        return $qrCode->fresh();
    }

    /**
     * Get the audit trail history of destination URL changes for a QR code.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, QRRedirectHistory>
     */
    public function getHistory(QRCode $qrCode): \Illuminate\Database\Eloquent\Collection
    {
        return QRRedirectHistory::where('qr_code_id', $qrCode->id)
            ->orderByDesc('changed_at')
            ->get();
    }

    /**
     * Rollback the QR code destination to a previous history state.
     */
    public function rollbackDestination(QRCode $qrCode, int $historyId): QRCode
    {
        /** @var QRRedirectHistory|null $history */
        $history = QRRedirectHistory::where('qr_code_id', $qrCode->id)
            ->where('id', $historyId)
            ->first();

        if (! $history) {
            throw new InvalidArgumentException('Redirect history entry not found for this QR code.');
        }

        $targetUrl = $history->previous_destination ?: $history->new_destination;
        if (empty($targetUrl)) {
            throw new InvalidArgumentException('Target rollback destination cannot be empty.');
        }

        return $this->updateDestination($qrCode, $targetUrl);
    }
}
