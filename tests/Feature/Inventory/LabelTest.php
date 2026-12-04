<?php

namespace Tests\Feature\Inventory;

use App\Models\Product;
use App\Services\SettingsService;
use App\Support\LabelSizes;
use Tests\Concerns\ActsAsRoles;
use Tests\Concerns\MakesStock;
use Tests\Concerns\RefreshesSeededDatabase;
use Tests\TestCase;

class LabelTest extends TestCase
{
    use ActsAsRoles;
    use MakesStock;
    use RefreshesSeededDatabase;

    public function test_the_selection_page_lists_stock_items_and_searches(): void
    {
        $this->as('Manager');
        $this->stocked('4', '1', ['name' => 'Labelled toner', 'barcode' => '4006381333931']);
        Product::factory()->service()->create(['name' => 'A service']);
        Product::factory()->inactive()->create(['name' => 'Inactive thing']);

        $this->get('/inventory/labels')->assertOk()->assertSee('Labelled toner')->assertDontSee('A service')->assertDontSee('Inactive thing');
        $this->get('/inventory/labels?q=4006381333931')->assertSee('Labelled toner');
        $this->get('/inventory/labels?q=zzzz')->assertSee('No products found');
    }

    public function test_the_print_page_makes_one_code_128_label_per_copy_using_the_barcode_or_the_sku(): void
    {
        $this->as('Manager');
        $withBarcode = Product::factory()->create(['name' => 'Has a barcode', 'sku' => 'S-1', 'barcode' => '4006381333931', 'sale_price' => '1250.00']);
        $skuOnly = Product::factory()->create(['name' => 'SKU only', 'sku' => 'S-2']);

        $html = $this->get('/inventory/labels/print?'.http_build_query(['items' => [$withBarcode->id => 3, $skuOnly->id => 1], 'size' => '50x30', 'show_price' => 1]))
            ->assertOk()->getContent();

        $this->assertSame(4, substr_count($html, '<div class="label">'));
        $this->assertSame(4, substr_count($html, '<svg'), 'Every label carries a barcode image.');
        $this->assertStringContainsString('4006381333931', $html);
        $this->assertStringContainsString('S-2', $html, 'A product with no barcode prints its SKU.');
        $this->assertStringContainsString('Rs. 1250', $html);
        $this->assertStringContainsString('Print 4 label(s)', $html);
    }

    public function test_the_price_is_only_printed_when_asked(): void
    {
        $this->as('Manager');
        $p = Product::factory()->create(['sale_price' => '777.00']);

        $this->get('/inventory/labels/print?'.http_build_query(['items' => [$p->id => 1], 'size' => '38x25']))->assertOk()->assertDontSee('777');
    }

    public function test_the_label_never_shows_a_cost(): void
    {
        $this->as('Manager');
        $p = $this->stocked('5', '4321.00', ['sale_price' => '5000']);

        $this->get('/inventory/labels/print?'.http_build_query(['items' => [$p->id => 1], 'size' => '50x30', 'show_price' => 1]))->assertOk()->assertDontSee('4321');
    }

    public function test_a_code_that_cannot_be_a_barcode_is_skipped_with_an_explanation(): void
    {
        $this->as('Manager');
        $bad = Product::factory()->create(['name' => 'Accent', 'sku' => 'ÄÖÜ-é', 'barcode' => 'ÄÖÜ-é']);
        $good = Product::factory()->create(['name' => 'Plain', 'sku' => 'PLAIN-1']);

        $html = $this->get('/inventory/labels/print?'.http_build_query(['items' => [$bad->id => 1, $good->id => 2], 'size' => '50x30']))->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, '<div class="label">'));
        $this->assertStringContainsString('Skipped', $html);
        $this->assertStringContainsString('cannot be printed as a barcode', $html);
    }

    public function test_every_size_renders_and_the_a4_sheet_is_a_grid(): void
    {
        $this->as('Manager');
        $p = Product::factory()->create(['sku' => 'P-000123']);

        foreach (array_keys(LabelSizes::SIZES) as $size) {
            $html = $this->get('/inventory/labels/print?'.http_build_query(['items' => [$p->id => 2], 'size' => $size]))->assertOk()->assertSee('@page', false)->getContent();
            $this->assertSame(2, substr_count($html, '<div class="label">'), "two labels on {$size}");
            $this->assertStringNotContainsString('Skipped', $html, "a normal SKU fits {$size}");
        }
        $this->get('/inventory/labels/print?'.http_build_query(['items' => [$p->id => 2], 'size' => 'a4-3x8']))->assertSee('size: A4', false)->assertSee('grid-template-columns: repeat(3, 70mm)', false);
        $this->get('/inventory/labels/print?'.http_build_query(['items' => [$p->id => 2], 'size' => '50x30']))->assertSee('size: 50mm 30mm', false);
    }

    public function test_an_a4_sheet_starts_a_new_page_when_it_is_full(): void
    {
        $this->as('Manager');
        $p = Product::factory()->create();

        $html = $this->get('/inventory/labels/print?'.http_build_query(['items' => [$p->id => 30], 'size' => 'a4-3x8']))->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, '<div class="page">'), '24 labels fill the first sheet, 6 go on the second');
    }

    public function test_the_shop_name_and_product_name_are_printed_and_can_be_left_off(): void
    {
        $this->as('Manager');
        app(SettingsService::class)->set('shop.name', 'Star Computers');
        $p = Product::factory()->create(['name' => 'HP 85A Toner Cartridge']);
        $url = fn (array $extra) => '/inventory/labels/print?'.http_build_query(['items' => [$p->id => 1], 'size' => '50x30'] + $extra);

        $this->get($url([]))->assertOk()->assertSee('<div class="shop">Star Computers</div>', false)->assertSee('<div class="name">HP 85A Toner Cartridge</div>', false);

        $this->get($url(['shop_name' => 'STAR']))->assertSee('<div class="shop">STAR</div>', false);
        $this->get($url(['show_shop_name' => 0, 'show_product_name' => 0]))->assertOk()
            ->assertDontSee('<div class="shop">', false)->assertDontSee('<div class="name">', false)->assertSee('<svg', false);
    }

    public function test_the_saved_label_settings_are_the_defaults(): void
    {
        $this->as('Manager');
        $settings = app(SettingsService::class);
        $settings->set('labels.shop_name', 'MR');
        $settings->set('labels.show_product_name', false);
        $settings->set('labels.show_price', true);
        $settings->set('labels.default_size', '38x25');
        $p = Product::factory()->create(['name' => 'Ink bottle', 'sale_price' => '450.00']);

        $this->get('/inventory/labels')->assertOk()->assertSee('value="MR"', false)->assertSee('<option value="38x25" selected', false);

        $this->get('/inventory/labels/print?'.http_build_query(['items' => [$p->id => 1], 'size' => '38x25']))->assertOk()
            ->assertSee('<div class="shop">MR</div>', false)->assertDontSee('<div class="name">', false)->assertSee('Rs. 450');
    }

    public function test_a_code_too_long_for_the_label_is_listed_instead_of_squeezed(): void
    {
        $this->as('Manager');
        $long = Product::factory()->create(['name' => 'Long code', 'sku' => 'LONG-CODE-ABCD']);   // Code 128: 189 modules + quiet zones = 53 mm at 0.254 mm

        $html = $this->get('/inventory/labels/print?'.http_build_query(['items' => [$long->id => 1], 'size' => '38x25']))->assertOk()->getContent();
        $this->assertSame(0, substr_count($html, '<div class="label">'));
        $this->assertStringContainsString('choose a wider label', $html);

        $this->get('/inventory/labels/print?'.http_build_query(['items' => [$long->id => 1], 'size' => 'a4-3x8']))->assertOk()->assertSee('<div class="label">', false);
    }

    public function test_bad_requests_are_refused(): void
    {
        $this->as('Manager');
        $p = Product::factory()->create();

        $this->get('/inventory/labels/print')->assertStatus(302);                                                                    // nothing chosen
        $this->get('/inventory/labels/print?'.http_build_query(['items' => [$p->id => 0], 'size' => '50x30']))->assertStatus(422);   // all zero
        $this->get('/inventory/labels/print?'.http_build_query(['items' => [$p->id => 5], 'size' => 'giant']))->assertStatus(302);   // unknown size
        $this->get('/inventory/labels/print?'.http_build_query(['items' => [$p->id => 501], 'size' => '50x30']))->assertStatus(302); // too many of one
    }

    public function test_at_most_a_thousand_labels_at_once(): void
    {
        $this->as('Manager');
        $items = [];
        foreach (Product::factory()->count(3)->create() as $p) {
            $items[$p->id] = 400;
        }

        $this->get('/inventory/labels/print?'.http_build_query(['items' => $items, 'size' => '50x30']))->assertStatus(422);
    }

    public function test_cashiers_may_print_labels_but_guests_may_not(): void
    {
        $p = Product::factory()->create();
        $url = '/inventory/labels/print?'.http_build_query(['items' => [$p->id => 1], 'size' => '50x30']);

        $this->as('Cashier')->get($url)->assertOk();
        $this->asWithOnly(['inventory.view'])->get($url)->assertForbidden();
        auth()->logout();
        $this->get($url)->assertRedirect('/login');
    }
}
