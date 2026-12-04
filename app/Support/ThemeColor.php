<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * The shop's theme colour: one colour (usually taken from the shop's logo) turned into the shades the screens use
 * (the CSS variables --color-brand-50 ... --color-brand-900 that Tailwind's brand-* classes read), and the main colours of a logo.
 *
 * Buttons carry white text on brand-600, so brand-600 is the chosen colour made darker, if needed, until white text on it is
 * readable (WCAG contrast 4.5:1). A very light logo colour such as yellow therefore still gives readable buttons.
 */
final class ThemeColor
{
    /** A neutral blue for a shop that has not chosen a colour yet. */
    public const DEFAULT = '#1d4ed8';

    /** shade => how much white (positive) or black (negative) is mixed into the button colour */
    private const SHADES = [50 => 0.94, 100 => 0.88, 200 => 0.76, 300 => 0.58, 400 => 0.36, 500 => 0.14, 600 => 0.0, 700 => -0.18, 800 => -0.34, 900 => -0.50];

    public static function isHex(mixed $value): bool
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1;
    }

    /** "#ABCDEF" -> "#abcdef"; anything that is not a colour -> the default. */
    public static function normalize(?string $hex): string
    {
        return self::isHex($hex) ? strtolower((string) $hex) : self::DEFAULT;
    }

    /** @return array<int, string> shade => "#rrggbb" */
    public static function palette(?string $hex): array
    {
        $base = self::rgb(self::normalize($hex));
        for ($i = 0; $i < 25 && self::contrast($base, [255, 255, 255]) < 4.5; $i++) {
            $base = self::mix($base, [0, 0, 0], 0.06);
        }

        $out = [];
        foreach (self::SHADES as $shade => $amount) {
            $c = match (true) {
                $amount > 0 => self::mix($base, [255, 255, 255], $amount),
                $amount < 0 => self::mix($base, [0, 0, 0], -$amount),
                default => $base,
            };
            $out[$shade] = self::hex($c);
        }

        return $out;
    }

    /** The CSS that turns the screens to this colour (only hex digits come out, so it is safe to print inside <style>). */
    public static function css(?string $hex): string
    {
        $vars = [];
        foreach (self::palette($hex) as $shade => $c) {
            $vars[] = "--color-brand-{$shade}:{$c}";
        }

        return ':root{'.implode(';', $vars).'}';
    }

    /**
     * The main colours of a logo, most used first (at most $max). White, black, greys and see-through pixels are left out;
     * a logo with no colour at all gives its darkest common shade. Empty when the file is not a readable image.
     *
     * @return list<string>
     */
    public static function fromImage(string $path, int $max = 6): array
    {
        $data = is_file($path) ? @file_get_contents($path) : false;
        $img = $data !== false && $data !== '' ? @imagecreatefromstring($data) : false;
        if ($img === false) {
            return [];
        }
        if (! imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }
        if (imagesx($img) > 96) {
            $small = imagescale($img, 96);
            if ($small !== false) {
                $img = $small;
            }
        }

        $colour = [];
        $plain = [];
        $w = imagesx($img);
        $h = imagesy($img);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $px = imagecolorat($img, $x, $y);
                if ((($px >> 24) & 0x7F) >= 64) {
                    continue;   // see-through
                }
                $c = [($px >> 16) & 0xFF, ($px >> 8) & 0xFF, $px & 0xFF];
                [, $s, $l] = self::hsl($c);
                if ($l > 0.93) {
                    continue;   // white background
                }
                $key = ($c[0] >> 4).'-'.($c[1] >> 4).'-'.($c[2] >> 4);
                if ($s >= 0.25 && $l >= 0.12 && $l <= 0.88) {
                    $colour[$key] = self::add($colour[$key] ?? null, $c);
                } else {
                    $plain[$key] = self::add($plain[$key] ?? null, $c);
                }
            }
        }

        $buckets = $colour !== [] ? $colour : $plain;
        uasort($buckets, fn ($a, $b) => $b['n'] <=> $a['n']);

        $picked = [];
        foreach ($buckets as $b) {
            $c = [(int) round($b['r'] / $b['n']), (int) round($b['g'] / $b['n']), (int) round($b['b'] / $b['n'])];
            foreach ($picked as $p) {
                if (self::distance($p, $c) < 70) {
                    continue 2;   // too close to one already chosen
                }
            }
            $picked[] = $c;
            if (count($picked) >= ($colour !== [] ? $max : 1)) {
                break;
            }
        }

        return array_map(fn ($c) => self::hex($c), $picked);
    }

    /** WCAG contrast ratio of two colours (1 to 21). */
    public static function contrast(array $a, array $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    /** @return array{0: int, 1: int, 2: int} */
    public static function rgb(string $hex): array
    {
        if (! self::isHex($hex)) {
            throw new InvalidArgumentException("Not a colour: [{$hex}]");
        }

        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    /** @param  array{0: int, 1: int, 2: int}  $c */
    public static function hex(array $c): string
    {
        return sprintf('#%02x%02x%02x', max(0, min(255, $c[0])), max(0, min(255, $c[1])), max(0, min(255, $c[2])));
    }

    private static function mix(array $a, array $b, float $t): array
    {
        return [(int) round($a[0] + ($b[0] - $a[0]) * $t), (int) round($a[1] + ($b[1] - $a[1]) * $t), (int) round($a[2] + ($b[2] - $a[2]) * $t)];
    }

    private static function luminance(array $c): float
    {
        $f = function (int $v): float {
            $s = $v / 255;

            return $s <= 0.04045 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $f($c[0]) + 0.7152 * $f($c[1]) + 0.0722 * $f($c[2]);
    }

    /** @return array{0: float, 1: float, 2: float} hue (0-360), saturation and lightness (0-1) */
    private static function hsl(array $c): array
    {
        [$r, $g, $b] = [$c[0] / 255, $c[1] / 255, $c[2] / 255];
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        $d = $max - $min;
        if ($d < 1e-9) {
            return [0.0, 0.0, $l];
        }
        $s = $d / (1 - abs(2 * $l - 1));
        $h = match ($max) {
            $r => 60 * fmod(($g - $b) / $d + 6, 6),
            $g => 60 * (($b - $r) / $d + 2),
            default => 60 * (($r - $g) / $d + 4),
        };

        return [$h, min(1.0, $s), $l];
    }

    private static function distance(array $a, array $b): float
    {
        return sqrt(($a[0] - $b[0]) ** 2 + ($a[1] - $b[1]) ** 2 + ($a[2] - $b[2]) ** 2);
    }

    /** @return array{n: int, r: int, g: int, b: int} */
    private static function add(?array $bucket, array $c): array
    {
        $bucket ??= ['n' => 0, 'r' => 0, 'g' => 0, 'b' => 0];

        return ['n' => $bucket['n'] + 1, 'r' => $bucket['r'] + $c[0], 'g' => $bucket['g'] + $c[1], 'b' => $bucket['b'] + $c[2]];
    }
}
