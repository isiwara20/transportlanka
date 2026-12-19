<?php
declare(strict_types=1);

/**
 * Deterministic visual QR-style SVG matrix generator for boarding passes (offline-safe).
 */
function render_qr_svg(string $payload, int $size = 140): string
{
    $hash = hash('sha256', $payload, true);
    $bits = '';
    for ($i = 0; $i < strlen($hash); $i++) {
        $bits .= str_pad(decbin(ord($hash[$i])), 8, '0', STR_PAD_LEFT);
    }
    $grid = 21;
    $cell = $size / $grid;
    $rects = '';

    $isFinder = function (int $r, int $c) use ($grid): bool {
        return ($r < 7 && $c < 7) || ($r < 7 && $c >= $grid - 7) || ($r >= $grid - 7 && $c < 7);
    };
    $drawFinder = function (int $sr, int $sc) use (&$rects, $cell): void {
        for ($r = 0; $r < 7; $r++) {
            for ($c = 0; $c < 7; $c++) {
                $dark = ($r === 0 || $r === 6 || $c === 0 || $c === 6 || ($r >= 2 && $r <= 4 && $c >= 2 && $c <= 4));
                if ($dark) {
                    $x = round(($sc + $c) * $cell, 2);
                    $y = round(($sr + $r) * $cell, 2);
                    $rects .= '<rect x="' . $x . '" y="' . $y . '" width="' . round($cell, 2) . '" height="' . round($cell, 2) . '" fill="#102C43"/>';
                }
            }
        }
    };

    $drawFinder(0, 0);
    $drawFinder(0, $grid - 7);
    $drawFinder($grid - 7, 0);

    $bitIdx = 0;
    $len = strlen($bits);
    for ($r = 0; $r < $grid; $r++) {
        for ($c = 0; $c < $grid; $c++) {
            if ($isFinder($r, $c)) continue;
            if ($bits[$bitIdx % $len] === '1') {
                $x = round($c * $cell, 2);
                $y = round($r * $cell, 2);
                $rects .= '<rect x="' . $x . '" y="' . $y . '" width="' . round($cell, 2) . '" height="' . round($cell, 2) . '" fill="#102C43"/>';
            }
            $bitIdx++;
        }
    }

    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 ' . $size . ' ' . $size . '" xmlns="http://www.w3.org/2000/svg" style="background:#fff;padding:6px;border:1px solid #cbd5e1;border-radius:8px;">' . $rects . '</svg>';
}
