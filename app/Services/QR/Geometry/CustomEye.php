<?php

declare(strict_types=1);

namespace App\Services\QR\Geometry;

use BaconQrCode\Renderer\Eye\EyeInterface;
use BaconQrCode\Renderer\Path\Path;

/**
 * Custom decorative yet finder-safe QR corner eye geometries.
 *
 * Supports: circle, soft-rounded, leaf, diamond, shield.
 */
final class CustomEye implements EyeInterface
{
    public function __construct(private readonly string $style)
    {
    }

    public function getExternalPath(): Path
    {
        return match ($this->style) {
            'circle' => $this->circleExternal(),
            'soft-rounded' => $this->roundedRectRing(1.4, 0.85),
            'leaf' => $this->leafExternal(),
            'diamond' => $this->chamferedRing(1.75, 1.25),
            'shield' => $this->chamferedRing(0.95, 0.65),
            default => $this->roundedRectRing(1.2, 0.7),
        };
    }

    public function getInternalPath(): Path
    {
        return match ($this->style) {
            'circle' => $this->circleInternal(),
            'soft-rounded' => $this->roundedSquare(1.5, 0.55),
            'leaf' => $this->leafInternal(),
            'diamond' => $this->diamondInternal(),
            'shield' => $this->chamferedSquare(1.5, 0.45),
            default => $this->roundedSquare(1.5, 0.5),
        };
    }

    private function circleExternal(): Path
    {
        return (new Path())
            // Outer circle CW (radius 3.5)
            ->move(3.5, 0)
            ->ellipticArc(3.5, 3.5, 0, false, true, 0, 3.5)
            ->ellipticArc(3.5, 3.5, 0, false, true, -3.5, 0)
            ->ellipticArc(3.5, 3.5, 0, false, true, 0, -3.5)
            ->ellipticArc(3.5, 3.5, 0, false, true, 3.5, 0)
            ->close()
            // Inner cutout circle CCW (radius 2.5)
            ->move(2.5, 0)
            ->ellipticArc(2.5, 2.5, 0, false, false, 0, -2.5)
            ->ellipticArc(2.5, 2.5, 0, false, false, -2.5, 0)
            ->ellipticArc(2.5, 2.5, 0, false, false, 0, 2.5)
            ->ellipticArc(2.5, 2.5, 0, false, false, 2.5, 0)
            ->close();
    }

    private function circleInternal(): Path
    {
        return (new Path())
            ->move(1.5, 0)
            ->ellipticArc(1.5, 1.5, 0, false, true, 0, 1.5)
            ->ellipticArc(1.5, 1.5, 0, false, true, -1.5, 0)
            ->ellipticArc(1.5, 1.5, 0, false, true, 0, -1.5)
            ->ellipticArc(1.5, 1.5, 0, false, true, 1.5, 0)
            ->close();
    }

    private function roundedRectRing(float $rOut, float $rIn): Path
    {
        $path = $this->roundedSquare(3.5, $rOut);

        // Inner hole CCW
        $s = 2.5;
        return $path
            ->move(-$s, -$s + $rIn)
            ->line(-$s, $s - $rIn)
            ->ellipticArc($rIn, $rIn, 0, false, false, -$s + $rIn, $s)
            ->line($s - $rIn, $s)
            ->ellipticArc($rIn, $rIn, 0, false, false, $s, $s - $rIn)
            ->line($s, -$s + $rIn)
            ->ellipticArc($rIn, $rIn, 0, false, false, $s - $rIn, -$s)
            ->line(-$s + $rIn, -$s)
            ->ellipticArc($rIn, $rIn, 0, false, false, -$s, -$s + $rIn)
            ->close();
    }

    private function roundedSquare(float $s, float $r): Path
    {
        return (new Path())
            ->move(-$s + $r, -$s)
            ->line($s - $r, -$s)
            ->ellipticArc($r, $r, 0, false, true, $s, -$s + $r)
            ->line($s, $s - $r)
            ->ellipticArc($r, $r, 0, false, true, $s - $r, $s)
            ->line(-$s + $r, $s)
            ->ellipticArc($r, $r, 0, false, true, -$s, $s - $r)
            ->line(-$s, -$s + $r)
            ->ellipticArc($r, $r, 0, false, true, -$s + $r, -$s)
            ->close();
    }

    private function leafExternal(): Path
    {
        $rOut = 2.3;
        $rIn = 1.55;

        return (new Path())
            // Outer CW: top-left & bottom-right rounded, top-right & bottom-left sharp
            ->move(-3.5 + $rOut, -3.5)
            ->line(3.5, -3.5)
            ->line(3.5, 3.5 - $rOut)
            ->ellipticArc($rOut, $rOut, 0, false, true, 3.5 - $rOut, 3.5)
            ->line(-3.5, 3.5)
            ->line(-3.5, -3.5 + $rOut)
            ->ellipticArc($rOut, $rOut, 0, false, true, -3.5 + $rOut, -3.5)
            ->close()
            // Inner CCW
            ->move(-2.5, -2.5 + $rIn)
            ->line(-2.5, 2.5)
            ->line(2.5 - $rIn, 2.5)
            ->ellipticArc($rIn, $rIn, 0, false, false, 2.5, 2.5 - $rIn)
            ->line(2.5, -2.5)
            ->line(-2.5 + $rIn, -2.5)
            ->ellipticArc($rIn, $rIn, 0, false, false, -2.5, -2.5 + $rIn)
            ->close();
    }

    private function leafInternal(): Path
    {
        $r = 1.05;

        return (new Path())
            ->move(-1.5 + $r, -1.5)
            ->line(1.5, -1.5)
            ->line(1.5, 1.5 - $r)
            ->ellipticArc($r, $r, 0, false, true, 1.5 - $r, 1.5)
            ->line(-1.5, 1.5)
            ->line(-1.5, -1.5 + $r)
            ->ellipticArc($r, $r, 0, false, true, -1.5 + $r, -1.5)
            ->close();
    }

    private function chamferedRing(float $cOut, float $cIn): Path
    {
        $path = $this->chamferedSquare(3.5, $cOut);
        $s = 2.5;

        // Inner CCW octagon hole
        return $path
            ->move(-$s, -$s + $cIn)
            ->line(-$s, $s - $cIn)
            ->line(-$s + $cIn, $s)
            ->line($s - $cIn, $s)
            ->line($s, $s - $cIn)
            ->line($s, -$s + $cIn)
            ->line($s - $cIn, -$s)
            ->line(-$s + $cIn, -$s)
            ->close();
    }

    private function chamferedSquare(float $s, float $c): Path
    {
        return (new Path())
            ->move(-$s + $c, -$s)
            ->line($s - $c, -$s)
            ->line($s, -$s + $c)
            ->line($s, $s - $c)
            ->line($s - $c, $s)
            ->line(-$s + $c, $s)
            ->line(-$s, $s - $c)
            ->line(-$s, -$s + $c)
            ->close();
    }

    private function diamondInternal(): Path
    {
        return (new Path())
            ->move(0, -1.65)
            ->line(1.65, 0)
            ->line(0, 1.65)
            ->line(-1.65, 0)
            ->close();
    }
}
