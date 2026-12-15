<?php

namespace Tests\Feature\Sales;

use App\Actions\Sales\CompleteSale;
use App\Models\Brand;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Services\SettingsService;
use App\Support\BillDetails;
use Illuminate\Support\Str;
use Tests\Concerns\ActsAsRoles;
use Tests\Concerns\MakesStock;
use Tests\Concerns\RefreshesSeededDatabase;
use Tests\TestCase;

/** The bill shows the brand, model and description of each product; each can be switched off in Settings -> Receipt text. */
class BillDetailsTest extends TestCase
{
    use ActsAsRoles;
    use MakesStock;
    use RefreshesSeededDatabase;

    private function sell(Product ...$products): Sale
    {
        return app(CompleteSale::class)->execute([
            'idempotency_key' => (string) Str::uuid(), 'lines' => array_map(fn (Product $p) => ['product_id' => $p->id, 'quantity' => '1'], $products),
            'payments' => [['payment_method_id' => PaymentMethod::query()->where('code', 'cash')->value('id'), 'amount' => (string) (300 * count($products))]],
        ], User::factory()->withRole('Manager')->create());
    }

    private function toner(array $over = []): Product
    {
        $hp = Brand::query()->firstOrCreate(['name' => 'HP']);

        return $this->stocked('5', '100', $over + ['name' => 'Toner 85A', 'brand_id' => $hp->id, 'model' => 'CE285A', 'description' => "Black, <1,600> pages\nFor LaserJet P1102", 'sale_price' => '300']);
    }

    public function test_the_thermal_receipt_the_a4_invoice_and_the_pdf_show_brand_model_and_description(): void
    {
        $sale = $this->sell($this->toner(), $this->stocked('5', '100', ['name' => 'Plain cable', 'brand_id' => null, 'model' => null, 'description' => null, 'sale_price' => '300']));
        $this->as('Admin');

        foreach (['thermal', 'a4'] as $format) {
            $html = $this->get("/sales/{$sale->id}/reprint/{$format}")->assertOk()->getContent();
            $this->assertSame(1, substr_count($html, 'Brand: HP · Model: CE285A'), $format);
            $this->assertStringContainsString('Black, &lt;1,600&gt; pages For LaserJet P1102', $html, "{$format}: on one line and escaped");
            $this->assertSame(1, substr_count($html, 'Brand:'), "{$format}: nothing is printed for a product without brand and model");
        }
        $this->get("/sales/{$sale->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_each_part_can_be_switched_off(): void
    {
        $sale = $this->sell($this->toner());
        $this->as('Admin');
        $form = ['receipt_header' => '', 'receipt_footer' => 'Thanks', 'receipt_show_logo' => 1, 'receipt_show_cashier' => 1, 'receipt_service_terms' => '', 'receipt_show_brand_model' => 1, 'receipt_show_description' => 0];
        $this->get('/admin/settings/receipt')->assertOk()->assertSee('Show the brand and model of each product on the bill');

        $this->put('/admin/settings/receipt', $form)->assertSessionHasNoErrors();
        $this->get("/sales/{$sale->id}/reprint/a4")->assertOk()->assertSee('Model: CE285A')->assertDontSee('LaserJet P1102');

        $this->put('/admin/settings/receipt', array_merge($form, ['receipt_show_brand_model' => 0, 'receipt_show_description' => 1]))->assertSessionHasNoErrors();
        $this->get("/sales/{$sale->id}/reprint/thermal")->assertOk()->assertDontSee('Model: CE285A')->assertSee('LaserJet P1102');
    }

    public function test_the_lines_are_made_from_what_the_product_has(): void
    {
        $this->assertSame([], BillDetails::lines(null), 'a charge or an outside part');
        $this->assertSame(['Model: X1'], BillDetails::lines(new Product(['model' => 'X1', 'description' => '  '])));

        $long = BillDetails::lines(new Product(['description' => str_repeat('word ', 200)]));
        $this->assertLessThanOrEqual(BillDetails::MAX_DESCRIPTION + 1, mb_strlen($long[0]));
        $this->assertStringEndsWith('…', $long[0]);

        app(SettingsService::class)->setMany(['receipt.show_brand_model' => false, 'receipt.show_description' => false]);
        $this->assertSame([], BillDetails::lines($this->toner()));
    }

    public function test_a_bill_still_prints_when_the_product_was_deleted_later(): void
    {
        $p = $this->toner();
        $sale = $this->sell($p);
        $p->delete();

        $this->as('Admin')->get("/sales/{$sale->id}/reprint/a4")->assertOk()->assertSee('Model: CE285A');
    }
}
