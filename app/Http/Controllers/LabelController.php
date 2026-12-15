<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\SettingsService;
use App\Support\Decimal;
use App\Support\LabelBarcode;
use App\Support\LabelSizes;
use App\Support\LabelText;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Printable barcode labels for shelf and product stickers: the shop name, the product name, a barcode at a standard size
 * (see LabelBarcode) with its code underneath, and the price. What is printed comes from Settings -> Barcode labels and can be
 * changed for one print run on the labels page.
 */
class LabelController extends Controller
{
    private const MAX_LABELS = 1000;

    public function index(Request $request, SettingsService $settings): View
    {
        $this->authorize('products.view');
        $request->validate(['q' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'integer']]);

        $products = Product::query()->with('unit')->active()->stockItems()
            ->search($request->input('q'))
            ->when($request->filled('category'), function ($q) use ($request) {
                $cat = Category::query()->find($request->integer('category'));
                $q->whereIn('category_id', $cat ? $cat->selfAndChildIds() : [0]);
            })
            ->orderBy('name')   // after the exact-match ranking from search()
            ->limit(60)->get();

        return view('labels.index', [
            'products' => $products,
            'categories' => Category::query()->whereNull('parent_id')->with('children')->orderBy('sort_order')->orderBy('name')->get(),
            'sizes' => LabelSizes::options(),
            'defaults' => [
                'size' => array_key_exists($settings->string('labels.default_size'), LabelSizes::SIZES) ? $settings->string('labels.default_size') : LabelSizes::DEFAULT,
                'show_shop_name' => $settings->bool('labels.show_shop_name'),
                'shop_name' => $this->defaultShopName($settings),
                'show_product_name' => $settings->bool('labels.show_product_name'),
                'show_price' => $settings->bool('labels.show_price'),
            ],
        ]);
    }

    public function print(Request $request, SettingsService $settings): View
    {
        $this->authorize('products.view');
        $d = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['nullable', 'integer', 'min:0', 'max:500'],
            'size' => ['required', 'in:'.implode(',', array_keys(LabelSizes::SIZES))],
            'show_shop_name' => ['nullable', 'boolean'],
            'shop_name' => ['nullable', 'string', 'max:40'],
            'show_product_name' => ['nullable', 'boolean'],
            'show_price' => ['nullable', 'boolean'],
        ]);

        $wanted = collect($d['items'])->filter(fn ($q) => (int) $q > 0)->mapWithKeys(fn ($q, $id) => [(int) $id => (int) $q]);
        abort_if($wanted->isEmpty(), 422, 'Choose at least one product and a quantity.');
        abort_if($wanted->sum() > self::MAX_LABELS, 422, 'At most '.self::MAX_LABELS.' labels can be printed at once.');

        // a box left out of the request (a bookmarked link) follows the saved settings
        $choose = fn (string $field) => $request->has($field) ? $request->boolean($field) : $settings->bool("labels.{$field}");
        $shopName = $choose('show_shop_name') ? (trim((string) ($d['shop_name'] ?? '')) ?: $this->defaultShopName($settings)) : '';
        $show = ['shop' => $shopName !== '', 'name' => $choose('show_product_name'), 'price' => $choose('show_price')];

        $size = LabelSizes::get($d['size']);
        $dpi = $size['sheet'] !== null ? LabelSizes::SHEET_DPI : max(203, $settings->int('labels.printer_dpi'));
        $layout = LabelText::layout($size, $show, LabelText::chosenSizes());
        $currency = $settings->string('currency.symbol');

        $labels = [];
        $skipped = [];
        foreach (Product::query()->whereIn('id', $wanted->keys())->orderBy('name')->get() as $p) {
            $value = (string) ($p->barcode ?: $p->sku);
            try {
                $barcode = LabelBarcode::make($value, $layout['width'], $layout['bar_height'], $dpi);
            } catch (InvalidArgumentException $e) {
                $skipped[] = "{$p->sku} · {$p->name}: {$e->getMessage()}";

                continue;
            }
            $price = $show['price'] ? trim($currency.' '.Decimal::trim(Decimal::round((string) $p->sale_price, 2))) : null;
            $foot = LabelText::footSizes($layout, $barcode['text'], $price);
            for ($i = 0; $i < $wanted[$p->id]; $i++) {
                $labels[] = [
                    'svg' => $barcode['svg'], 'value' => $barcode['text'], 'type' => $barcode['type'],
                    'name' => mb_strimwidth($p->name, 0, 80, '…'), 'sku' => $p->sku,
                    'price' => $price, 'foot' => $foot,
                ];
            }
        }

        return view('labels.print', [
            'labels' => $labels,
            'skipped' => $skipped,
            'size' => $size,
            'layout' => $layout,
            'show' => $show,
            'shopName' => $shopName,
            'dpi' => $dpi,
            'font' => LabelText::css(),
        ]);
    }

    private function defaultShopName(SettingsService $settings): string
    {
        return trim($settings->string('labels.shop_name')) ?: trim($settings->string('shop.name'));
    }
}
