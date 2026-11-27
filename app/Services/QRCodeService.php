<?php

namespace App\Services;

use App\Models\Link;
use App\Models\QRCode as QRCodeModel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Storage;

class QRCodeService
{
    /**
     * Generate an SVG QR code string for any given URL or text.
     */
    public function generateSvg(string $data, int $size = 300, int $margin = 2): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, $margin),
            new SvgImageBackEnd()
        );

        $writer = new Writer($renderer);

        return $writer->writeString($data);
    }

    /**
     * Build full URL with UTM campaign parameters attached.
     *
     * @param  array{
     *     utm_source?: ?string,
     *     utm_medium?: ?string,
     *     utm_campaign?: ?string,
     *     utm_term?: ?string,
     *     utm_content?: ?string
     * }  $utmParams
     */
    public function buildUrlWithUtm(string $baseUrl, array $utmParams = []): string
    {
        $filtered = array_filter($utmParams, fn ($val) => ! empty($val));
        if (empty($filtered)) {
            return $baseUrl;
        }

        $query = http_build_query($filtered);
        $separator = str_contains($baseUrl, '?') ? '&' : '?';

        return $baseUrl . $separator . $query;
    }

    /**
     * Get or create QR code SVG representation for a link.
     * Directly encodes the original destination URL (with optional UTM tags).
     */
    public function getSvgForLink(Link $link, array $utmParams = [], int $size = 300): string
    {
        $targetUrl = $this->buildUrlWithUtm($link->original_url, $utmParams);

        return $this->generateSvg($targetUrl, $size);
    }

    /**
     * Persist or retrieve QR code record for a link in storage.
     */
    public function saveQrCodeRecord(Link $link, string $format = 'svg', int $size = 300): QRCodeModel
    {
        $svgContent = $this->generateSvg($link->original_url, $size);

        $relativePath = 'qrcodes/' . $link->slug . '.' . $format;
        Storage::disk('public')->put($relativePath, $svgContent);

        return QRCodeModel::updateOrCreate(
            ['link_id' => $link->id, 'format' => $format],
            [
                'file_path' => $relativePath,
                'name' => $link->title ?: $link->slug,
                'destination_url' => $link->original_url,
                'mode' => 'static',
            ]
        );
    }
}
