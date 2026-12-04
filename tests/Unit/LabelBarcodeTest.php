<?php

namespace Tests\Unit;

use App\Support\LabelBarcode;
use App\Support\LabelSizes;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class LabelBarcodeTest extends TestCase
{
    public function test_a_valid_gs1_number_is_printed_as_that_gs1_barcode_and_anything_else_as_code_128(): void
    {
        $this->assertSame(LabelBarcode::EAN13, LabelBarcode::make('4006381333931', 48, 10, 203)['type']);
        $this->assertSame(LabelBarcode::UPCA, LabelBarcode::make('012345678905', 48, 10, 203)['type']);
        $this->assertSame(LabelBarcode::EAN8, LabelBarcode::make('96385074', 48, 10, 203)['type']);

        $this->assertSame(LabelBarcode::CODE128, LabelBarcode::make('4006381333932', 48, 10, 203)['type'], 'a wrong check digit is not a GS1 number');
        $this->assertSame(LabelBarcode::CODE128, LabelBarcode::make('P-000123', 48, 10, 203)['type']);
        $this->assertSame(LabelBarcode::CODE128, LabelBarcode::make('12345', 48, 10, 203)['type']);
    }

    public function test_the_narrowest_bar_is_a_whole_number_of_printer_dots_and_never_below_the_standard_minimum(): void
    {
        foreach ([203, 300] as $dpi) {
            $dot = 25.4 / $dpi;
            foreach (['P-000123', '4006381333931', '96385074', 'ABCDEFGH'] as $code) {
                $b = LabelBarcode::make($code, 47.6, 12, $dpi);
                $dots = $b['x_mm'] / $dot;
                $this->assertEqualsWithDelta(round($dots), $dots, 1e-9, "{$code} at {$dpi} dpi");
                $this->assertGreaterThanOrEqual($b['type'] === LabelBarcode::CODE128 ? 0.25 : 0.264, $b['x_mm'] + 1e-9);
                $this->assertLessThanOrEqual(LabelBarcode::MAX_X_MM + 1e-9, $b['x_mm']);
                $this->assertLessThanOrEqual(47.6 + 1e-9, $b['width_mm']);
            }
        }
    }

    public function test_quiet_zones_are_part_of_the_drawing(): void
    {
        // EAN-13: 95 modules plus 11X on the left and 7X on the right
        $ean = LabelBarcode::make('4006381333931', 48, 10, 203);
        $this->assertStringContainsString('viewBox="0 0 113 1"', $ean['svg']);
        $this->assertStringContainsString('<rect x="11" ', $ean['svg'], 'the first bar starts after the 11X left quiet zone');
        $this->assertEqualsWithDelta(113 * 3 * 25.4 / 203, $ean['width_mm'], 1e-9, 'three 203-dpi dots per module (113.6% magnification)');

        // Code 128: 10X on each side
        $c128 = LabelBarcode::make('P-000123', 48, 10, 203);
        $this->assertStringContainsString('viewBox="0 0 121 1"', $c128['svg']);
        $this->assertStringContainsString('<rect x="10" ', $c128['svg']);
        $this->assertStringContainsString('shape-rendering="crispEdges"', $c128['svg']);
        $this->assertStringContainsString('height="10.000mm"', $c128['svg']);
    }

    public function test_a_gs1_number_too_wide_at_80_percent_falls_back_to_code_128_with_the_same_digits(): void
    {
        // at 203 dpi EAN-13 needs 3 dots (0.375 mm) = 42.4 mm; a 38 mm label has 36.4 mm, where Code 128 at 2 dots fits
        $b = LabelBarcode::make('4006381333931', 36.4, 10, 203);
        $this->assertSame(LabelBarcode::CODE128, $b['type']);
        $this->assertSame('4006381333931', $b['text']);
        $this->assertEqualsWithDelta(0.25, $b['x_mm'], 0.001);
    }

    public function test_a_code_that_does_not_fit_is_refused_instead_of_squeezed(): void
    {
        try {
            LabelBarcode::make('PRD-ABC-12345-XYZ', 36, 10, 203);
            $this->fail('A barcode too long for the label must be refused.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('choose a wider label', $e->getMessage());
            $this->assertStringContainsString('this label has 36 mm', $e->getMessage());
        }
    }

    public function test_bars_must_be_tall_enough_to_scan(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('at least 6.35 mm');
        LabelBarcode::make('P-000123', 48, 5.0, 203);
    }

    public function test_codes_that_are_not_plain_ascii_are_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot be printed as a barcode');
        LabelBarcode::make('ÄÖÜ-é', 48, 10, 203);
    }

    public function test_every_label_size_takes_a_normal_shop_code_at_both_printer_resolutions(): void
    {
        foreach (LabelSizes::SIZES as $key => $s) {
            foreach ($s['sheet'] ? [LabelSizes::SHEET_DPI] : [203, 300] as $dpi) {
                $width = $s['w'] - 2 * $s['pad'][0];
                foreach (['P-000123', '4006381333931', '96385074'] as $code) {
                    $this->assertNotEmpty(LabelBarcode::make($code, $width, 10, $dpi)['svg'], "{$code} on {$key} at {$dpi} dpi");
                }
            }
        }
    }

    public function test_a4_sheets_fill_the_page_exactly(): void
    {
        foreach (LabelSizes::SIZES as $key => $s) {
            if (! $s['sheet']) {
                continue;
            }
            $sh = $s['sheet'];
            $this->assertEqualsWithDelta(210, 2 * $sh['left'] + $sh['cols'] * $s['w'] + ($sh['cols'] - 1) * $sh['gap_x'], 0.05, "{$key} width");
            $this->assertEqualsWithDelta(297, 2 * $sh['top'] + $sh['rows'] * $s['h'] + ($sh['rows'] - 1) * $sh['gap_y'], 0.05, "{$key} height");
        }
    }
}
