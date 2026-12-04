<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Support\ThemeColor;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

/**
 * The shop's own look: its name, its logo and its theme colour. Nothing here is fixed to one shop; the installer
 * (php artisan pos:brand) and Settings -> Shop both come through this class.
 */
class BrandingService
{
    public function __construct(private readonly SettingsService $settings) {}

    public function shopName(): string
    {
        return trim($this->settings->string('shop.name')) ?: (string) config('app.name');
    }

    public function color(): string
    {
        return ThemeColor::normalize($this->settings->string('theme.color'));
    }

    /** Full path of the uploaded logo, or null when the shop has none. */
    public function logoPath(): ?string
    {
        $rel = $this->settings->string('shop.logo_path');
        if ($rel === '' || str_contains($rel, '..')) {
            return null;
        }
        $path = rtrim((string) config('mrpos.files_path'), '\/').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);

        return is_file($path) ? $path : null;
    }

    /** The logo for screens: the shop's own, or a round badge with the shop's initials in its theme colour. */
    public function logoUrl(): string
    {
        return $this->logoPath() !== null
            ? route('branding.logo', ['v' => substr(sha1($this->settings->string('shop.logo_path')), 0, 8)])
            : route('branding.mark', ['v' => substr(sha1($this->shopName().$this->color()), 0, 8)]);
    }

    /** "Star Computers" -> "SC", "MR TECH" -> "MT", "Zafar" -> "ZA". */
    public function initials(): string
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', $this->shopName(), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $text = count($words) >= 2 ? mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1) : mb_substr($words[0] ?? 'POS', 0, 2);

        return mb_strtoupper($text) ?: 'P';
    }

    /** The initials badge as SVG (only the escaped initials and hex colours go in). */
    public function markSvg(): string
    {
        $fill = ThemeColor::palette($this->color())[600];
        $text = htmlspecialchars($this->initials(), ENT_QUOTES | ENT_XML1);
        $size = mb_strlen($this->initials()) > 1 ? 40 : 52;

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" role="img" aria-label="'.$text.'">'
            .'<circle cx="50" cy="50" r="50" fill="'.$fill.'"/>'
            .'<text x="50" y="50" dy=".35em" text-anchor="middle" font-family="Segoe UI, Arial, sans-serif" font-size="'.$size.'" font-weight="700" fill="#ffffff">'.$text.'</text>'
            .'</svg>';
    }

    /**
     * Colours to offer for the theme: the main colours of the logo (the given file, or the shop's current logo).
     *
     * @return list<string>
     */
    public function suggestColors(?string $file = null): array
    {
        $file ??= $this->logoPath();

        return $file !== null ? ThemeColor::fromImage($file) : [];
    }

    /**
     * Re-encodes an uploaded logo with GD (drops anything hidden in the file), caps its width and stores it as PNG.
     *
     * @return string the path to save in shop.logo_path
     *
     * @throws InvalidArgumentException when the file is not an image
     */
    public function storeLogo(string $file): string
    {
        $data = is_file($file) ? @file_get_contents($file) : false;
        $img = $data !== false && $data !== '' ? @imagecreatefromstring($data) : false;
        if ($img === false) {
            throw new InvalidArgumentException('That file could not be read as an image.');
        }

        if (! imageistruecolor($img)) {
            imagepalettetotruecolor($img);
        }
        if (imagesx($img) > 600) {
            $scaled = imagescale($img, 600);
            if ($scaled !== false) {
                $img = $scaled;
            }
        }
        imagealphablending($img, false);
        imagesavealpha($img, true);

        $dir = rtrim((string) config('mrpos.files_path'), '\/').DIRECTORY_SEPARATOR.'branding';
        File::ensureDirectoryExists($dir);
        $name = 'logo-'.substr(sha1(microtime(true).random_bytes(4)), 0, 8).'.png';
        imagepng($img, $dir.DIRECTORY_SEPARATOR.$name);

        foreach (File::glob($dir.DIRECTORY_SEPARATOR.'logo-*') as $old) {   // older versions of the logo
            if (basename($old) !== $name) {
                @unlink($old);
            }
        }

        return 'branding/'.$name;
    }

    /**
     * Sets the shop's name, logo and theme colour in one go (the installer's "Your shop" step). Anything left null stays as it is.
     * The colour "auto" takes the main colour of the logo (the new one, or the current one).
     *
     * @return array<string, array{old: mixed, new: mixed}> what changed
     *
     * @throws InvalidArgumentException for a logo that is not an image or a colour that is not #rrggbb
     */
    public function apply(?string $name, ?string $logoFile, ?string $color, ?User $by = null): array
    {
        $values = [];
        if ($name !== null && trim($name) !== '') {
            $values['shop.name'] = mb_substr(trim($name), 0, 150);
        }
        if ($logoFile !== null && $logoFile !== '') {
            $values['shop.logo_path'] = $this->storeLogo($logoFile);
        }
        if ($color !== null && $color !== '') {
            if (strtolower($color) === 'auto') {
                $file = isset($values['shop.logo_path']) ? rtrim((string) config('mrpos.files_path'), '\/').DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $values['shop.logo_path']) : null;
                $color = $this->suggestColors($file)[0] ?? null;
            } elseif (! ThemeColor::isHex($color)) {
                throw new InvalidArgumentException("\"{$color}\" is not a colour. Use the form #1d4ed8, or auto to take it from the logo.");
            }
            if ($color !== null) {
                $values['theme.color'] = strtolower($color);
            }
        }

        return $this->settings->setMany($values, $by);
    }
}
