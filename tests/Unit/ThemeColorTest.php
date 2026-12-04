<?php

namespace Tests\Unit;

use App\Support\ThemeColor;
use PHPUnit\Framework\TestCase;

class ThemeColorTest extends TestCase
{
    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $f) {
            @unlink($f);
        }
        parent::tearDown();
    }

    /** A small PNG: blocks of colour on white, with one see-through corner. */
    private function picture(array $blocks, bool $whiteBackground = true): string
    {
        $img = imagecreatetruecolor(90, 60);
        imagealphablending($img, false);
        imagesavealpha($img, true);
        imagefilledrectangle($img, 0, 0, 89, 59, $whiteBackground ? imagecolorallocatealpha($img, 255, 255, 255, 0) : imagecolorallocatealpha($img, 0, 0, 0, 127));
        imagefilledrectangle($img, 0, 0, 9, 9, imagecolorallocatealpha($img, 0, 200, 0, 127));   // see-through green: must be ignored
        foreach ($blocks as [$hex, $x1, $y1, $x2, $y2]) {
            [$r, $g, $b] = ThemeColor::rgb($hex);
            imagefilledrectangle($img, $x1, $y1, $x2, $y2, imagecolorallocatealpha($img, $r, $g, $b, 0));
        }
        $file = tempnam(sys_get_temp_dir(), 'logo').'.png';
        imagepng($img, $file);
        $this->files[] = $file;

        return $file;
    }

    public function test_the_main_colours_of_a_logo_come_first_and_white_and_see_through_pixels_are_ignored(): void
    {
        $file = $this->picture([['#d32f2f', 10, 10, 69, 49], ['#1565c0', 70, 10, 89, 29]]);

        $this->assertSame(['#d32f2f', '#1565c0'], ThemeColor::fromImage($file));
    }

    public function test_a_logo_without_colour_gives_its_darkest_common_shade(): void
    {
        $file = $this->picture([['#222222', 10, 10, 69, 49], ['#999999', 70, 10, 89, 29]]);

        $this->assertSame(['#222222'], ThemeColor::fromImage($file));
    }

    public function test_a_file_that_is_not_a_picture_gives_no_colours(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'logo');
        file_put_contents($file, '<?php echo 1;');
        $this->files[] = $file;

        $this->assertSame([], ThemeColor::fromImage($file));
        $this->assertSame([], ThemeColor::fromImage('C:/no/such/file.png'));
    }

    public function test_the_palette_keeps_white_button_text_readable_even_for_a_light_colour(): void
    {
        foreach (['#ffeb3b', '#00e5ff', '#d32f2f', '#1d4ed8', '#000000', '#ffffff'] as $hex) {
            $p = ThemeColor::palette($hex);
            $this->assertCount(10, $p);
            $this->assertGreaterThanOrEqual(4.5, ThemeColor::contrast(ThemeColor::rgb($p[600]), [255, 255, 255]), "white text on the {$hex} button");
            $this->assertGreaterThan(15.0, ThemeColor::contrast(ThemeColor::rgb($p[50]), [0, 0, 0]), "{$hex}: shade 50 is a near-white tint");
        }

        $this->assertSame('#d32f2f', ThemeColor::palette('#D32F2F')[600], 'a colour that is already dark enough is used as it is');
    }

    public function test_the_css_carries_only_hex_colours(): void
    {
        $css = ThemeColor::css('#d32f2f');
        $this->assertStringStartsWith(':root{--color-brand-50:#', $css);
        $this->assertStringContainsString('--color-brand-600:#d32f2f', $css);

        $hostile = ThemeColor::css('red;}</style><script>alert(1)</script>');
        $this->assertStringNotContainsString('<', $hostile);
        $this->assertStringContainsString('--color-brand-600:'.ThemeColor::palette(ThemeColor::DEFAULT)[600], $hostile, 'anything that is not #rrggbb falls back to the default');
    }
}
