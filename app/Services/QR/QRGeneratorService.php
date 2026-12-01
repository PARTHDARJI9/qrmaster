<?php

namespace App\Services\QR;

use App\Models\QRCode as QRCodeModel;
use App\Models\QRDesign;
use App\Services\QR\Geometry\CustomEye;
use App\Services\QR\Geometry\CustomModule;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Color\Alpha;
use BaconQrCode\Renderer\Color\ColorInterface;
use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\RendererStyle\EyeFill;
use BaconQrCode\Renderer\Eye\EyeInterface;
use BaconQrCode\Renderer\Eye\ModuleEye;
use BaconQrCode\Renderer\Eye\PointyEye;
use BaconQrCode\Renderer\Eye\SimpleCircleEye;
use BaconQrCode\Renderer\Eye\SquareEye;
use BaconQrCode\Renderer\Image\EpsImageBackEnd;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Module\DotsModule;
use BaconQrCode\Renderer\Module\ModuleInterface;
use BaconQrCode\Renderer\Module\RoundnessModule;
use BaconQrCode\Renderer\Module\SquareModule;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class QRGeneratorService
{
    /**
     * Generate an SVG QR code string with comprehensive customization.
     *
     * @param  array{
     *     size?: int,
     *     margin?: int,
     *     foreground_color?: string,
     *     background_color?: string,
     *     transparent_bg?: bool,
     *     error_correction?: string,
     *     module_shape?: string,
     *     eye_shape?: string,
     *     eye_color?: ?string,
     *     logo_path?: ?string,
     *     logo_size_percent?: int,
     *     frame_type?: string,
     *     frame_text?: ?string,
     *     frame_color?: ?string,
     *     frame_bg_color?: ?string
     * }  $options
     */
    public function generateSvg(string $data, array $options = []): string
    {
        if (trim($data) === '') {
            throw new InvalidArgumentException('QR code data payload cannot be empty.');
        }

        $size = (int) ($options['size'] ?? config('qrmaster.qr.default_size', 300));
        $margin = (int) ($options['margin'] ?? config('qrmaster.qr.default_margin', 2));
        $moduleShape = $options['module_shape'] ?? 'square';
        $eyeShape = $options['eye_shape'] ?? 'square';

        // Automatically upgrade error correction to H (30%) if embedding a logo
        $hasLogo = ! empty($options['logo_path']);
        $ecString = $hasLogo ? 'H' : ($options['error_correction'] ?? config('qrmaster.qr.default_error_correction', 'M'));
        $ecLevel = $this->resolveErrorCorrection($ecString);

        // Resolve geometry and styles
        $module = $this->resolveModule($moduleShape);
        $eye = $this->resolveEye($eyeShape, $module);
        $fill = $this->resolveFill($options);

        $style = new RendererStyle($size, $margin, $module, $eye, $fill);
        $renderer = new ImageRenderer($style, new SvgImageBackEnd());
        $writer = new Writer($renderer);

        $svg = $writer->writeString($data, Encoder::DEFAULT_BYTE_MODE_ENCODING, $ecLevel);

        // Embed center logo if provided
        if ($hasLogo) {
            $logoPercent = (int) ($options['logo_size_percent'] ?? 20);
            $svg = $this->embedLogoInSvg($svg, (string) $options['logo_path'], $size, $logoPercent);
        }

        // Apply visual frame if requested
        $frameType = $options['frame_type'] ?? 'none';
        if ($frameType !== 'none' && ! empty($frameType)) {
            $svg = $this->applyFrameToSvg($svg, $options, $size);
        }

        return $svg;
    }

    /**
     * Generate an Encapsulated PostScript (EPS) vector representation.
     */
    public function generateEps(string $data, array $options = []): string
    {
        if (trim($data) === '') {
            throw new InvalidArgumentException('QR code data payload cannot be empty.');
        }

        $size = (int) ($options['size'] ?? 300);
        $margin = (int) ($options['margin'] ?? 2);
        $module = $this->resolveModule($options['module_shape'] ?? 'square');
        $eye = $this->resolveEye($options['eye_shape'] ?? 'square', $module);
        $fill = $this->resolveFill($options);
        $ecLevel = $this->resolveErrorCorrection($options['error_correction'] ?? 'M');

        $style = new RendererStyle($size, $margin, $module, $eye, $fill);
        $renderer = new ImageRenderer($style, new EpsImageBackEnd());
        $writer = new Writer($renderer);

        return $writer->writeString($data, Encoder::DEFAULT_BYTE_MODE_ENCODING, $ecLevel);
    }

    /**
     * Generate an inline Data URI (data:image/svg+xml;base64,...) for real-time browser preview.
     */
    public function generateDataUri(string $data, array $options = []): string
    {
        $svg = $this->generateSvg($data, $options);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Render QR code for an Eloquent QRCode model instance.
     */
    public function generateForModel(QRCodeModel $qrCode, array $overrides = []): string
    {
        $payload = $qrCode->getEffectivePayload();

        $designOptions = [];
        if ($qrCode->relationLoaded('design') && $qrCode->design) {
            $designOptions = $qrCode->design->toDesignArray();
        } elseif ($qrCode->design_id) {
            $design = QRDesign::find($qrCode->design_id);
            if ($design) {
                $designOptions = $design->toDesignArray();
            }
        }

        $mergedOptions = array_merge($designOptions, $overrides);

        return $this->generateSvg($payload, $mergedOptions);
    }

    /**
     * Render inline Data URI for an Eloquent QRCode model instance.
     */
    public function generateDataUriForModel(QRCodeModel $qrCode, array $overrides = []): string
    {
        $svg = $this->generateForModel($qrCode, $overrides);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /*
    |--------------------------------------------------------------------------
    | Style & Fill Resolvers
    |--------------------------------------------------------------------------
    */

    /**
     * Supported Module Patterns metadata (single source of truth for UI & Studio).
     *
     * @return array<string, array{label: string, desc: string}>
     */
    public static function moduleShapes(): array
    {
        return [
            'square' => ['label' => 'Classic', 'desc' => 'Sharp square blocks'],
            'rounded' => ['label' => 'Rounded', 'desc' => 'Soft curved corners'],
            'extra-rounded' => ['label' => 'Fluid', 'desc' => 'Smooth liquid blobs'],
            'dots' => ['label' => 'Dots', 'desc' => 'Circular dot matrix'],
            'classy' => ['label' => 'Classy', 'desc' => 'Diagonal petal leaves'],
            'diamond' => ['label' => 'Diamond', 'desc' => '45° luxury rhombus'],
            'star' => ['label' => 'Sparkle', 'desc' => '4-point star pattern'],
            'bars-h' => ['label' => 'Bars', 'desc' => 'Connected pill stripes'],
        ];
    }

    /**
     * Supported Corner Eye Styles metadata.
     *
     * @return array<string, array{label: string, desc: string}>
     */
    public static function eyeShapes(): array
    {
        return [
            'square' => ['label' => 'Square', 'desc' => 'Classic crisp frame'],
            'soft-rounded' => ['label' => 'Squircle', 'desc' => 'Smooth rounded frame'],
            'circle' => ['label' => 'Circle', 'desc' => 'Circular ring & dot'],
            'rounded' => ['label' => 'Drop', 'desc' => 'Pointy corner leaf'],
            'leaf' => ['label' => 'Leaf', 'desc' => 'Double petal corners'],
            'diamond' => ['label' => 'Diamond', 'desc' => 'Bevelled gem corner'],
            'dot-box' => ['label' => 'Box + Dot', 'desc' => 'Square rim, circle core'],
            'shield' => ['label' => 'Tech', 'desc' => 'Chamfered cyber edge'],
        ];
    }

    /**
     * Resolve module shape implementation.
     */
    protected function resolveModule(string $shape): ModuleInterface
    {
        return match (strtolower($shape)) {
            'dots' => new DotsModule(0.86),
            'rounded' => new RoundnessModule(0.72),
            'extra-rounded' => new RoundnessModule(1.0),
            'diamond', 'star', 'classy', 'bars-h', 'bars-v' => new CustomModule(strtolower($shape)),
            default => SquareModule::instance(),
        };
    }

    /**
     * Resolve corner eye styling.
     */
    protected function resolveEye(string $shape, ModuleInterface $module): EyeInterface
    {
        return match (strtolower($shape)) {
            'circle', 'soft-rounded', 'leaf', 'diamond', 'shield' => new CustomEye(strtolower($shape)),
            'dot-box' => SimpleCircleEye::instance(),
            'rounded' => PointyEye::instance(),
            'square' => SquareEye::instance(),
            default => new ModuleEye($module),
        };
    }

    /**
     * Resolve BaconQrCode Error Correction Level.
     */
    protected function resolveErrorCorrection(string $level): ErrorCorrectionLevel
    {
        return match (strtoupper($level)) {
            'L' => ErrorCorrectionLevel::L(),
            'Q' => ErrorCorrectionLevel::Q(),
            'H' => ErrorCorrectionLevel::H(),
            default => ErrorCorrectionLevel::M(),
        };
    }

    /**
     * Resolve Fill colors (Foreground, Background, Transparency, Eyes).
     */
    protected function resolveFill(array $options): Fill
    {
        $fgHex = $options['foreground_color'] ?? config('qrmaster.qr.default_foreground', '#1e293b');
        $bgHex = $options['background_color'] ?? config('qrmaster.qr.default_background', '#ffffff');
        $transparent = (bool) ($options['transparent_bg'] ?? false);

        $fgRgb = $this->hexToRgb($fgHex);
        $bgRgb = $transparent ? new Alpha(0, new Rgb(255, 255, 255)) : $this->hexToRgb($bgHex);

        $eyeHex = $options['eye_color'] ?? null;
        if (! empty($eyeHex)) {
            $eyeRgb = $this->hexToRgb($eyeHex);
            $eyeFill = EyeFill::uniform($eyeRgb);

            return Fill::withForegroundColor($bgRgb, $fgRgb, $eyeFill, $eyeFill, $eyeFill);
        }

        return Fill::uniformColor($bgRgb, $fgRgb);
    }

    /**
     * Convert Hex string (#rrggbb or #rgb) to BaconQrCode Rgb color.
     */
    public function hexToRgb(string $hex): Rgb
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $r = hexdec(str_repeat(substr($hex, 0, 1), 2));
            $g = hexdec(str_repeat(substr($hex, 1, 1), 2));
            $b = hexdec(str_repeat(substr($hex, 2, 1), 2));
        } else {
            $r = hexdec(substr($hex, 0, 2) ?: '00');
            $g = hexdec(substr($hex, 2, 2) ?: '00');
            $b = hexdec(substr($hex, 4, 2) ?: '00');
        }

        return new Rgb($r, $g, $b);
    }

    /*
    |--------------------------------------------------------------------------
    | SVG Enhancements (Logo & Frame Injections)
    |--------------------------------------------------------------------------
    */

    /**
     * Inject an embedded center logo into the generated SVG.
     */
    public function embedLogoInSvg(string $svg, string $logoSource, int $size, int $percent = 20): string
    {
        $percent = max(10, min(30, $percent)); // Restrict between 10% and 30% to maintain readability
        $logoSize = (int) round(($size * $percent) / 100);
        $offset = (int) round(($size - $logoSize) / 2);

        // Resolve logo URI
        $logoUri = $this->resolveLogoDataUri($logoSource);
        if (empty($logoUri)) {
            return $svg;
        }

        // Padding around the center badge
        $pad = (int) round($logoSize * 0.15);
        $badgeX = $offset - $pad;
        $badgeY = $offset - $pad;
        $badgeSize = $logoSize + ($pad * 2);
        $radius = (int) round($badgeSize * 0.18);

        // Build SVG elements for center white protective badge and image
        $badgeElement = sprintf(
            '<rect x="%d" y="%d" width="%d" height="%d" rx="%d" fill="#ffffff" stroke="#e2e8f0" stroke-width="1.5" />',
            $badgeX,
            $badgeY,
            $badgeSize,
            $badgeSize,
            $radius
        );

        $imageElement = sprintf(
            '<image href="%s" x="%d" y="%d" width="%d" height="%d" preserveAspectRatio="xMidYMid meet" />',
            htmlspecialchars($logoUri, ENT_XML1),
            $offset,
            $offset,
            $logoSize,
            $logoSize
        );

        // Inject elements right before </svg>
        return str_replace('</svg>', "  {$badgeElement}\n  {$imageElement}\n</svg>", $svg);
    }

    /**
     * Resolve logo source (file path, storage relative path, or raw base64 data URI).
     */
    protected function resolveLogoDataUri(string $source): ?string
    {
        if (str_starts_with($source, 'data:image/')) {
            return $source;
        }

        $disk = config('qrmaster.storage.disk', 'public');
        if (Storage::disk($disk)->exists($source)) {
            $mime = Storage::disk($disk)->mimeType($source) ?: 'image/png';
            $content = Storage::disk($disk)->get($source);
            return 'data:' . $mime . ';base64,' . base64_encode($content);
        }

        if (file_exists($source) && is_readable($source)) {
            $mime = mime_content_type($source) ?: 'image/png';
            $content = file_get_contents($source);
            return 'data:' . $mime . ';base64,' . base64_encode($content);
        }

        return null;
    }

    /**
     * Wrap the QR code inside an attractive visual frame (e.g. "SCAN ME", "card", "top_banner").
     */
    public function applyFrameToSvg(string $svg, array $options, int $size): string
    {
        $frameType = $options['frame_type'] ?? 'scan_me';
        $frameText = htmlspecialchars($options['frame_text'] ?? 'SCAN ME', ENT_XML1);
        $frameColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', $options['frame_color'] ?? '') ? $options['frame_color'] : '#ffffff';
        $frameBgColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', $options['frame_bg_color'] ?? '') ? $options['frame_bg_color'] : '#2563eb';
        $frameFont = preg_replace('/[^a-zA-Z0-9_\-\s,]/', '', $options['frame_font'] ?? 'Inter, -apple-system, sans-serif');

        $innerContent = preg_replace('/^<svg[^>]*>|<\/svg>$/s', '', trim($svg));

        if ($frameType === 'scan_me' || $frameType === 'banner') {
            $bannerHeight = 56;
            $framePadding = 20;
            $totalWidth = $size + ($framePadding * 2);
            $totalHeight = $size + ($framePadding * 2) + $bannerHeight;
            $bannerY = $size + $framePadding + 8;
            $textX = (int) round($size / 2);

            return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$totalWidth}" height="{$totalHeight}" viewBox="0 0 {$totalWidth} {$totalHeight}">
  <!-- Frame Background Card -->
  <rect x="0" y="0" width="{$totalWidth}" height="{$totalHeight}" rx="16" fill="#ffffff" stroke="#e2e8f0" stroke-width="2" />
  
  <!-- Centered Inner QR Code -->
  <g transform="translate({$framePadding}, {$framePadding})">
    {$innerContent}
  </g>

  <!-- Frame Call-To-Action Banner -->
  <g transform="translate({$framePadding}, {$bannerY})">
    <rect x="0" y="0" width="{$size}" height="42" rx="10" fill="{$frameBgColor}" />
    <text x="{$textX}" y="26" fill="{$frameColor}" font-family="{$frameFont}" font-size="14" font-weight="700" letter-spacing="1" text-anchor="middle">
      {$frameText}
    </text>
  </g>
</svg>
SVG;
        }

        if ($frameType === 'top_banner') {
            $bannerHeight = 56;
            $framePadding = 20;
            $totalWidth = $size + ($framePadding * 2);
            $totalHeight = $size + ($framePadding * 2) + $bannerHeight;
            $textX = (int) round($size / 2);
            $qrY = $framePadding + $bannerHeight;

            return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$totalWidth}" height="{$totalHeight}" viewBox="0 0 {$totalWidth} {$totalHeight}">
  <!-- Frame Background Card -->
  <rect x="0" y="0" width="{$totalWidth}" height="{$totalHeight}" rx="16" fill="#ffffff" stroke="#e2e8f0" stroke-width="2" />
  
  <!-- Top CTA Banner -->
  <g transform="translate({$framePadding}, {$framePadding})">
    <rect x="0" y="0" width="{$size}" height="42" rx="10" fill="{$frameBgColor}" />
    <text x="{$textX}" y="26" fill="{$frameColor}" font-family="{$frameFont}" font-size="14" font-weight="700" letter-spacing="1" text-anchor="middle">
      {$frameText}
    </text>
  </g>

  <!-- Centered Inner QR Code -->
  <g transform="translate({$framePadding}, {$qrY})">
    {$innerContent}
  </g>
</svg>
SVG;
        }

        if ($frameType === 'card') {
            $headerHeight = 44;
            $footerHeight = 48;
            $framePadding = 24;
            $totalWidth = $size + ($framePadding * 2);
            $totalHeight = $size + ($framePadding * 2) + $headerHeight + $footerHeight;
            $textX = (int) round($size / 2);
            $qrY = $framePadding + $headerHeight;
            $footerY = $qrY + $size + 12;

            return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="{$totalWidth}" height="{$totalHeight}" viewBox="0 0 {$totalWidth} {$totalHeight}">
  <!-- Frame Outer Card -->
  <rect x="0" y="0" width="{$totalWidth}" height="{$totalHeight}" rx="20" fill="#ffffff" stroke="#cbd5e1" stroke-width="2" />
  
  <!-- Card Header Brand -->
  <g transform="translate({$framePadding}, {$framePadding})">
    <text x="{$textX}" y="22" fill="{$frameBgColor}" font-family="{$frameFont}" font-size="16" font-weight="800" letter-spacing="1.5" text-anchor="middle">
      {$frameText}
    </text>
  </g>

  <!-- Centered Inner QR Code -->
  <g transform="translate({$framePadding}, {$qrY})">
    {$innerContent}
  </g>

  <!-- Card Footer Pill -->
  <g transform="translate({$framePadding}, {$footerY})">
    <rect x="0" y="0" width="{$size}" height="36" rx="18" fill="{$frameBgColor}" opacity="0.12" />
    <text x="{$textX}" y="23" fill="{$frameBgColor}" font-family="{$frameFont}" font-size="12" font-weight="600" text-anchor="middle">
      Point Camera to Scan
    </text>
  </g>
</svg>
SVG;
        }

        return $svg;
    }

    /**
     * Analyze scannability of a given design option set.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function analyzeScannability(array $options): array
    {
        /** @var QRScannabilityAnalyzer $analyzer */
        $analyzer = app(QRScannabilityAnalyzer::class);

        return $analyzer->analyze($options);
    }
}
