<?php

namespace App\Services\QR;

use InvalidArgumentException;

class QRPayloadBuilder
{
    /**
     * Standard Website URL.
     */
    public static function url(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            throw new InvalidArgumentException('URL cannot be empty.');
        }

        if (! preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:\/\//', $url)) {
            $url = 'https://' . $url;
        }

        return $url;
    }

    /**
     * Plain Text.
     */
    public static function text(string $text): string
    {
        return trim($text);
    }

    /**
     * Telephone Call.
     */
    public static function phone(string $phone): string
    {
        $clean = preg_replace('/[^\d+]/', '', trim($phone));
        return 'tel:' . $clean;
    }

    /**
     * SMS Message.
     */
    public static function sms(string $phone, string $message = ''): string
    {
        $cleanPhone = preg_replace('/[^\d+]/', '', trim($phone));
        return 'smsto:' . $cleanPhone . ':' . trim($message);
    }

    /**
     * Email Message with Subject and Body.
     */
    public static function email(string $email, string $subject = '', string $body = ''): string
    {
        $email = trim($email);
        $params = [];

        if ($subject !== '') {
            $params['subject'] = $subject;
        }

        if ($body !== '') {
            $params['body'] = $body;
        }

        $query = ! empty($params) ? '?' . http_build_query($params) : '';

        return 'mailto:' . $email . $query;
    }

    /**
     * Wi-Fi Network Configuration.
     * Format: WIFI:T:WPA;S:MySSID;P:MyPassword;H:false;;
     */
    public static function wifi(
        string $ssid,
        string $password = '',
        string $encryption = 'WPA',
        bool $hidden = false
    ): string {
        $ssidEscaped = addcslashes($ssid, '\;,:""');
        $passEscaped = addcslashes($password, '\;,:""');
        $enc = strtoupper($encryption);

        if (! in_array($enc, ['WPA', 'WEP', 'nopass'], true)) {
            $enc = 'WPA';
        }

        $hiddenStr = $hidden ? 'true' : 'false';

        return "WIFI:T:{$enc};S:{$ssidEscaped};P:{$passEscaped};H:{$hiddenStr};;";
    }

    /**
     * vCard 3.0 Electronic Business Card.
     *
     * @param  array{
     *     first_name?: string,
     *     last_name?: string,
     *     organization?: string,
     *     title?: string,
     *     phone_mobile?: string,
     *     phone_work?: string,
     *     email?: string,
     *     website?: string,
     *     street?: string,
     *     city?: string,
     *     state?: string,
     *     postal_code?: string,
     *     country?: string,
     *     note?: string
     * }  $data
     */
    public static function vcard(array $data): string
    {
        $lines = ['BEGIN:VCARD', 'VERSION:3.0'];

        $firstName = $data['first_name'] ?? '';
        $lastName = $data['last_name'] ?? '';
        $fullName = trim("{$firstName} {$lastName}") ?: ($data['organization'] ?? 'Contact');

        $lines[] = "N:{$lastName};{$firstName};;;";
        $lines[] = "FN:{$fullName}";

        if (! empty($data['organization'])) {
            $lines[] = 'ORG:' . $data['organization'];
        }

        if (! empty($data['title'])) {
            $lines[] = 'TITLE:' . $data['title'];
        }

        if (! empty($data['phone_mobile'])) {
            $lines[] = 'TEL;TYPE=CELL,VOICE:' . $data['phone_mobile'];
        }

        if (! empty($data['phone_work'])) {
            $lines[] = 'TEL;TYPE=WORK,VOICE:' . $data['phone_work'];
        }

        if (! empty($data['email'])) {
            $lines[] = 'EMAIL;TYPE=PREF,INTERNET:' . $data['email'];
        }

        if (! empty($data['website'])) {
            $lines[] = 'URL:' . self::url($data['website']);
        }

        $street = $data['street'] ?? '';
        $city = $data['city'] ?? '';
        $state = $data['state'] ?? '';
        $zip = $data['postal_code'] ?? '';
        $country = $data['country'] ?? '';

        if ($street || $city || $state || $zip || $country) {
            $lines[] = "ADR;TYPE=WORK:;;{$street};{$city};{$state};{$zip};{$country}";
        }

        if (! empty($data['note'])) {
            $lines[] = 'NOTE:' . $data['note'];
        }

        $lines[] = 'END:VCARD';

        return implode("\n", $lines);
    }

    /**
     * WhatsApp Direct Chat Link.
     */
    public static function whatsapp(string $phone, string $message = ''): string
    {
        $cleanPhone = preg_replace('/[^\d]/', '', trim($phone));
        $query = $message !== '' ? '?text=' . urlencode($message) : '';

        return 'https://wa.me/' . $cleanPhone . $query;
    }

    /**
     * Indian UPI Payment URL.
     * Format: upi://pay?pa=address@upi&pn=PayeeName&am=150.00&cu=INR&tn=Note
     */
    public static function upi(
        string $vpa,
        string $payeeName = '',
        float|int $amount = 0,
        string $note = '',
        string $currency = 'INR'
    ): string {
        $params = [
            'pa' => trim($vpa),
            'cu' => $currency,
        ];

        if ($payeeName !== '') {
            $params['pn'] = trim($payeeName);
        }

        if ($amount > 0) {
            $params['am'] = number_format((float) $amount, 2, '.', '');
        }

        if ($note !== '') {
            $params['tn'] = trim($note);
        }

        return 'upi://pay?' . http_build_query($params);
    }

    /**
     * Geographical Location (lat, lng).
     */
    public static function geo(float $latitude, float $longitude): string
    {
        return "geo:{$latitude},{$longitude}";
    }

    /**
     * Google Maps Directions / Pin URL.
     */
    public static function googleMaps(float|string $latOrQuery, ?float $lng = null): string
    {
        if ($lng !== null && is_numeric($latOrQuery)) {
            return "https://www.google.com/maps/search/?api=1&query={$latOrQuery},{$lng}";
        }

        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode((string) $latOrQuery);
    }

    /**
     * Calendar Event (iCalendar / vEvent format).
     */
    public static function event(
        string $title,
        string $startIso,
        string $endIso,
        string $location = '',
        string $description = ''
    ): string {
        $dtStart = gmdate('Ymd\THis\Z', strtotime($startIso));
        $dtEnd = gmdate('Ymd\THis\Z', strtotime($endIso));

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//QRMASTER//Studio Event//EN',
            'BEGIN:VEVENT',
            'SUMMARY:' . addcslashes($title, "\n,"),
            "DTSTART:{$dtStart}",
            "DTEND:{$dtEnd}",
        ];

        if ($location !== '') {
            $lines[] = 'LOCATION:' . addcslashes($location, "\n,");
        }

        if ($description !== '') {
            $lines[] = 'DESCRIPTION:' . addcslashes($description, "\n,");
        }

        $lines[] = 'END:VEVENT';
        $lines[] = 'END:VCALENDAR';

        return implode("\n", $lines);
    }

    /**
     * Social Media Profile Link.
     */
    public static function social(string $platform, string $handleOrUrl): string
    {
        $input = trim($handleOrUrl);
        $handle = ltrim($input, '@');

        if (filter_var($input, FILTER_VALIDATE_URL)) {
            return $input;
        }

        return match (strtolower($platform)) {
            'instagram' => "https://instagram.com/{$handle}",
            'facebook' => "https://facebook.com/{$handle}",
            'youtube' => "https://youtube.com/@{$handle}",
            'linkedin' => "https://linkedin.com/in/{$handle}",
            'twitter', 'x' => "https://x.com/{$handle}",
            'telegram' => "https://t.me/{$handle}",
            default => self::url($input),
        };
    }
}
