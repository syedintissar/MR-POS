<?php

declare(strict_types=1);

namespace App\Support;

/**
 * The label stock the shop can print on: standard thermal label rolls and standard A4 label sheets.
 *
 * Sizes are in millimetres. "pad" is the blank border inside each label (left/right, top/bottom); "text" is the height of one line of
 * the shop name, the product name and the bottom row (code and price). A sheet says where its labels sit on the A4 page, measured
 * from the paper's top-left corner, so the print lands on the labels of a ready-made sheet.
 */
final class LabelSizes
{
    public const DEFAULT = '50x30';

    /**
     * @var array<string, array{label: string, w: float, h: float, pad: array{0: float, 1: float}, text: array{shop: float, name: float, foot: float},
     *                          sheet: array{cols: int, rows: int, top: float, left: float, gap_x: float, gap_y: float}|null}>
     */
    public const SIZES = [
        '38x25' => ['label' => '38 × 25 mm label roll (1.5 × 1 in)', 'w' => 38.0, 'h' => 25.0, 'pad' => [0.8, 1.2], 'text' => ['shop' => 2.3, 'name' => 2.5, 'foot' => 2.9], 'sheet' => null],
        '50x25' => ['label' => '50 × 25 mm label roll (2 × 1 in)', 'w' => 50.0, 'h' => 25.0, 'pad' => [1.2, 1.2], 'text' => ['shop' => 2.3, 'name' => 2.5, 'foot' => 2.9], 'sheet' => null],
        '50x30' => ['label' => '50 × 30 mm label roll', 'w' => 50.0, 'h' => 30.0, 'pad' => [1.2, 1.4], 'text' => ['shop' => 2.6, 'name' => 2.8, 'foot' => 3.3], 'sheet' => null],
        '58x40' => ['label' => '58 × 40 mm label roll', 'w' => 58.0, 'h' => 40.0, 'pad' => [1.5, 1.6], 'text' => ['shop' => 3.0, 'name' => 3.2, 'foot' => 3.9], 'sheet' => null],
        'a4-3x8' => ['label' => 'A4 sheet, 24 labels of 70 × 37 mm (3 × 8)', 'w' => 70.0, 'h' => 37.0, 'pad' => [3.0, 2.0], 'text' => ['shop' => 3.0, 'name' => 3.2, 'foot' => 3.9],
            'sheet' => ['cols' => 3, 'rows' => 8, 'top' => 0.5, 'left' => 0.0, 'gap_x' => 0.0, 'gap_y' => 0.0]],
        'a4-3x7' => ['label' => 'A4 sheet, 21 labels of 63.5 × 38.1 mm (3 × 7, like Avery L7160)', 'w' => 63.5, 'h' => 38.1, 'pad' => [2.5, 2.0], 'text' => ['shop' => 3.0, 'name' => 3.2, 'foot' => 3.9],
            'sheet' => ['cols' => 3, 'rows' => 7, 'top' => 15.15, 'left' => 7.21, 'gap_x' => 2.54, 'gap_y' => 0.0]],
        'a4-5x13' => ['label' => 'A4 sheet, 65 labels of 38.1 × 21.2 mm (5 × 13, like Avery L7651)', 'w' => 38.1, 'h' => 21.2, 'pad' => [1.5, 1.0], 'text' => ['shop' => 2.2, 'name' => 2.4, 'foot' => 2.8],
            'sheet' => ['cols' => 5, 'rows' => 13, 'top' => 10.7, 'left' => 4.67, 'gap_x' => 2.54, 'gap_y' => 0.0]],
    ];

    /** Office laser and inkjet printers (A4 sheets) print at 600 dots per inch or finer. */
    public const SHEET_DPI = 600;

    /** @return array<string, string> key => label, for a drop-down */
    public static function options(): array
    {
        return array_map(fn (array $s) => $s['label'], self::SIZES);
    }

    /** @return array<string, mixed> */
    public static function get(string $key): array
    {
        return self::SIZES[$key] ?? self::SIZES[self::DEFAULT];
    }
}
