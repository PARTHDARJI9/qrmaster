<?php

namespace App\Services\QR;

use App\Models\QRCode as QRCodeModel;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class QRExportService
{
    public function __construct(
        protected QRGeneratorService $generatorService
    ) {}

    /**
     * Standard pixel dimension presets.
     */
    public const SIZE_PRESETS = [
        'small' => 300,
        'medium' => 600,
        'large' => 1200,
        'print' => 2400, // 300 DPI high-resolution
    ];

    /**
     * Paper dimensions in millimeters for DomPDF.
     */
    public const PAPER_SIZES = [
        'a4' => 'a4',
        'letter' => 'letter',
        'a5' => 'a5',
    ];

    /**
     * Multi-QR grid layouts (columns x rows per page).
     */
    public const GRID_LAYOUTS = [
        '1x1' => ['cols' => 1, 'rows' => 1, 'per_page' => 1],
        '2x2' => ['cols' => 2, 'rows' => 2, 'per_page' => 4],
        '2x3' => ['cols' => 2, 'rows' => 3, 'per_page' => 6],
        '3x4' => ['cols' => 3, 'rows' => 4, 'per_page' => 12],
        '4x6' => ['cols' => 4, 'rows' => 6, 'per_page' => 24],
    ];

    /**
     * Resolve pixel size from preset string or custom integer.
     */
    public function resolvePixelSize(int|string|null $size): int
    {
        if (is_string($size) && isset(self::SIZE_PRESETS[strtolower($size)])) {
            return self::SIZE_PRESETS[strtolower($size)];
        }

        $intSize = (int) $size;
        if ($intSize >= 100 && $intSize <= 4000) {
            return $intSize;
        }

        return self::SIZE_PRESETS['medium']; // Default 600px
    }

    /**
     * Export a single QR code in the requested format.
     *
     * @param  array{
     *     size?: int|string,
     *     transparent?: bool,
     *     with_logo?: bool,
     *     with_frame?: bool
     * }  $options
     * @return array{content: string, mime: string, filename: string, extension: string}
     */
    public function exportSingle(QRCodeModel $qrCode, string $format, array $options = []): array
    {
        $format = strtolower($format);
        $size = $this->resolvePixelSize($options['size'] ?? 'medium');
        $design = $qrCode->design;
        $payload = $qrCode->getEffectivePayload();

        $mergedOptions = array_merge([
            'foreground_color' => $design?->foreground_color ?? '#0f172a',
            'background_color' => $design?->background_color ?? '#ffffff',
            'transparent_bg' => (bool) ($options['transparent'] ?? $design?->transparent_bg ?? false),
            'module_shape' => $design?->module_shape ?? 'square',
            'eye_shape' => $design?->eye_shape ?? 'square',
            'eye_color' => $design?->eye_color,
            'error_correction' => $design?->error_correction ?? 'M',
            'logo_path' => ($options['with_logo'] ?? true) ? $design?->logo_path : null,
            'logo_size_percent' => $design?->logo_size_percent ?? 20,
            'frame_type' => ($options['with_frame'] ?? true) ? ($design?->frame_type ?? 'none') : 'none',
            'frame_text' => $design?->frame_text,
            'frame_color' => $design?->frame_color ?? '#ffffff',
            'frame_bg_color' => $design?->frame_bg_color ?? '#0284c7',
        ], $options);
        $mergedOptions['size'] = $size;

        $sanitizedName = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $qrCode->title ?: $qrCode->public_id);
        $baseFilename = "qrmaster-{$sanitizedName}-{$qrCode->public_id}";

        return match ($format) {
            'svg' => [
                'content' => $this->generatorService->generateForModel($qrCode, $mergedOptions),
                'mime' => 'image/svg+xml',
                'filename' => "{$baseFilename}.svg",
                'extension' => 'svg',
            ],
            'png' => [
                'content' => $this->renderRaster($payload, 'png', $mergedOptions),
                'mime' => 'image/png',
                'filename' => "{$baseFilename}-{$size}px.png",
                'extension' => 'png',
            ],
            'jpg', 'jpeg' => [
                'content' => $this->renderRaster($payload, 'jpg', array_merge($mergedOptions, ['transparent_bg' => false])),
                'mime' => 'image/jpeg',
                'filename' => "{$baseFilename}-{$size}px.jpg",
                'extension' => 'jpg',
            ],
            'pdf' => [
                'content' => $this->generateSinglePdf($qrCode, $mergedOptions),
                'mime' => 'application/pdf',
                'filename' => "{$baseFilename}.pdf",
                'extension' => 'pdf',
            ],
            default => throw new InvalidArgumentException("Unsupported export format: [{$format}]. Supported formats are: png, svg, jpg, pdf."),
        };
    }

    /**
     * Render high-resolution raster image (PNG/JPG) using native GD.
     *
     * @param  array<string, mixed>  $options
     */
    public function renderRaster(string $payload, string $format, array $options = []): string
    {
        $size = $this->resolvePixelSize($options['size'] ?? 600);
        $margin = (int) ($options['margin'] ?? 2);
        $moduleShape = $options['module_shape'] ?? 'square';
        $fgHex = $options['foreground_color'] ?? '#0f172a';
        $bgHex = $options['background_color'] ?? '#ffffff';
        $transparent = ! empty($options['transparent_bg']) && $format === 'png';
        $eyeColorHex = $options['eye_color'] ?? $fgHex;

        $hasFrame = ! empty($options['frame_type']) && $options['frame_type'] !== 'none';
        $frameText = $options['frame_text'] ?? (($options['frame_type'] ?? '') === 'scan-here' ? 'SCAN HERE' : 'SCAN ME');
        $frameBgHex = $options['frame_bg_color'] ?? '#0284c7';
        $frameTextHex = $options['frame_color'] ?? '#ffffff';

        $logoPath = $options['logo_path'] ?? null;
        $hasLogo = ! empty($logoPath);

        // Auto upgrade to H error correction when embedding logo
        $ecLevel = $hasLogo ? ErrorCorrectionLevel::H() : $this->resolveEcLevel($options['error_correction'] ?? 'M');

        $qr = Encoder::encode($payload, $ecLevel, 'UTF-8');
        $matrix = $qr->getMatrix();
        $matrixDim = $matrix->getWidth();
        $totalCols = $matrixDim + ($margin * 2);

        // Dimensions
        $qrSize = $size;
        $framePadding = $hasFrame ? (int) max(12, round($size * 0.05)) : 0;
        $frameBottomHeight = $hasFrame ? (int) max(30, round($size * 0.16)) : 0;
        $totalWidth = $qrSize + ($framePadding * 2);
        $totalHeight = $qrSize + ($framePadding * 2) + $frameBottomHeight;

        $img = imagecreatetruecolor($totalWidth, $totalHeight);
        imagealphablending($img, true);

        [$bgR, $bgG, $bgB] = $this->hexToRgbValues($bgHex);
        [$fgR, $fgG, $fgB] = $this->hexToRgbValues($fgHex);
        [$eyeR, $eyeG, $eyeB] = $this->hexToRgbValues($eyeColorHex);

        if ($transparent && ! $hasFrame) {
            imagealphablending($img, false);
            imagesavealpha($img, true);
            $bgColor = imagecolorallocatealpha($img, 0, 0, 0, 127);
        } else {
            $bgColor = imagecolorallocate($img, $bgR, $bgG, $bgB);
        }
        imagefilledrectangle($img, 0, 0, $totalWidth, $totalHeight, $bgColor);

        $fgColor = imagecolorallocate($img, $fgR, $fgG, $fgB);
        $eyeColor = imagecolorallocate($img, $eyeR, $eyeG, $eyeB);

        $qrOffsetX = $framePadding;
        $qrOffsetY = $framePadding;
        $moduleSize = $qrSize / $totalCols;

        $isEye = function (int $x, int $y) use ($matrixDim): bool {
            if ($x < 7 && $y < 7) {
                return true;
            } // Top-left
            if ($x >= ($matrixDim - 7) && $y < 7) {
                return true;
            } // Top-right
            if ($x < 7 && $y >= ($matrixDim - 7)) {
                return true;
            } // Bottom-left

            return false;
        };

        // Draw QR modules
        for ($y = 0; $y < $matrixDim; $y++) {
            for ($x = 0; $x < $matrixDim; $x++) {
                if ($matrix->get($x, $y) === 1) {
                    $color = $isEye($x, $y) ? $eyeColor : $fgColor;
                    $px1 = $qrOffsetX + (int) round(($x + $margin) * $moduleSize);
                    $py1 = $qrOffsetY + (int) round(($y + $margin) * $moduleSize);
                    $px2 = $qrOffsetX + (int) round(($x + $margin + 1) * $moduleSize);
                    $py2 = $qrOffsetY + (int) round(($y + $margin + 1) * $moduleSize);
                    $pw = max(1, $px2 - $px1);
                    $ph = max(1, $py2 - $py1);

                    if (! $isEye($x, $y)) {
                        $cx = $px1 + (int) ($pw / 2);
                        $cy = $py1 + (int) ($ph / 2);
                        $pad = max(1, (int) round($pw * 0.05));

                        match ($moduleShape) {
                            'dots' => imagefilledellipse($img, $cx, $cy, max(2, $pw - $pad), max(2, $ph - $pad), $color),
                            'rounded' => $this->drawRoundedRect($img, $px1, $py1, $px2 - 1, $py2 - 1, (int) round($pw * 0.35), $color),
                            'extra-rounded' => $this->drawRoundedRect($img, $px1, $py1, $px2 - 1, $py2 - 1, (int) round($pw * 0.48), $color),
                            'classy' => $this->drawRoundedRect($img, $px1 + $pad, $py1 + $pad, $px2 - 1 - $pad, $py2 - 1 - $pad, (int) round($pw * 0.4), $color),
                            'diamond' => imagefilledpolygon($img, [
                                $cx, $py1 + $pad,
                                $px2 - 1 - $pad, $cy,
                                $cx, $py2 - 1 - $pad,
                                $px1 + $pad, $cy,
                            ], $color),
                            'star' => imagefilledpolygon($img, [
                                $cx, $py1 + $pad,
                                $cx + (int) round($pw * 0.18), $cy - (int) round($ph * 0.18),
                                $px2 - 1 - $pad, $cy,
                                $cx + (int) round($pw * 0.18), $cy + (int) round($ph * 0.18),
                                $cx, $py2 - 1 - $pad,
                                $cx - (int) round($pw * 0.18), $cy + (int) round($ph * 0.18),
                                $px1 + $pad, $cy,
                                $cx - (int) round($pw * 0.18), $cy - (int) round($ph * 0.18),
                            ], $color),
                            'bars-h' => $this->drawRoundedRect($img, $px1, $py1 + $pad, $px2 - 1, $py2 - 1 - $pad, (int) round($ph * 0.3), $color),
                            'bars-v' => $this->drawRoundedRect($img, $px1 + $pad, $py1, $px2 - 1 - $pad, $py2 - 1, (int) round($pw * 0.3), $color),
                            default => imagefilledrectangle($img, $px1, $py1, $px2 - 1, $py2 - 1, $color),
                        };
                    } else {
                        $eyeShape = $options['eye_shape'] ?? 'square';
                        if (in_array($eyeShape, ['circle', 'soft-rounded', 'rounded', 'leaf'], true)) {
                            $this->drawRoundedRect($img, $px1, $py1, $px2 - 1, $py2 - 1, (int) round($pw * 0.25), $color);
                        } else {
                            imagefilledrectangle($img, $px1, $py1, $px2 - 1, $py2 - 1, $color);
                        }
                    }
                }
            }
        }

        // Embed Logo if present
        if ($hasLogo) {
            $this->overlayLogoOnGd($img, $logoPath, $qrOffsetX, $qrOffsetY, $qrSize, (int) ($options['logo_size_percent'] ?? 20), $bgHex);
        }

        // Draw Frame Banner
        if ($hasFrame) {
            [$fbgR, $fbgG, $fbgB] = $this->hexToRgbValues($frameBgHex);
            $frameBg = imagecolorallocate($img, $fbgR, $fbgG, $fbgB);
            [$ftR, $ftG, $ftB] = $this->hexToRgbValues($frameTextHex);
            $frameTextColor = imagecolorallocate($img, $ftR, $ftG, $ftB);

            $bannerX1 = $framePadding;
            $bannerY1 = $qrSize + $framePadding + (int) round($framePadding * 0.2);
            $bannerX2 = $totalWidth - $framePadding;
            $bannerY2 = $totalHeight - (int) round($framePadding * 0.4);

            imagefilledrectangle($img, $bannerX1, $bannerY1, $bannerX2, $bannerY2, $frameBg);

            $fontFile = $this->resolveFontFile();
            if ($fontFile && function_exists('imagettftext')) {
                $fontSize = max(10, (int) round($frameBottomHeight * 0.32));
                $bbox = @imagettfbbox($fontSize, 0, $fontFile, $frameText);
                if ($bbox) {
                    $textWidth = abs($bbox[4] - $bbox[0]);
                    $textHeight = abs($bbox[5] - $bbox[1]);
                    $textX = (int) round(($totalWidth - $textWidth) / 2);
                    $textY = (int) round($bannerY1 + (($bannerY2 - $bannerY1 + $textHeight) / 2));
                    @imagettftext($img, $fontSize, 0, $textX, $textY, $frameTextColor, $fontFile, $frameText);
                } else {
                    $this->drawFallbackText($img, $frameText, $totalWidth, $bannerY1, $bannerY2, $frameTextColor);
                }
            } else {
                $this->drawFallbackText($img, $frameText, $totalWidth, $bannerY1, $bannerY2, $frameTextColor);
            }
        }

        ob_start();
        if ($format === 'png') {
            imagepng($img, null, 9);
        } else {
            imagejpeg($img, null, 95);
        }
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return $binary;
    }

    /**
     * Overlay logo onto GD image canvas.
     */
    protected function overlayLogoOnGd(\GdImage $canvas, string $logoSource, int $offsetX, int $offsetY, int $qrSize, int $percent, string $bgHex): void
    {
        $logoData = null;
        if (Storage::disk('public')->exists($logoSource)) {
            $logoData = Storage::disk('public')->get($logoSource);
        } elseif (file_exists($logoSource)) {
            $logoData = file_get_contents($logoSource);
        }

        if (! $logoData) {
            return;
        }

        $logoImg = @imagecreatefromstring($logoData);
        if (! $logoImg) {
            return;
        }

        $logoW = imagesx($logoImg);
        $logoH = imagesy($logoImg);

        $targetW = (int) round($qrSize * ($percent / 100));
        $targetH = (int) round($targetW * ($logoH / max(1, $logoW)));

        $targetX = $offsetX + (int) round(($qrSize - $targetW) / 2);
        $targetY = $offsetY + (int) round(($qrSize - $targetH) / 2);

        // Draw protective background padding behind logo
        $pad = (int) max(4, round($targetW * 0.1));
        [$bgR, $bgG, $bgB] = $this->hexToRgbValues($bgHex);
        $padColor = imagecolorallocate($canvas, $bgR, $bgG, $bgB);
        imagefilledrectangle($canvas, $targetX - $pad, $targetY - $pad, $targetX + $targetW + $pad, $targetY + $targetH + $pad, $padColor);

        // Resample logo onto canvas
        imagecopyresampled($canvas, $logoImg, $targetX, $targetY, 0, 0, $targetW, $targetH, $logoW, $logoH);
        imagedestroy($logoImg);
    }

    /**
     * Render single-item PDF card.
     *
     * @param  array<string, mixed>  $options
     */
    public function generateSinglePdf(QRCodeModel $qrCode, array $options = []): string
    {
        $svg = $this->generatorService->generateForModel($qrCode, array_merge([
            'size' => 400,
        ], $options));

        $html = view('qr.export.single-pdf', [
            'qrCode' => $qrCode,
            'svg' => $svg,
            'options' => $options,
        ])->render();

        $pdf = Pdf::loadHTML($html)
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);

        return $pdf->output();
    }

    /**
     * Generate multi-QR print sheet PDF (stickers, table cards, badge grids).
     *
     * @param  array{
     *     paper_size?: string,
     *     orientation?: string,
     *     grid?: string,
     *     copies?: int,
     *     cut_lines?: bool,
     *     show_label?: bool,
     *     margin?: string,
     *     alignment?: string
     * }  $config
     */
    public function generatePrintSheet(QRCodeModel $qrCode, array $config = []): string
    {
        $paperSize = strtolower($config['paper_size'] ?? 'a4');
        if (! isset(self::PAPER_SIZES[$paperSize])) {
            $paperSize = 'a4';
        }

        $orientation = strtolower($config['orientation'] ?? 'portrait');
        if (! in_array($orientation, ['portrait', 'landscape'], true)) {
            $orientation = 'portrait';
        }

        $gridKey = $config['grid'] ?? '2x3';
        $grid = self::GRID_LAYOUTS[$gridKey] ?? self::GRID_LAYOUTS['2x3'];

        $copies = max(1, min(96, (int) ($config['copies'] ?? $grid['per_page'])));
        $cutLines = (bool) ($config['cut_lines'] ?? true);
        $showLabel = (bool) ($config['show_label'] ?? true);
        $margin = $config['margin'] ?? 'standard'; // compact, standard, relaxed
        $alignment = $config['alignment'] ?? 'center';

        // Render SVG for cell embedding
        $svg = $this->generatorService->generateForModel($qrCode, [
            'size' => 240,
        ]);

        $html = view('qr.export.print-sheet-pdf', [
            'qrCode' => $qrCode,
            'svg' => $svg,
            'grid' => $grid,
            'gridKey' => $gridKey,
            'copies' => $copies,
            'cutLines' => $cutLines,
            'showLabel' => $showLabel,
            'margin' => $margin,
            'alignment' => $alignment,
            'paperSize' => $paperSize,
            'orientation' => $orientation,
        ])->render();

        $pdf = Pdf::loadHTML($html)
            ->setPaper($paperSize, $orientation)
            ->setOption('isHtml5ParserEnabled', true);

        return $pdf->output();
    }

    /**
     * Draw a rounded rectangle on a GD canvas.
     */
    protected function drawRoundedRect(\GdImage $img, int $x1, int $y1, int $x2, int $y2, int $radius, int $color): void
    {
        $radius = min($radius, (int) floor(($x2 - $x1) / 2), (int) floor(($y2 - $y1) / 2));
        if ($radius <= 1) {
            imagefilledrectangle($img, $x1, $y1, $x2, $y2, $color);

            return;
        }

        imagefilledrectangle($img, $x1 + $radius, $y1, $x2 - $radius, $y2, $color);
        imagefilledrectangle($img, $x1, $y1 + $radius, $x2, $y2 - $radius, $color);

        imagefilledellipse($img, $x1 + $radius, $y1 + $radius, $radius * 2, $radius * 2, $color);
        imagefilledellipse($img, $x2 - $radius, $y1 + $radius, $radius * 2, $radius * 2, $color);
        imagefilledellipse($img, $x1 + $radius, $y2 - $radius, $radius * 2, $radius * 2, $color);
        imagefilledellipse($img, $x2 - $radius, $y2 - $radius, $radius * 2, $radius * 2, $color);
    }

    /**
     * Draw fallback bitmap text when TrueType fonts are not available.
     */
    protected function drawFallbackText(\GdImage $img, string $text, int $totalWidth, int $bannerY1, int $bannerY2, int $color): void
    {
        $font = 5;
        $textWidth = imagefontwidth($font) * strlen($text);
        $textHeight = imagefontheight($font);
        $textX = (int) round(($totalWidth - $textWidth) / 2);
        $textY = (int) round($bannerY1 + (($bannerY2 - $bannerY1 - $textHeight) / 2));
        imagestring($img, $font, $textX, $textY, $text, $color);
    }

    /**
     * Resolve font file path if available on system.
     */
    protected function resolveFontFile(): ?string
    {
        $candidates = [
            'C:\\Windows\\Fonts\\arial.ttf',
            'C:\\Windows\\Fonts\\segoeui.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
        ];

        foreach ($candidates as $font) {
            if (file_exists($font)) {
                return $font;
            }
        }

        return null;
    }

    /**
     * Convert Hex string to RGB array.
     *
     * @return array{0: int, 1: int, 2: int}
     */
    protected function hexToRgbValues(string $hex): array
    {
        $clean = ltrim($hex, '#');
        if (strlen($clean) === 3) {
            $clean = $clean[0].$clean[0].$clean[1].$clean[1].$clean[2].$clean[2];
        }

        return [
            (int) hexdec(substr($clean, 0, 2)),
            (int) hexdec(substr($clean, 2, 2)),
            (int) hexdec(substr($clean, 4, 2)),
        ];
    }

    /**
     * Resolve Error Correction Level instance.
     */
    protected function resolveEcLevel(string $level): ErrorCorrectionLevel
    {
        return match (strtoupper($level)) {
            'L' => ErrorCorrectionLevel::L(),
            'Q' => ErrorCorrectionLevel::Q(),
            'H' => ErrorCorrectionLevel::H(),
            default => ErrorCorrectionLevel::M(),
        };
    }
}
