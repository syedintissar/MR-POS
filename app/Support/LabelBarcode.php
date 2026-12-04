<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use Picqer\Barcode\Barcode;
use Picqer\Barcode\Types\TypeCode128;
use Picqer\Barcode\Types\TypeEan13;
use Picqer\Barcode\Types\TypeEan8;
use Picqer\Barcode\Types\TypeUpcA;
use Throwable;

/**
 * A barcode drawn at a real, standard size, never stretched to fill the label.
 *
 *  - Symbology. A GS1 product number (EAN-13, UPC-A or EAN-8 with a correct check digit, as printed on the maker's box) is printed as
 *    that GS1 barcode. Every other code is printed as Code 128 (ISO/IEC 15417). Retail scanners read both and type back the same text.
 *  - X-dimension (the width of the narrowest bar) is a whole number of printer dots, so every bar prints the same width.
 *    GS1 retail: 0.264 mm or more (80% of the nominal 0.330 mm). Code 128: 0.25 mm (10 mil) or more, the usual minimum for handheld scanners.
 *    Neither is made wider than 0.40 mm: a bigger barcode only takes room from the text.
 *  - Quiet zones (the blank margin a scanner needs on each side): Code 128 10X each side; EAN-13 and UPC-A 11X left, 7X right; EAN-8 7X each side.
 *  - Bar height: at least 6.35 mm (1/4 inch) or 15% of the barcode's width, whichever is more.
 *
 * A GS1 number that does not fit the label at 80% falls back to Code 128 with the same digits. A code that does not fit at all is refused.
 */
final class LabelBarcode
{
    public const CODE128 = 'Code 128';

    public const EAN13 = 'EAN-13';

    public const UPCA = 'UPC-A';

    public const EAN8 = 'EAN-8';

    public const MIN_BAR_HEIGHT_MM = 6.35;

    public const MAX_X_MM = 0.40;

    private const MIN_X_MM = ['gs1' => 0.264, 'code128' => 0.25];

    private const EPSILON = 0.000001;

    /**
     * @param  float  $maxWidthMm  the room across the label, quiet zones included
     * @param  float  $barHeightMm  the height the bars will have
     * @param  int  $dpi  the printer's resolution (dots per inch)
     * @return array{type: string, text: string, svg: string, x_mm: float, width_mm: float, height_mm: float}
     *
     * @throws InvalidArgumentException with a sentence saying why it cannot be printed
     */
    public static function make(string $code, float $maxWidthMm, float $barHeightMm, int $dpi): array
    {
        $code = trim($code);
        if ($code === '' || ! preg_match('/^[ -~]+$/', $code)) {
            throw new InvalidArgumentException("the code \"{$code}\" cannot be printed as a barcode (only plain letters, digits and signs can)");
        }
        if (mb_strlen($code) > 48) {
            throw new InvalidArgumentException("the code \"{$code}\" is too long for a label barcode");
        }

        $needed = null;
        foreach (self::candidates($code) as $c) {
            $modules = $c['barcode']->getWidth() + $c['quiet'][0] + $c['quiet'][1];
            $x = self::moduleWidth($modules, $maxWidthMm, $dpi, self::MIN_X_MM[$c['family']]);
            if ($x === null) {
                $width = $modules * self::smallestX($dpi, self::MIN_X_MM[$c['family']]);
                $needed = $needed === null ? $width : min($needed, $width);

                continue;
            }

            $minHeight = max(self::MIN_BAR_HEIGHT_MM, 0.15 * $c['barcode']->getWidth() * $x);
            if ($barHeightMm + self::EPSILON < $minHeight) {
                throw new InvalidArgumentException(sprintf('there is room for bars %s mm high, but a scanner needs at least %s mm: use a taller label or print less text', self::mm($barHeightMm), self::mm($minHeight)));
            }

            return [
                'type' => $c['type'],
                'text' => $code,
                'svg' => self::svg($c['barcode'], $c['quiet'], $x, $barHeightMm, $code),
                'x_mm' => $x,
                'width_mm' => $modules * $x,
                'height_mm' => $barHeightMm,
            ];
        }

        throw new InvalidArgumentException(sprintf('the code "%s" needs %s mm across to scan reliably and this label has %s mm: choose a wider label or a shorter code', $code, self::mm((float) $needed), self::mm($maxWidthMm)));
    }

    /** The GS1 symbology a code belongs to (null when it is not a valid GS1 number). */
    public static function gs1Type(string $code): ?string
    {
        $type = match (strlen($code)) {
            13 => self::EAN13,
            12 => self::UPCA,
            8 => self::EAN8,
            default => null,
        };

        return $type !== null && ctype_digit($code) && self::checkDigitOk($code) ? $type : null;
    }

    /** "1.5" for 1.5, "0.375" for 0.3754: millimetres as people read them. */
    public static function mm(float $value): string
    {
        $s = rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');

        return $s === '' || $s === '-0' ? '0' : $s;
    }

    /**
     * The ways this code can be drawn, best first.
     *
     * @return list<array{type: string, family: string, barcode: Barcode, quiet: array{0: int, 1: int}}>
     */
    private static function candidates(string $code): array
    {
        $out = [];
        $gs1 = self::gs1Type($code);
        try {
            if ($gs1 === self::EAN13) {
                $out[] = ['type' => self::EAN13, 'family' => 'gs1', 'barcode' => (new TypeEan13)->getBarcode($code), 'quiet' => [11, 7]];
            } elseif ($gs1 === self::UPCA) {
                $out[] = ['type' => self::UPCA, 'family' => 'gs1', 'barcode' => (new TypeUpcA)->getBarcode($code), 'quiet' => [9, 9]];
            } elseif ($gs1 === self::EAN8) {
                $out[] = ['type' => self::EAN8, 'family' => 'gs1', 'barcode' => (new TypeEan8)->getBarcode($code), 'quiet' => [7, 7]];
            }
        } catch (Throwable) {
            // not drawable as GS1 after all: Code 128 below carries the same digits
        }

        try {
            $out[] = ['type' => self::CODE128, 'family' => 'code128', 'barcode' => (new TypeCode128)->getBarcode($code), 'quiet' => [10, 10]];
        } catch (Throwable) {
            if ($out === []) {
                throw new InvalidArgumentException("the code \"{$code}\" cannot be printed as a barcode");
            }
        }

        return $out;
    }

    /** The widest narrow bar (a whole number of printer dots, between the minimum and MAX_X_MM) that lets the barcode fit; null when none does. */
    private static function moduleWidth(int $modules, float $maxWidthMm, int $dpi, float $minX): ?float
    {
        $dot = 25.4 / $dpi;
        $best = null;
        for ($n = 1; $n * $dot <= self::MAX_X_MM + self::EPSILON; $n++) {
            $x = $n * $dot;
            if ($x + self::EPSILON < $minX) {
                continue;
            }
            if ($modules * $x > $maxWidthMm + self::EPSILON) {
                break;
            }
            $best = $x;
        }

        return $best;
    }

    private static function smallestX(int $dpi, float $minX): float
    {
        $dot = 25.4 / $dpi;

        return ceil(($minX - self::EPSILON) / $dot) * $dot;
    }

    /** GS1 check digit (modulo 10, weights 3 and 1 from the right). */
    private static function checkDigitOk(string $digits): bool
    {
        $sum = 0;
        $body = substr($digits, 0, -1);
        $len = strlen($body);
        for ($i = 0; $i < $len; $i++) {
            $sum += (int) $body[$len - 1 - $i] * ($i % 2 === 0 ? 3 : 1);
        }

        return (10 - $sum % 10) % 10 === (int) substr($digits, -1);
    }

    /**
     * The barcode as an SVG whose width and height are in millimetres. One unit of the drawing is one module (X) across, so at 100% print
     * scale every bar is exactly a whole number of X wide. The quiet zones are part of the drawing (blank), so nothing can crowd them.
     *
     * @param  array{0: int, 1: int}  $quiet
     */
    private static function svg(Barcode $barcode, array $quiet, float $x, float $heightMm, string $label): string
    {
        $total = $barcode->getWidth() + $quiet[0] + $quiet[1];
        $rects = '';
        $pos = $quiet[0];
        foreach ($barcode->getBars() as $bar) {
            if ($bar->isBar() && $bar->getWidth() > 0) {
                $rects .= '<rect x="'.$pos.'" y="0" width="'.$bar->getWidth().'" height="1"/>';
            }
            $pos += $bar->getWidth();
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.number_format($total * $x, 4, '.', '').'mm" height="'.number_format($heightMm, 3, '.', '').'mm"'
            .' viewBox="0 0 '.$total.' 1" preserveAspectRatio="none" shape-rendering="crispEdges" fill="#000" role="img" aria-label="'.htmlspecialchars($label, ENT_QUOTES).'">'
            .$rects.'</svg>';
    }
}
