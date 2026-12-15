<?php

declare(strict_types=1);

namespace App\Support;

use App\Services\SettingsService;

/**
 * How big product pictures are shown on screen (Settings -> Product pictures). Only the display size: the stored picture is never
 * changed, and it always keeps its own shape inside the box.
 */
final class PictureSize
{
    /** CSS for a picture box of a fixed width and height: "list" (Products) or "till" (quick picks and search results). */
    public static function style(string $place): string
    {
        [$w, $h] = self::pixels($place);

        return "width:{$w}px;height:{$h}px";
    }

    /** CSS for the big picture on a product's page: the chosen width, and never taller than the chosen height. */
    public static function pageStyle(): string
    {
        [$w, $h] = self::pixels('page');

        return "width:{$w}px;max-height:{$h}px";
    }

    /** @return array{0: int, 1: int} width and height in pixels */
    private static function pixels(string $place): array
    {
        $s = app(SettingsService::class);

        return [$s->int("pictures.{$place}_width"), $s->int("pictures.{$place}_height")];
    }
}
