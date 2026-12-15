<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\SettingsService;

/**
 * The text on barcode labels: which font, which style and how big (Settings -> Barcode labels).
 *
 * A size is "auto" (made for the label size, see LabelSizes) or a number of points. The barcode always comes first: when the chosen
 * sizes would not leave the height a scanner needs for the bars, all text is made smaller by the same amount until it fits.
 */
final class LabelText
{
    public const AUTO = 'auto';

    public const DEFAULT_FONT = 'arial';

    public const DEFAULT_STYLE = 'standard';

    /** key => [label, weight of the shop name and price, weight of the product name, weight of the code, font-style] */
    public const STYLES = [
        'standard' => ['Standard (shop name and price bold)', 700, 600, 400, 'normal'],
        'regular' => ['Regular (nothing bold)', 400, 400, 400, 'normal'],
        'bold' => ['Bold (everything, darker print)', 700, 700, 700, 'normal'],
        'italic' => ['Italic', 400, 400, 400, 'italic'],
        'bold_italic' => ['Bold italic', 700, 700, 700, 'italic'],
    ];

    /** Sizes offered, in points. Below 4 pt a 203 dpi printer cannot draw readable letters. */
    private const POINTS = ['4', '4.5', '5', '5.5', '6', '6.5', '7', '7.5', '8', '9', '10', '11', '12', '14', '16', '18', '20', '24'];

    private const MM_PER_POINT = 25.4 / 72;

    /** Letter height as a share of its line, for the automatic sizes and for the line a chosen size needs. */
    private const SHARE = ['shop' => 0.82, 'name' => 0.8, 'code' => 0.66, 'price' => 0.86];

    /** The line a chosen code size needs, as a share of its letters: less air than the automatic bottom row has. */
    private const CODE_LINE = 1.25;

    /** Space between the blocks of a label (mm). */
    public const GAP_MM = 0.4;

    /** Bars taller than this add nothing for a handheld scanner (mm). */
    private const MAX_BAR_HEIGHT_MM = 20.0;

    /** @return array<string, string> */
    public static function styleOptions(): array
    {
        return array_map(fn (array $s) => $s[0], self::STYLES);
    }

    /** @return array<int|string, string> */
    public static function sizeOptions(): array
    {
        return [self::AUTO => 'Automatic (fits the label)'] + array_combine(self::POINTS, array_map(fn (string $p) => "{$p} pt", self::POINTS));
    }

    /** @return array{family: string, strong: int, name: int, code: int, slant: string} the chosen font and style as CSS values */
    public static function css(): array
    {
        $s = app(SettingsService::class);
        [, $strong, $name, $code, $slant] = self::STYLES[$s->string('labels.font_style')] ?? self::STYLES[self::DEFAULT_STYLE];

        return ['family' => PrintFont::stack($s->string('labels.font'), self::DEFAULT_FONT), 'strong' => $strong, 'name' => $name, 'code' => $code, 'slant' => $slant];
    }

    /** @return array{shop: float|null, name: float|null, code: float|null, price: float|null} chosen letter heights in mm; null = automatic */
    public static function chosenSizes(): array
    {
        $s = app(SettingsService::class);
        $mm = function (string $key) use ($s): ?float {
            $value = $s->string($key);

            return in_array($value, self::POINTS, true) ? (float) $value * self::MM_PER_POINT : null;
        };

        return ['shop' => $mm('labels.shop_size'), 'name' => $mm('labels.name_size'), 'code' => $mm('labels.code_size'), 'price' => $mm('labels.price_size')];
    }

    /**
     * How a label is divided from top to bottom: shop name, product name (two lines when there is room, else one), the bars, and the
     * bottom row (the code under the bars, and the price). The bars get what is left. All measures are in mm.
     *
     * @param  array<string, mixed>  $size  one of LabelSizes::SIZES
     * @param  array{shop: bool, name: bool, price: bool}  $show
     * @param  array{shop: float|null, name: float|null, code: float|null, price: float|null}  $chosen
     * @return array{width: float, bar_height: float, name_lines: int, reduced: bool,
     *               line: array{shop: float, name: float, foot: float}, font: array{shop: float, name: float, code: float, price: float}}
     */
    public static function layout(array $size, array $show, array $chosen): array
    {
        [$padX, $padY] = $size['pad'];
        $width = $size['w'] - 2 * $padX;
        $inner = $size['h'] - 2 * $padY;
        $auto = $size['text'];

        $line = [
            'shop' => $chosen['shop'] === null ? $auto['shop'] : $chosen['shop'] / self::SHARE['shop'],
            'name' => $chosen['name'] === null ? $auto['name'] : $chosen['name'] / self::SHARE['name'],
        ];
        $font = [
            'shop' => $chosen['shop'] ?? $auto['shop'] * self::SHARE['shop'],
            'name' => $chosen['name'] ?? $auto['name'] * self::SHARE['name'],
            'code' => $chosen['code'] ?? $auto['foot'] * self::SHARE['code'],
            'price' => $chosen['price'] ?? $auto['foot'] * self::SHARE['price'],
        ];
        $line['foot'] = $chosen['code'] === null && $chosen['price'] === null
            ? $auto['foot']
            : max($font['code'] * self::CODE_LINE, $show['price'] ? $font['price'] / self::SHARE['price'] : 0.0);

        $bars = 0.0;
        $lines = 0;
        $text = 0.0;
        $gaps = 0.0;
        foreach ($show['name'] ? [2, 1] : [0] as $lines) {
            $text = ($show['shop'] ? $line['shop'] : 0) + $lines * $line['name'] + $line['foot'];
            $gaps = self::GAP_MM * (1 + ($show['shop'] ? 1 : 0) + ($lines > 0 ? 1 : 0));
            $bars = $inner - $text - $gaps;
            if ($bars >= LabelBarcode::MIN_BAR_HEIGHT_MM + 2) {
                break;  // the barcode keeps a comfortable height
            }
        }

        // the tallest bars any barcode on this label can ask for (LabelBarcode refuses lower ones)
        $needed = max(LabelBarcode::MIN_BAR_HEIGHT_MM, 0.15 * $width);
        $reduced = $bars < $needed;
        if ($reduced) {
            $scale = max(0.1, ($inner - $gaps - $needed) / $text);
            $line = array_map(fn (float $v) => $v * $scale, $line);
            $font = array_map(fn (float $v) => $v * $scale, $font);
            $bars = $needed;
        }

        return ['width' => $width, 'bar_height' => min(self::MAX_BAR_HEIGHT_MM, round($bars, 2)), 'name_lines' => $lines, 'reduced' => $reduced, 'line' => $line, 'font' => $font];
    }

    /**
     * The letter heights of the bottom row: the layout's, or both a little smaller when the code and the price would not fit side by
     * side (a long code must never be cut off). Consolas letters are 0.55 of their height wide plus 0.06 spacing; 0.72 is the width of
     * a digit in the widest price font.
     *
     * @param  array<string, mixed>  $layout
     * @return array{code: float, price: float}
     */
    public static function footSizes(array $layout, string $code, ?string $price): array
    {
        $needed = mb_strlen($code) * 0.61 * $layout['font']['code'] + mb_strlen((string) $price) * 0.72 * $layout['font']['price'];
        $room = $layout['width'] - ($price !== null ? 1 : 0);   // 1 mm between the two
        $scale = $needed > $room ? $room / $needed : 1;

        return ['code' => $layout['font']['code'] * $scale, 'price' => $layout['font']['price'] * $scale];
    }
}
