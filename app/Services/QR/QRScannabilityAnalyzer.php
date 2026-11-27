<?php

namespace App\Services\QR;

class QRScannabilityAnalyzer
{
    /**
     * Minimum contrast ratio recommended for reliable barcode/QR decoding.
     */
    public const MIN_CONTRAST_RATIO = 4.0;
    public const CAUTION_CONTRAST_RATIO = 2.5;

    /**
     * Analyze design attributes and return scannability metrics, contrast ratio, and warnings.
     *
     * @param  array{
     *     foreground_color?: string,
     *     background_color?: string,
     *     transparent_bg?: bool,
     *     margin?: int,
     *     error_correction?: string,
     *     has_logo?: bool,
     *     logo_size_percent?: int,
     *     module_shape?: string,
     *     eye_shape?: string
     * }  $design
     * @return array{
     *     score: int,
     *     grade: string,
     *     contrast_ratio: float,
     *     is_scannable: bool,
     *     warnings: list<string>,
     *     recommendations: list<string>
     * }
     */
    public function analyze(array $design): array
    {
        $fg = $design['foreground_color'] ?? '#1e293b';
        $bg = ! empty($design['transparent_bg']) ? '#ffffff' : ($design['background_color'] ?? '#ffffff');
        $margin = (int) ($design['margin'] ?? 2);
        $ec = strtoupper($design['error_correction'] ?? 'M');
        $hasLogo = ! empty($design['has_logo']);
        $logoSize = (int) ($design['logo_size_percent'] ?? 20);

        $warnings = [];
        $recommendations = [];
        $score = 100;

        // 1. Contrast Ratio Analysis
        $lumFg = $this->calculateRelativeLuminance($fg);
        $lumBg = $this->calculateRelativeLuminance($bg);
        $contrastRatio = $this->calculateContrastRatio($lumFg, $lumBg);

        // Check for inverted color scheme (light on dark)
        if ($lumFg > $lumBg) {
            $score -= 10;
            $warnings[] = 'Inverted colors detected (light foreground on dark background). Some legacy QR scanners may struggle to decode.';
            $recommendations[] = 'Use a dark foreground color with a light background for maximum compatibility.';
        }

        // Evaluate contrast threshold
        if ($contrastRatio < self::CAUTION_CONTRAST_RATIO) {
            $score -= 55;
            $warnings[] = sprintf('Critical low contrast (%.1f:1). The QR code is likely unscannable by camera sensors.', $contrastRatio);
            $recommendations[] = 'Increase color difference between foreground and background to at least 4.5:1.';
        } elseif ($contrastRatio < self::MIN_CONTRAST_RATIO) {
            $score -= 25;
            $warnings[] = sprintf('Moderate contrast (%.1f:1). Scanning might be slow or fail in low-light environments.', $contrastRatio);
            $recommendations[] = 'Darken the foreground or lighten the background to reach 4.0:1 or higher.';
        }

        // 2. Quiet Zone Margin Check
        if ($margin < 2) {
            $score -= 15;
            $warnings[] = 'Narrow quiet zone margin. Scanners need clear boundary space around the QR code matrix.';
            $recommendations[] = 'Set quiet zone margin to at least 2 modules (standard is 4 modules for print).';
        }

        // 3. Logo Placement & Error Correction Check
        if ($hasLogo) {
            if ($logoSize > 30) {
                $score -= 25;
                $warnings[] = sprintf('Logo size is %d%% of the QR code. Covering more than 30%% of modules can break error recovery.', $logoSize);
                $recommendations[] = 'Reduce center logo size to 20-25% to preserve sufficient readable data codewords.';
            } elseif ($logoSize > 25) {
                $score -= 10;
                $recommendations[] = 'Center logo size is at the upper recommended boundary (25%).';
            }

            if (! in_array($ec, ['H', 'Q'], true)) {
                $score -= 15;
                $warnings[] = sprintf("Error correction is set to '%s' with a logo embedded. High (H - 30%%) is strongly recommended.", $ec);
                $recommendations[] = 'Switch error correction to H (30%) so the covered center area is compensated for.';
            }
        }

        // 4. Determine final grade
        $score = max(0, min(100, $score));
        $grade = match (true) {
            $score >= 85 => 'excellent',
            $score >= 70 => 'good',
            $score >= 50 => 'caution',
            default => 'poor',
        };

        $isScannable = $score >= 50 && $contrastRatio >= self::CAUTION_CONTRAST_RATIO;

        return [
            'score' => $score,
            'grade' => $grade,
            'contrast_ratio' => round($contrastRatio, 1),
            'is_scannable' => $isScannable,
            'warnings' => $warnings,
            'recommendations' => $recommendations,
        ];
    }

    /**
     * Compute relative luminance according to WCAG 2.1 specs.
     */
    public function calculateRelativeLuminance(string $hexColor): float
    {
        $rgb = $this->parseHexColor($hexColor);

        $channels = array_map(function (int $channel) {
            $srgb = $channel / 255.0;
            return ($srgb <= 0.03928)
                ? $srgb / 12.92
                : pow(($srgb + 0.055) / 1.055, 2.4);
        }, $rgb);

        return (0.2126 * $channels['r']) + (0.7152 * $channels['g']) + (0.0722 * $channels['b']);
    }

    /**
     * Compute contrast ratio between two luminance values.
     */
    public function calculateContrastRatio(float $lum1, float $lum2): float
    {
        $lighter = max($lum1, $lum2);
        $darker = min($lum1, $lum2);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * Parse hex color into RGB integer array.
     *
     * @return array{r: int, g: int, b: int}
     */
    public function parseHexColor(string $hex): array
    {
        $clean = ltrim(trim($hex), '#');

        if (strlen($clean) === 3) {
            $clean = $clean[0] . $clean[0] . $clean[1] . $clean[1] . $clean[2] . $clean[2];
        }

        if (strlen($clean) !== 6 || ! ctype_xdigit($clean)) {
            // Fallback to dark slate if invalid
            return ['r' => 30, 'g' => 41, 'b' => 59];
        }

        return [
            'r' => (int) hexdec(substr($clean, 0, 2)),
            'g' => (int) hexdec(substr($clean, 2, 2)),
            'b' => (int) hexdec(substr($clean, 4, 2)),
        ];
    }
}
