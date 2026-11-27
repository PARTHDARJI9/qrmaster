<?php

namespace App\Http\Controllers;

use App\Models\Link;
use App\Services\QRCodeService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QRCodeController extends Controller
{
    public function __construct(protected QRCodeService $qrCodeService)
    {
    }

    /**
     * Display the QR Code Management & UTM Builder page.
     */
    public function index(Request $request): View
    {
        $linkId = $request->query('link_id') ? (int) $request->query('link_id') : null;
        $links = Link::orderBy('title')->paginate(12);
        $selectedLink = $linkId ? Link::find($linkId) : ($links->first() ?? null);
        $targetType = $request->query('target_type', 'direct');

        $utmSource = $request->query('utm_source');
        $utmMedium = $request->query('utm_medium');
        $utmCampaign = $request->query('utm_campaign');
        $utmTerm = $request->query('utm_term');
        $utmContent = $request->query('utm_content');

        $utmParams = array_filter([
            'utm_source' => $utmSource,
            'utm_medium' => $utmMedium,
            'utm_campaign' => $utmCampaign,
            'utm_term' => $utmTerm,
            'utm_content' => $utmContent,
        ]);

        $previewSvg = null;
        $previewUrl = null;

        if ($selectedLink) {
            $baseTargetUrl = ($targetType === 'short')
                ? url('/' . $selectedLink->slug)
                : $selectedLink->original_url;

            $previewUrl = $this->qrCodeService->buildUrlWithUtm(
                $baseTargetUrl,
                $utmParams
            );
            $previewSvg = $this->qrCodeService->generateSvg($previewUrl, 260);
        }

        return view('qr.index', compact(
            'links',
            'selectedLink',
            'targetType',
            'utmSource',
            'utmMedium',
            'utmCampaign',
            'utmTerm',
            'utmContent',
            'previewSvg',
            'previewUrl'
        ));
    }

    /**
     * Preview inline SVG for a link.
     */
    public function preview(Request $request, Link $link): Response
    {
        $utmParams = array_filter([
            'utm_source' => $request->query('utm_source'),
            'utm_medium' => $request->query('utm_medium'),
            'utm_campaign' => $request->query('utm_campaign'),
            'utm_term' => $request->query('utm_term'),
            'utm_content' => $request->query('utm_content'),
        ]);

        $size = (int) $request->query('size', 300);
        $targetType = $request->query('target_type', 'direct');
        $svg = $this->qrCodeService->getSvgForLink($link, $utmParams, $size, $targetType);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'no-cache, private',
        ]);
    }

    /**
     * Download the QR code as an SVG attachment.
     */
    public function download(Request $request, Link $link): Response
    {
        $utmParams = array_filter([
            'utm_source' => $request->query('utm_source'),
            'utm_medium' => $request->query('utm_medium'),
            'utm_campaign' => $request->query('utm_campaign'),
            'utm_term' => $request->query('utm_term'),
            'utm_content' => $request->query('utm_content'),
        ]);

        $size = (int) $request->query('size', 400);
        $targetType = $request->query('target_type', 'direct');
        $svg = $this->qrCodeService->getSvgForLink($link, $utmParams, $size, $targetType);
        $filename = 'qrcode-' . $link->slug . '.svg';

        // Persist record
        $this->qrCodeService->saveQrCodeRecord($link, 'svg', $size, $targetType);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
