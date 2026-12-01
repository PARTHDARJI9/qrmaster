<?php

declare(strict_types=1);

namespace App\Services\QR\Geometry;

use BaconQrCode\Encoder\ByteMatrix;
use BaconQrCode\Renderer\Module\ModuleInterface;
use BaconQrCode\Renderer\Path\Path;

/**
 * Custom decorative yet scanner-safe QR module patterns.
 *
 * Supports: diamond, star, classy, bars-h, bars-v.
 */
final class CustomModule implements ModuleInterface
{
    public function __construct(private readonly string $style)
    {
    }

    public function createPath(ByteMatrix $matrix): Path
    {
        $width = $matrix->getWidth();
        $height = $matrix->getHeight();
        $path = new Path();

        if ($this->style === 'bars-h') {
            return $this->createHorizontalBars($matrix, $width, $height);
        }

        if ($this->style === 'bars-v') {
            return $this->createVerticalBars($matrix, $width, $height);
        }

        for ($y = 0; $y < $height; ++$y) {
            for ($x = 0; $x < $width; ++$x) {
                if (! $matrix->get($x, $y)) {
                    continue;
                }

                $path = match ($this->style) {
                    'diamond' => $this->appendDiamond($path, $x, $y),
                    'star' => $this->appendStar($path, $x, $y),
                    'classy' => $this->appendClassy($path, $x, $y),
                    default => $this->appendSquare($path, $x, $y),
                };
            }
        }

        return $path;
    }

    private function appendSquare(Path $path, int $x, int $y): Path
    {
        return $path
            ->move($x, $y)
            ->line($x + 1, $y)
            ->line($x + 1, $y + 1)
            ->line($x, $y + 1)
            ->close();
    }

    private function appendDiamond(Path $path, int $x, int $y): Path
    {
        $pad = 0.04;
        $cx = $x + 0.5;
        $cy = $y + 0.5;

        return $path
            ->move($cx, $y + $pad)
            ->line($x + 1 - $pad, $cy)
            ->line($cx, $y + 1 - $pad)
            ->line($x + $pad, $cy)
            ->close();
    }

    private function appendStar(Path $path, int $x, int $y): Path
    {
        $pad = 0.03;
        $waist = 0.24;
        $cx = $x + 0.5;
        $cy = $y + 0.5;

        return $path
            ->move($cx, $y + $pad)
            ->line($cx + $waist, $cy - $waist)
            ->line($x + 1 - $pad, $cy)
            ->line($cx + $waist, $cy + $waist)
            ->line($cx, $y + 1 - $pad)
            ->line($cx - $waist, $cy + $waist)
            ->line($x + $pad, $cy)
            ->line($cx - $waist, $cy - $waist)
            ->close();
    }

    /**
     * Diagonal leaf / petal module: top-left & bottom-right sharp, top-right & bottom-left rounded.
     */
    private function appendClassy(Path $path, int $x, int $y): Path
    {
        $pad = 0.04;
        $r = 0.44;
        $x1 = $x + $pad;
        $y1 = $y + $pad;
        $x2 = $x + 1 - $pad;
        $y2 = $y + 1 - $pad;

        return $path
            ->move($x1, $y1)
            ->line($x2 - $r, $y1)
            ->ellipticArc($r, $r, 0, false, true, $x2, $y1 + $r)
            ->line($x2, $y2)
            ->line($x1 + $r, $y2)
            ->ellipticArc($r, $r, 0, false, true, $x1, $y2 - $r)
            ->close();
    }

    private function createHorizontalBars(ByteMatrix $matrix, int $width, int $height): Path
    {
        $path = new Path();
        $vPad = 0.09;
        $r = (1 - 2 * $vPad) / 2;

        for ($y = 0; $y < $height; ++$y) {
            $x = 0;
            while ($x < $width) {
                if (! $matrix->get($x, $y)) {
                    ++$x;
                    continue;
                }

                $startX = $x;
                while ($x + 1 < $width && $matrix->get($x + 1, $y)) {
                    ++$x;
                }
                $endX = $x + 1;

                $top = $y + $vPad;
                $bottom = $y + 1 - $vPad;
                $left = $startX + $vPad;
                $right = $endX - $vPad;

                if ($right - $left <= 2 * $r) {
                    $cx = ($startX + $endX) / 2;
                    $cy = $y + 0.5;
                    $path = $path
                        ->move($cx + $r, $cy)
                        ->ellipticArc($r, $r, 0, false, true, $cx, $bottom)
                        ->ellipticArc($r, $r, 0, false, true, $cx - $r, $cy)
                        ->ellipticArc($r, $r, 0, false, true, $cx, $top)
                        ->ellipticArc($r, $r, 0, false, true, $cx + $r, $cy)
                        ->close();
                } else {
                    $path = $path
                        ->move($left + $r, $top)
                        ->line($right - $r, $top)
                        ->ellipticArc($r, $r, 0, false, true, $right - $r, $bottom)
                        ->line($left + $r, $bottom)
                        ->ellipticArc($r, $r, 0, false, true, $left + $r, $top)
                        ->close();
                }

                ++$x;
            }
        }

        return $path;
    }

    private function createVerticalBars(ByteMatrix $matrix, int $width, int $height): Path
    {
        $path = new Path();
        $hPad = 0.09;
        $r = (1 - 2 * $hPad) / 2;

        for ($x = 0; $x < $width; ++$x) {
            $y = 0;
            while ($y < $height) {
                if (! $matrix->get($x, $y)) {
                    ++$y;
                    continue;
                }

                $startY = $y;
                while ($y + 1 < $height && $matrix->get($x, $y + 1)) {
                    ++$y;
                }
                $endY = $y + 1;

                $left = $x + $hPad;
                $right = $x + 1 - $hPad;
                $top = $startY + $hPad;
                $bottom = $endY - $hPad;

                if ($bottom - $top <= 2 * $r) {
                    $cx = $x + 0.5;
                    $cy = ($startY + $endY) / 2;
                    $path = $path
                        ->move($cx + $r, $cy)
                        ->ellipticArc($r, $r, 0, false, true, $cx, $bottom)
                        ->ellipticArc($r, $r, 0, false, true, $cx - $r, $cy)
                        ->ellipticArc($r, $r, 0, false, true, $cx, $top)
                        ->ellipticArc($r, $r, 0, false, true, $cx + $r, $cy)
                        ->close();
                } else {
                    $path = $path
                        ->move($left, $top + $r)
                        ->ellipticArc($r, $r, 0, false, true, $right, $top + $r)
                        ->line($right, $bottom - $r)
                        ->ellipticArc($r, $r, 0, false, true, $left, $bottom - $r)
                        ->close();
                }

                ++$y;
            }
        }

        return $path;
    }
}
