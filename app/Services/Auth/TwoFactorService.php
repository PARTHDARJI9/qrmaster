<?php

namespace App\Services\Auth;

use App\Models\User;
use App\Services\QR\QRGeneratorService;
use Illuminate\Support\Str;

class TwoFactorService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function __construct(protected QRGeneratorService $qrGenerator)
    {
    }

    /**
     * Generate a cryptographically random 160-bit Base32 TOTP secret.
     */
    public function generateSecret(int $byteLength = 20): string
    {
        $randomBytes = random_bytes($byteLength);

        return $this->base32Encode($randomBytes);
    }

    /**
     * Generate single-use backup recovery codes.
     *
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(Str::random(4) . '-' . Str::random(4));
        }

        return $codes;
    }

    /**
     * Build standard otpauth:// URI compatible with Google Authenticator, Microsoft Authenticator & Authy.
     */
    public function getProvisioningUri(User $user, string $secret): string
    {
        $issuer = rawurlencode((string) config('app.name', 'QRMASTER'));
        $label = rawurlencode(config('app.name', 'QRMASTER') . ':' . $user->email);

        return "otpauth://totp/{$label}?secret={$secret}&issuer={$issuer}&algorithm=SHA1&digits=6&period=30";
    }

    /**
     * Render a crisp scannable Data URI QR code for Google Authenticator enrollment.
     */
    public function renderSetupQrDataUri(User $user, string $secret): string
    {
        return $this->qrGenerator->generateDataUri($this->getProvisioningUri($user, $secret), [
            'size' => 220,
            'margin' => 2,
            'foreground_color' => '#0f172a',
            'background_color' => '#ffffff',
            'error_correction' => 'M',
        ]);
    }

    /**
     * Compute the 6-digit RFC 6238 TOTP code for a given Base32 secret and Unix timestamp.
     */
    public function getCode(string $secret, ?int $timestamp = null, int $period = 30, int $digits = 6): string
    {
        $timeSlice = (int) floor(($timestamp ?? time()) / $period);
        $binaryKey = $this->base32Decode($secret);

        // 64-bit big-endian counter
        $timeBytes = pack('N*', 0) . pack('N*', $timeSlice);
        $hash = hash_hmac('sha1', $timeBytes, $binaryKey, true);

        $offset = ord(substr($hash, -1)) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );

        $modulo = 10 ** $digits;

        return str_pad((string) ($truncated % $modulo), $digits, '0', STR_PAD_LEFT);
    }

    /**
     * Verify a submitted 6-digit TOTP code against server time (+/- $window 30s intervals).
     */
    public function verifyCode(string $secret, string $submittedCode, int $window = 1, ?int $timestamp = null): bool
    {
        $clean = preg_replace('/\s+/', '', trim($submittedCode));
        if (! preg_match('/^\d{6}$/', (string) $clean)) {
            return false;
        }

        $now = $timestamp ?? time();
        for ($offset = -$window; $offset <= $window; $offset++) {
            $expected = $this->getCode($secret, $now + ($offset * 30));
            if (hash_equals($expected, (string) $clean)) {
                return true;
            }
        }

        return false;
    }

    protected function base32Encode(string $data): string
    {
        $binary = '';
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $binary .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';
        foreach (str_split($binary, 5) as $chunk) {
            if (strlen($chunk) < 5) {
                $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            }
            $encoded .= self::BASE32_ALPHABET[bindec($chunk)];
        }

        return $encoded;
    }

    protected function base32Decode(string $base32): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z2-7]/', '', $base32) ?? '');
        $binary = '';
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $clean[$i]);
            if ($pos === false) {
                continue;
            }
            $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $output = '';
        foreach (str_split($binary, 8) as $byte) {
            if (strlen($byte) === 8) {
                $output .= chr((int) bindec($byte));
            }
        }

        return $output;
    }
}
