<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Product;
use App\Services\SettingsService;
use Illuminate\Support\Str;

/**
 * The lines printed under a product's name on a bill: its brand and model, and its description (Settings -> Receipt text).
 * They are read from the product when the bill is printed, so bills made before this existed show them too.
 */
final class BillDetails
{
    /** A longer description is cut short, so one product cannot fill a whole receipt. */
    public const MAX_DESCRIPTION = 300;

    /** @return list<string> */
    public static function lines(?Product $product): array
    {
        if ($product === null) {
            return [];  // a charge or an outside part typed by hand
        }
        $s = app(SettingsService::class);
        $lines = [];

        if ($s->bool('receipt.show_brand_model')) {
            $brand = trim((string) $product->brand?->name);
            $model = trim((string) $product->model);
            $lines[] = implode(' · ', array_filter([$brand !== '' ? "Brand: {$brand}" : '', $model !== '' ? "Model: {$model}" : ''], fn ($t) => $t !== ''));
        }
        if ($s->bool('receipt.show_description')) {
            $lines[] = Str::limit(Str::squish((string) $product->description), self::MAX_DESCRIPTION, '…');
        }

        return array_values(array_filter($lines, fn ($line) => $line !== ''));
    }
}
